<?php

namespace MaheshKerai\SupportAssistant\Services;

use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use MaheshKerai\SupportAssistant\Models\Answer;
use MaheshKerai\SupportAssistant\Models\AnswerTerm;
use MaheshKerai\SupportAssistant\Models\Document;
use MaheshKerai\SupportAssistant\Models\Message;
use MaheshKerai\SupportAssistant\Models\Product;

/**
 * Finds a previously generated answer for a question, and indexes new ones.
 *
 * Wording is compared locally first, at no cost. Only close calls are put to the model, with the
 * questions alone. Stale and disliked answers are never served; a Like only re-orders what is left.
 */
class AnswerReuseService
{
    private const UNCERTAIN_ANSWER_PATTERN = '/\b(?:can ?not|can\'t|could ?not|couldn\'t|unable to|not able to)\s+(?:confirm|find|determine|answer)\b|\b(?:does not|doesn\'t|do not|don\'t)\s+(?:contain|mention|cover|include|provide|specify|describe)\b|\bnot\s+(?:mentioned|covered|documented|specified)\b/iu';

    /** Where a refusal shows up. One caveat further down a full answer does not make it a refusal. */
    private const REFUSAL_OPENING_CHARACTERS = 240;

    /** Answers shorter than this are searched for a refusal from start to end. */
    private const SHORT_ANSWER_CHARACTERS = 400;

    /** Minimum subject overlap before a differently worded question gets a second opinion. */
    private const RELATED_MINIMUM = 0.5;

    private const RELATED_LIMIT = 3;

    private const SENSITIVE_QUESTION_PATTERNS = [
        '/[^\s@]+@[^\s@]+\.[^\s@]+/u',                                   // email address
        '/\+?\d[\d\s().-]{7,}\d/u',                                      // phone or long identifier
        '/\b(?:password|passwd|pwd|token|secret|api[\s_-]?key|otp|pin)\b\s*(?:is\b|=|:)/iu',
        '/\b(?=[A-Za-z0-9_-]*\d)(?=[A-Za-z0-9_-]*[A-Za-z])[A-Za-z0-9_-]{20,}\b/u', // opaque key
    ];

    private QuestionMatcher $matcher;

    public function __construct(?QuestionMatcher $matcher = null, private ?GeminiProvider $provider = null)
    {
        $this->matcher = $matcher ?? new QuestionMatcher((array) config('ai-support.answer_reuse.synonyms', []));
    }

    public function enabled(): bool
    {
        return (bool) config('ai-support.answer_reuse.enabled', true);
    }

    public function leansOnEarlierTurn(string $question): bool
    {
        return $this->matcher->leansOnEarlierTurn($question);
    }

    /**
     * @return array{answer: Answer, message: Message, score: float}|null
     */
    public function find(Product $product, string $question, ?string $tenantKey): ?array
    {
        if (!$this->enabled() || $tenantKey === null) {
            return null;
        }

        $profile = $this->matcher->analyze($question);
        if ($profile['normalized'] === '') {
            return null;
        }

        $scope = $this->scopeHash($product->slug, $tenantKey);
        $threshold = max(0.5, min(1.0, (float) config('ai-support.answer_reuse.similarity_threshold', 0.92)));
        $weight = max(0.0, (float) config('ai-support.answer_reuse.feedback_weight', 0.05));

        $ranked = $this->candidates($scope, $profile)
            ->reject(fn(Answer $a) => $a->dislikes > $a->likes)
            ->map(function (Answer $a) use ($profile, $weight): array {
                $score = $this->matcher->similarity($profile, $a->profile);
                $boost = $a->likes > $a->dislikes ? $weight : 0.0;

                return ['answer' => $a, 'score' => $score, 'rank' => $score + $boost, 'boost' => $boost];
            })
            ->sort(fn(array $x, array $y) => [$y['rank'], $y['answer']->id] <=> [$x['rank'], $x['answer']->id])
            ->values();

        foreach ($ranked as $item) {
            // The threshold applies to similarity alone, so feedback can never promote an unrelated answer.
            if ($item['score'] >= $threshold && ($message = $this->servableMessage($item['answer'], $product))) {
                return ['answer' => $item['answer'], 'message' => $message, 'score' => $item['score']];
            }
        }

        return $this->findByMeaning($product, $question, $scope, $profile, $ranked);
    }

    /**
     * An answer already stored with exactly this text for this question.
     */
    public function findIdentical(Product $product, string $question, string $content, ?string $tenantKey): ?Answer
    {
        if (!$this->enabled() || $tenantKey === null) {
            return null;
        }

        $answer = Answer::query()
            ->with('answerMessage')
            ->where('scope_hash', $this->scopeHash($product->slug, $tenantKey))
            ->where('question_hash', $this->questionHash($this->matcher->analyze($question)))
            ->where('answer_hash', hash('sha256', $content))
            ->latest('id')
            ->first();

        return $answer?->answerMessage ? $answer : null;
    }

    /**
     * Mark a stored answer as current again after regenerating it produced the same text.
     *
     * @param Collection<int, Document> $documents
     */
    public function refresh(Answer $answer, Product $product, Collection $documents, ?DateTimeInterface $generatedAt = null): void
    {
        $answer->forceFill($this->freshness($product, $documents) + ['created_at' => $generatedAt ?? now()])->save();
    }

    public function markReused(Answer $answer): void
    {
        $answer->increment('reuse_count', 1, ['last_reused_at' => now()]);
    }

    /**
     * Index a freshly generated answer, when it is safe to show to someone else later.
     *
     * @param Collection<int, Document> $documents Documents the answer was generated from.
     */
    public function remember(
        Product $product,
        string $question,
        Message $questionMessage,
        Message $answerMessage,
        Collection $documents,
        ?string $tenantKey,
        ?DateTimeInterface $generatedAt = null
    ): ?Answer {
        if (!$this->enabled() || $tenantKey === null || $documents->isEmpty()) {
            return null;
        }

        $content = (string) $answerMessage->content;
        $rejection = match (true) {
            !$this->isShareableQuestion($question) => 'question_too_long_or_sensitive',
            $this->leansOnEarlierTurn($question) => 'question_depends_on_earlier_turn',
            $this->isRefusal($content) => 'answer_not_confirmed_by_documentation',
            default => null,
        };
        if ($rejection !== null) {
            // The question itself stays out of the log.
            Log::info('AI Support answer was not stored for reuse', ['reason' => $rejection, 'message_id' => $answerMessage->id]);

            return null;
        }

        $profile = $this->matcher->analyze($question);
        if ($profile['normalized'] === '') {
            return null;
        }

        $existing = $this->findIdentical($product, $question, $content, $tenantKey);
        if ($existing) {
            $this->refresh($existing, $product, $documents, $generatedAt);
            $this->link($answerMessage, $existing);

            return $existing;
        }

        $scope = $this->scopeHash($product->slug, $tenantKey);
        $attributes = $this->freshness($product, $documents) + [
            'scope_hash' => $scope,
            'product_slug' => $product->slug,
            'tenant_key' => $tenantKey,
            'answer_message_id' => $answerMessage->id,
            'question_message_id' => $questionMessage->id,
            'question_hash' => $this->questionHash($profile),
            'answer_hash' => hash('sha256', $content),
            'profile' => $profile,
        ];

        return $questionMessage->getConnection()->transaction(function () use (
            $attributes, $profile, $scope, $answerMessage, $generatedAt
        ): Answer {
            $answer = new Answer($attributes);
            if ($generatedAt !== null) {
                $answer->created_at = $generatedAt;
            }
            $answer->save();

            $terms = array_unique(array_map(fn(string $t) => mb_substr($t, 0, 64), $profile['subjects']));
            if ($terms !== []) {
                AnswerTerm::query()->insert(array_map(
                    fn(string $term) => ['answer_id' => $answer->id, 'scope_hash' => $scope, 'term' => $term],
                    array_values($terms)
                ));
            }

            $this->link($answerMessage, $answer);

            return $answer;
        });
    }

    public function link(Message $message, Answer $answer): void
    {
        $message->forceFill(['answer_id' => $answer->id])->save();
    }

    /**
     * A question worded too differently to match locally may still ask the same thing. The closest
     * few go to the model as questions only; a confirmed pair is cached so it is asked once.
     *
     * @param Collection<int, array{answer: Answer, score: float, boost: float}> $ranked
     * @return array{answer: Answer, message: Message, score: float}|null
     */
    private function findByMeaning(Product $product, string $question, string $scope, array $profile, Collection $ranked): ?array
    {
        if (!config('ai-support.answer_reuse.ai_matching', true) || !$this->isShareableQuestion($question)) {
            return null;
        }

        $related = $ranked
            ->map(fn(array $item) => $item + ['overlap' => $this->matcher->relatedness($profile, $item['answer']->profile)])
            ->filter(fn(array $item) => $item['overlap'] >= self::RELATED_MINIMUM)
            ->sortByDesc(fn(array $item) => $item['overlap'] + $item['boost']);

        $close = [];
        foreach ($related as $item) {
            if ($message = $this->servableMessage($item['answer'], $product)) {
                $close[] = ['answer' => $item['answer'], 'message' => $message, 'score' => $item['overlap']];
            }
            if (count($close) === self::RELATED_LIMIT) {
                break;
            }
        }
        if ($close === []) {
            return null;
        }

        $cacheKey = 'ai-support:same-question:' . $scope . ':' . $this->questionHash($profile);
        $known = Cache::get($cacheKey);
        foreach ($close as $item) {
            if ($item['answer']->id === $known) {
                return $item;
            }
        }

        $position = ($this->provider ??= app(GeminiProvider::class))->matchQuestion(
            $question,
            array_map(fn(array $item) => (string) $item['answer']->profile['normalized'], $close)
        );
        if ($position === null) {
            return null;
        }

        $days = (int) config('ai-support.answer_reuse.max_age_days', 30);
        Cache::put($cacheKey, $close[$position]['answer']->id, now()->addDays($days > 0 ? $days : 30));

        return $close[$position];
    }

    /**
     * The stored response, unless its documentation has moved on since it was written.
     */
    private function servableMessage(Answer $answer, Product $product): ?Message
    {
        if (!$this->isFresh($answer, $product)) {
            $answer->forceFill(['is_active' => false])->save();

            return null;
        }

        $message = $answer->answerMessage;

        return $message && trim((string) $message->content) !== '' ? $message : null;
    }

    private function freshness(Product $product, Collection $documents): array
    {
        return [
            'documents' => $documents->map(fn(Document $d) => ['id' => $d->id, 'hash' => $d->content_hash])->values()->all(),
            'corpus_max_document_id' => (int) Document::query()->where('product_id', $product->id)->max('id'),
            'docs_version' => $product->docs_version,
            'is_active' => true,
        ];
    }

    private function isRefusal(string $content): bool
    {
        $searched = mb_strlen($content) < self::SHORT_ANSWER_CHARACTERS
            ? $content
            : mb_substr($content, 0, self::REFUSAL_OPENING_CHARACTERS);

        return preg_match(self::UNCERTAIN_ANSWER_PATTERN, $searched) === 1;
    }

    private function isShareableQuestion(string $question): bool
    {
        $maxLength = (int) config('ai-support.answer_reuse.max_question_length', 300);
        if (mb_strlen($question) > $maxLength) {
            return false;
        }

        foreach (self::SENSITIVE_QUESTION_PATTERNS as $pattern) {
            if (preg_match($pattern, $question) === 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * Indexed lookups only: identical wording first, then answers sharing subject terms.
     *
     * @return Collection<int, Answer>
     */
    private function candidates(string $scope, array $profile): Collection
    {
        $limit = max(1, (int) config('ai-support.answer_reuse.max_candidates', 50));

        $ids = Answer::query()
            ->where('scope_hash', $scope)
            ->where('question_hash', $this->questionHash($profile))
            ->where('is_active', true)
            ->latest('id')
            ->limit($limit)
            ->pluck('id');

        if ($this->matcher->isMatchable($profile)) {
            $terms = array_map(fn(string $t) => mb_substr($t, 0, 64), $profile['subjects']);
            $related = AnswerTerm::query()
                ->where('scope_hash', $scope)
                ->whereIn('term', $terms)
                ->select('answer_id')
                ->groupBy('answer_id')
                ->orderByRaw('COUNT(*) DESC')
                ->orderByDesc('answer_id')
                ->limit($limit)
                ->pluck('answer_id');
            $ids = $ids->merge($related)->unique();
        }

        if ($ids->isEmpty()) {
            return collect();
        }

        $query = Answer::query()
            ->with('answerMessage')
            ->whereIn('id', $ids->values()->all())
            ->where('scope_hash', $scope)
            ->where('is_active', true);

        $maxAgeDays = (int) config('ai-support.answer_reuse.max_age_days', 30);
        if ($maxAgeDays > 0) {
            $query->where('created_at', '>=', now()->subDays($maxAgeDays));
        }

        return $query->get();
    }

    /**
     * Stale once the documentation behind it changed, disappeared, or grew new pages.
     */
    private function isFresh(Answer $answer, Product $product): bool
    {
        if ((string) $answer->docs_version !== (string) $product->docs_version) {
            return false;
        }

        $snapshot = collect($answer->documents)->pluck('hash', 'id');
        if ($snapshot->isEmpty()) {
            return false;
        }

        $current = Document::query()
            ->where('product_id', $product->id)
            ->whereIn('id', $snapshot->keys()->all())
            ->pluck('content_hash', 'id');

        foreach ($snapshot as $id => $hash) {
            if (($current[$id] ?? null) !== $hash) {
                return false;
            }
        }

        return !Document::query()
            ->where('product_id', $product->id)
            ->where('id', '>', $answer->corpus_max_document_id)
            ->exists();
    }

    private function questionHash(array $profile): string
    {
        return hash('sha256', $profile['normalized']);
    }

    private function scopeHash(string $productSlug, string $tenantKey): string
    {
        return hash('sha256', $productSlug . '|' . $tenantKey);
    }
}
