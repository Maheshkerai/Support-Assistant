<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use MaheshKerai\SupportAssistant\Exceptions\ChatSecurityException;
use MaheshKerai\SupportAssistant\Models\Answer;
use MaheshKerai\SupportAssistant\Models\Conversation;
use MaheshKerai\SupportAssistant\Models\Message;
use MaheshKerai\SupportAssistant\Models\Product;
use Throwable;

/**
 * All questions and responses of a product are stored in one shared conversation. It mixes the
 * questions of everyone who uses the widget, so it is never read back as chat history. A follow-up
 * names the single response it refers to, proven by the token issued with that response.
 */
class AiChatService
{
    private const PREVIOUS_ANSWER_CHARACTERS = 1200;

    public function __construct(
        private DocumentationSearchService $search,
        private GeminiProvider $provider,
        private ?Settings $settings = null,
        private ?AnswerReuseService $answers = null
    ) {}

    /**
     * $conversationUuid, $userId and $sessionHash are still accepted so existing callers keep
     * working, but no longer select or own a conversation.
     */
    public function reply(
        string $productSlug,
        string $question,
        ?string $conversationUuid = null,
        int|string|null $userId = null,
        ?string $sessionHash = null,
        ?string $tenantKey = null,
        ?int $previousMessageId = null,
        ?string $previousMessageToken = null
    ): array {
        $settings = $this->settings ?? app(Settings::class);

        if (!(bool) $settings->get('enabled', config('ai-support.enabled', true))) {
            throw new ChatSecurityException('AI support is currently disabled.', 403, 'support_disabled');
        }

        $product = Product::where('slug', $productSlug)
            ->where('is_active', true)
            ->first();

        if (!$product) {
            throw new ChatSecurityException('The requested support product is unavailable.', 404, 'product_not_found');
        }

        // Earlier turns are only looked at when the question cannot be understood without them.
        $dependsOnEarlierTurn = $this->answers()->leansOnEarlierTurn($question);
        $previous = $dependsOnEarlierTurn
            ? $this->previousExchange($product, $previousMessageId, $previousMessageToken, $tenantKey)
            : null;

        // Reuse a stored answer when one reliably matches; otherwise fall through to documentation search.
        if ($previous === null) {
            $stored = $this->findStoredAnswer($product, $question, $tenantKey);
            if ($stored !== null) {
                return $this->replyFromStoredAnswer($product, $question, $stored, $tenantKey);
            }
        }

        $searchText = $previous === null ? $question : trim($question . ' ' . $previous['question']);
        $documents = $this->search->search($product, $searchText);
        $generation = [];
        $complete = false;

        if ($documents->isEmpty()) {
            $fallback = trim((string) $settings->get('fallback_message', ''));
            $answer = $fallback !== ''
                ? $fallback
                : (string) config('ai-support.chat.fallback_message', "I couldn't find an answer in the documentation. Please contact our support team.");
            $answer = GeminiProvider::sanitizeResponseText($answer);
            $sources = [];
        } else {
            $history = $previous === null ? [] : [
                ['role' => 'user', 'content' => $previous['question'] !== '' ? $previous['question'] : '(earlier question)'],
                ['role' => 'assistant', 'content' => $previous['answer']],
            ];
            $result = $this->provider->generate($question, $this->buildContext($documents, $searchText), $history);
            $answer = GeminiProvider::sanitizeResponseText((string) $result['answer']);
            $usage = $result['usage'] ?? [];
            $generation = [
                'model' => $result['model'],
                'input_tokens' => $usage['promptTokenCount'] ?? null,
                'output_tokens' => isset($usage['candidatesTokenCount'])
                    ? (int) $usage['candidatesTokenCount'] + (int) ($usage['thoughtsTokenCount'] ?? 0)
                    : null,
            ];
            $complete = $answer !== '' && ($result['finish_reason'] ?? null) !== 'MAX_TOKENS';
            if ($answer === '') {
                $answer = (string) config('ai-support.chat.fallback_message', "I couldn't find an answer in the documentation. Please contact our support team.");
            }
            $sources = $documents->map(fn($d) => ['title' => $d->title, 'url' => $d->url])->values()->all();
        }

        // Only complete answers produced without an earlier turn stand on their own for other people.
        $reusable = $complete && $previous === null;
        $conversation = $this->sharedConversation($productSlug);

        if ($reusable) {
            $existing = $this->refreshIdenticalAnswer($product, $question, $answer, $documents, $tenantKey);
            if ($existing !== null) {
                $this->recordQuestionOnce($conversation, $question, $existing);

                return $this->response($product, $existing->answerMessage, $answer, $sources, $tenantKey, false);
            }
        } elseif ($documents->isNotEmpty() && !$complete) {
            Log::info('AI Support answer was not stored for reuse', ['reason' => 'answer_cut_off_by_output_limit']);
        }

        [$questionMessage, $answerMessage] = $this->storeExchange($conversation, $question, $generation + [
            'content' => $answer,
            'sources' => $sources,
        ]);

        if ($reusable) {
            $this->rememberAnswer($product, $question, $questionMessage, $answerMessage, $documents, $tenantKey);
        }

        return $this->response($product, $answerMessage, $answer, $sources, $tenantKey, false);
    }

    /**
     * Identifier of the one conversation a product's chats are stored in.
     */
    public static function sharedConversationUuid(string $productSlug): string
    {
        $hash = hash('sha256', 'ai-support-shared:' . $productSlug);

        return implode('-', [substr($hash, 0, 8), substr($hash, 8, 4), '5' . substr($hash, 13, 3), 'a' . substr($hash, 17, 3), substr($hash, 20, 12)]);
    }

    /**
     * Proof that a response was delivered to this caller. Required to rate it or follow up on it.
     */
    public function messageToken(string $productSlug, int $messageId, ?string $tenantKey): string
    {
        $key = (string) config('app.key', '');

        return hash_hmac('sha256', 'message:' . $productSlug . ':' . $messageId . ':' . $tenantKey, $key !== '' ? $key : __FILE__);
    }

    public function verifyMessageToken(string $productSlug, int $messageId, ?string $tenantKey, string $token): bool
    {
        return hash_equals($this->messageToken($productSlug, $messageId, $tenantKey), $token);
    }

    private function sharedConversation(string $productSlug): Conversation
    {
        $uuid = self::sharedConversationUuid($productSlug);
        $find = fn() => Conversation::where('conversation_uuid', $uuid)->first();

        if ($conversation = $find()) {
            return $conversation;
        }

        try {
            return Conversation::create([
                'product_slug' => $productSlug,
                'conversation_uuid' => $uuid,
                'metadata' => ['shared' => true],
            ]);
        } catch (QueryException $e) {
            // Another request created it first.
            return $find() ?? throw $e;
        }
    }

    /**
     * @return array{question: string, answer: string}|null
     */
    private function previousExchange(Product $product, ?int $messageId, ?string $token, ?string $tenantKey): ?array
    {
        if ($messageId === null || $token === null || !$this->verifyMessageToken($product->slug, $messageId, $tenantKey, $token)) {
            return null;
        }

        $message = Message::where('role', 'assistant')->find($messageId);
        if (!$message) {
            return null;
        }

        $questionId = $message->question_message_id;
        if ($questionId === null && $message->answer_id !== null) {
            $questionId = Answer::query()->whereKey($message->answer_id)->value('question_message_id');
        }

        return [
            'question' => $questionId === null ? '' : mb_substr((string) Message::whereKey($questionId)->value('content'), 0, 300),
            'answer' => mb_substr((string) $message->content, 0, self::PREVIOUS_ANSWER_CHARACTERS),
        ];
    }

    private function buildContext(Collection $documents, string $searchText): string
    {
        $primary = (int) config('ai-support.retrieval.max_primary_document_characters', 8000);
        $related = (int) config('ai-support.retrieval.max_related_document_characters', 2000);

        $context = $documents->values()->map(
            fn($d, $position) => "DOCUMENT: {$d->title}\nURL: {$d->url}\nCONTENT:\n"
                . $this->search->excerpt((string) $d->content, $searchText, $position === 0 ? $primary : $related)
        )->implode("\n\n---\n\n");

        return mb_substr($context, 0, (int) config('ai-support.retrieval.max_context_characters', 16000));
    }

    /**
     * @return array{0: Message, 1: Message}
     */
    private function storeExchange(Conversation $conversation, string $question, array $answer): array
    {
        [$questionMessage, $answerMessage] = $conversation->getConnection()->transaction(fn() => [
            $conversation->messages()->create(['role' => 'user', 'content' => $question]),
            $conversation->messages()->create(['role' => 'assistant'] + $answer),
        ]);

        try {
            // A query update leaves the model clean if the column is not migrated yet.
            Message::whereKey($answerMessage->id)->update(['question_message_id' => $questionMessage->id]);
        } catch (Throwable $e) {
            Log::warning('AI Support could not link an answer to its question; run the package migrations', ['exception' => $e]);
        }

        return [$questionMessage, $answerMessage];
    }

    private function findStoredAnswer(Product $product, string $question, ?string $tenantKey): ?array
    {
        try {
            return $this->answers()->find($product, $question, $tenantKey);
        } catch (Throwable $e) {
            // Reuse is an optimisation: a failure here (such as a pending migration) must not break chat.
            Log::warning('AI Support answer lookup failed', ['exception' => $e]);

            return null;
        }
    }

    /**
     * Serve the stored response itself, so repeats add no copy and its rating stays in one place.
     */
    private function replyFromStoredAnswer(Product $product, string $question, array $stored, ?string $tenantKey): array
    {
        /** @var Message $message */
        $message = $stored['message'];

        $this->recordQuestionOnce($this->sharedConversation($product->slug), $question, $stored['answer']);

        try {
            $this->answers()->markReused($stored['answer']);
        } catch (Throwable $e) {
            Log::warning('AI Support answer reuse bookkeeping failed', ['exception' => $e]);
        }

        return $this->response($product, $message, (string) $message->content, $message->sources ?? [], $tenantKey, true);
    }

    /**
     * Keep each distinct wording once, pointing at the answer that served it.
     */
    private function recordQuestionOnce(Conversation $conversation, string $question, Answer $answer): void
    {
        try {
            if (!$conversation->messages()->where('role', 'user')->where('content', $question)->exists()) {
                $conversation->messages()->create(['role' => 'user', 'content' => $question, 'answer_id' => $answer->id]);
            }
        } catch (Throwable $e) {
            Log::warning('AI Support could not record a question', ['exception' => $e]);
        }
    }

    private function refreshIdenticalAnswer(
        Product $product,
        string $question,
        string $content,
        Collection $documents,
        ?string $tenantKey
    ): ?Answer {
        try {
            $existing = $this->answers()->findIdentical($product, $question, $content, $tenantKey);
            if ($existing !== null) {
                $this->answers()->refresh($existing, $product, $documents);
            }

            return $existing;
        } catch (Throwable $e) {
            Log::warning('AI Support answer indexing failed', ['exception' => $e]);

            return null;
        }
    }

    private function rememberAnswer(
        Product $product,
        string $question,
        Message $questionMessage,
        Message $answerMessage,
        Collection $documents,
        ?string $tenantKey
    ): void {
        try {
            $this->answers()->remember($product, $question, $questionMessage, $answerMessage, $documents, $tenantKey);
        } catch (Throwable $e) {
            Log::warning('AI Support answer indexing failed', ['exception' => $e]);
        }
    }

    private function response(
        Product $product,
        Message $message,
        string $answer,
        array $sources,
        ?string $tenantKey,
        bool $reused
    ): array {
        return [
            'conversation_id' => self::sharedConversationUuid($product->slug),
            'answer' => $answer,
            'sources' => $sources,
            'message_id' => $message->id,
            'message_token' => $this->messageToken($product->slug, (int) $message->id, $tenantKey),
            'reused' => $reused,
        ];
    }

    private function answers(): AnswerReuseService
    {
        return $this->answers ??= app(AnswerReuseService::class);
    }
}
