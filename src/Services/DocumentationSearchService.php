<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Support\Collection;
use MaheshKerai\SupportAssistant\Models\Document;
use MaheshKerai\SupportAssistant\Models\Product;

class DocumentationSearchService
{
    private const STOPWORDS = [
        'a',
        'an',
        'and',
        'are',
        'as',
        'at',
        'be',
        'by',
        'can',
        'could',
        'did',
        'do',
        'does',
        'for',
        'from',
        'get',
        'give',
        'had',
        'has',
        'have',
        'help',
        'how',
        'i',
        'if',
        'in',
        'into',
        'is',
        'it',
        'its',
        'me',
        'my',
        'need',
        'of',
        'on',
        'or',
        'our',
        'please',
        'should',
        'show',
        'tell',
        'that',
        'the',
        'their',
        'there',
        'these',
        'this',
        'those',
        'to',
        'use',
        'using',
        'want',
        'was',
        'we',
        'were',
        'what',
        'when',
        'where',
        'which',
        'who',
        'why',
        'will',
        'with',
        'would',
        'you',
        'your',
    ];

    public function search(Product $product, string $question): Collection
    {
        $concepts = $this->extractConcepts($question);
        if ($concepts === []) {
            return collect();
        }

        $candidates = $this->fetchCandidates($product, $concepts);
        if ($candidates->isEmpty()) {
            return collect();
        }

        $normalizedQuestion = $this->normalizeText($question);

        $scored = $candidates->map(function (Document $document) use ($concepts, $normalizedQuestion): array {
            $score = $this->scoreDocument($document, $concepts, $normalizedQuestion);

            return ['document' => $document, 'score' => $score];
        })->filter(fn(array $item) => $item['score'] > 0)
            ->sortByDesc('score')
            ->values();

        if ($scored->isEmpty()) {
            return collect();
        }

        $topScore = $scored->first()['score'];
        $minScore = count($concepts) > 1 ? max(15.0, $topScore * 0.45) : 1.0;
        $limit = (int) config('ai-support.retrieval.max_documents', 5);

        return $scored
            ->filter(fn(array $item) => $item['score'] >= $minScore)
            ->take($limit)
            ->pluck('document')
            ->values();
    }

    /**
     * The contiguous part of a page that says most about the question, so long pages cost
     * fewer tokens without breaking a sequence of steps apart.
     */
    public function excerpt(string $content, string $question, int $limit): string
    {
        $length = mb_strlen($content);
        if ($limit <= 0 || $length <= $limit) {
            return $content;
        }

        $size = max(100, min(500, intdiv($limit, 4)));
        $terms = collect($this->extractConcepts($question))->flatten()->unique()->values()->all();
        $scores = array_map(function (string $chunk) use ($terms): float {
            $score = 0.0;
            foreach ($terms as $term) {
                $hits = mb_substr_count(mb_strtolower($chunk), $term);
                // Covering more of the question matters more than repeating one word.
                $score += $hits > 0 ? 1.0 + min(10, $hits) / 10 : 0.0;
            }

            return $score;
        }, mb_str_split($content, $size));

        $window = max(1, intdiv($limit, $size));
        $last = max(0, count($scores) - $window);
        $sum = array_sum(array_slice($scores, 0, $window));
        $best = 0;
        $bestSum = $sum;
        for ($start = 1; $start <= $last; $start++) {
            $sum += $scores[$start + $window - 1] - $scores[$start - 1];
            if ($sum > $bestSum + 0.0001) {
                $best = $start;
                $bestSum = $sum;
            }
        }

        // The earliest best window can end on its first match; move up so the text after it is kept.
        if ($bestSum > 0.0001) {
            for ($first = $best; $scores[$first] <= 0.0 && $first < $last; $first++);
            $best = max($best, min($last, $first - 1));
        }

        $offset = $best * $size;
        $text = mb_substr($content, $offset, $limit);
        if ($offset > 0) {
            $space = mb_strpos($text, ' ');
            $text = '… ' . ($space !== false && $space < 80 ? mb_substr($text, $space + 1) : $text);
        }

        return $offset + $limit < $length ? $text . ' …' : $text;
    }

    /**
     * Extract meaningful query concepts along with simple singular/spacing variants.
     *
     * @return list<list<string>>
     */
    private function extractConcepts(string $question): array
    {
        $rawTokens = preg_split('/[^\pL\pN_-]+/u', mb_strtolower($question)) ?: [];
        $tokens = collect($rawTokens)
            ->map(fn(string $t) => trim($t, '-_'))
            ->filter(fn(string $t) => mb_strlen($t) >= 2)
            ->values();

        $meaningful = $tokens
            ->reject(fn(string $t) => in_array($t, self::STOPWORDS, true))
            ->unique()
            ->take(8)
            ->values();

        if ($meaningful->isEmpty()) {
            $meaningful = $tokens->unique()->take(8)->values();
        }

        return $meaningful->map(fn(string $term) => $this->termVariants($term))->all();
    }

    /**
     * @return list<string>
     */
    private function termVariants(string $term): array
    {
        $variants = [$term];

        if ($term === 'setup') {
            $variants[] = 'set up';
        } elseif (str_ends_with($term, 'ies') && mb_strlen($term) > 4) {
            $variants[] = mb_substr($term, 0, -3) . 'y';
        } elseif (str_ends_with($term, 's') && !str_ends_with($term, 'ss') && mb_strlen($term) > 3) {
            $variants[] = mb_substr($term, 0, -1);
        }

        return array_values(array_unique($variants));
    }

    private function fetchCandidates(Product $product, array $concepts): Collection
    {
        $allTerms = collect($concepts)->flatten()->unique()->values()->all();

        $query = Document::query()
            ->where('product_id', $product->id)
            ->where(function ($q) use ($allTerms) {
                foreach ($allTerms as $term) {
                    $like = '%' . $term . '%';
                    $q->orWhereRaw('LOWER(title) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(url) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(content) LIKE ?', [$like]);
                }
            });

        $scoreSqlParts = [];
        $bindings = [];

        foreach ($concepts as $variants) {
            $titleLikes = [];
            $urlLikes = [];
            $contentLikes = [];
            $titleBindings = [];
            $urlBindings = [];
            $contentBindings = [];

            foreach ($variants as $term) {
                $like = '%' . $term . '%';
                $titleLikes[] = 'LOWER(title) LIKE ?';
                $titleBindings[] = $like;
                $urlLikes[] = 'LOWER(url) LIKE ?';
                $urlBindings[] = $like;
                $contentLikes[] = 'LOWER(content) LIKE ?';
                $contentBindings[] = $like;
            }

            $scoreSqlParts[] = '(CASE WHEN (' . implode(' OR ', $titleLikes) . ') THEN 20 ELSE 0 END)';
            array_push($bindings, ...$titleBindings);
            $scoreSqlParts[] = '(CASE WHEN (' . implode(' OR ', $urlLikes) . ') THEN 15 ELSE 0 END)';
            array_push($bindings, ...$urlBindings);
            $scoreSqlParts[] = '(CASE WHEN (' . implode(' OR ', $contentLikes) . ') THEN 5 ELSE 0 END)';
            array_push($bindings, ...$contentBindings);
        }

        $scoreExpression = implode(' + ', $scoreSqlParts);

        return $query
            ->orderByRaw("({$scoreExpression}) DESC", $bindings)
            ->limit(40)
            ->get();
    }

    private function scoreDocument(Document $document, array $concepts, string $normalizedQuestion): float
    {
        $title = $this->normalizeText((string) $document->title);
        $urlPath = $this->normalizeText((string) (parse_url((string) $document->url, PHP_URL_PATH) ?: $document->url));
        $content = $this->normalizeText((string) $document->content);

        $score = 0.0;
        $matchedConcepts = 0;

        foreach ($concepts as $variants) {
            $conceptScore = 0.0;
            $matched = false;

            foreach ($variants as $term) {
                $pattern = '/(?<![\pL\pN])' . preg_quote($term, '/') . '(?![\pL\pN])/u';

                if (str_contains($title, $term)) {
                    $matched = true;
                    $conceptScore = max($conceptScore, preg_match($pattern, $title) ? 50.0 : 35.0);
                }

                if (str_contains($urlPath, $term)) {
                    $matched = true;
                    $conceptScore = max($conceptScore, preg_match($pattern, $urlPath) ? 40.0 : 28.0);
                }

                $exactHits = preg_match_all($pattern, $content);
                if ($exactHits > 0) {
                    $matched = true;
                    $conceptScore = max($conceptScore, 10.0 + min(12.0, log(1 + $exactHits) * 5.0));
                } elseif (str_contains($content, $term)) {
                    $matched = true;
                    $conceptScore = max($conceptScore, 6.0);
                }
            }

            if ($matched) {
                $matchedConcepts++;
                $score += $conceptScore;
            }
        }

        if ($matchedConcepts === 0) {
            return 0.0;
        }

        // Reward documents covering multiple distinct query concepts.
        $score += $matchedConcepts * 30.0;
        if ($matchedConcepts === count($concepts) && count($concepts) > 1) {
            $score += 35.0;
        }

        // Boost exact multi-word phrase matches inside title or URL path.
        $phraseTokens = array_map(fn(array $v) => $v[0], $concepts);
        if (count($phraseTokens) >= 2) {
            $phrase = implode(' ', $phraseTokens);
            if ($phrase !== '' && (str_contains($title, $phrase) || str_contains($urlPath, $phrase) || str_contains($content, $phrase))) {
                $score += 25.0;
            }
            if ($normalizedQuestion !== '' && str_contains($content, $normalizedQuestion)) {
                $score += 25.0;
            }
        }

        return $score;
    }

    private function normalizeText(string $text): string
    {
        $clean = preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower($text)) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $clean) ?? '');
    }
}
