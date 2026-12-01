<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Support\Str;
use MaheshKerai\SupportAssistant\Models\Product;
use MaheshKerai\SupportAssistant\Models\Conversation;
use MaheshKerai\SupportAssistant\Models\Message;
use RuntimeException;

class AiChatService
{
    public function __construct(
        private DocumentationSearchService $search,
        private GeminiProvider $provider,
        private ?Settings $settings = null
    ) {}

    public function reply(string $productSlug, string $question, ?string $conversationUuid = null, ?int $userId = null): array
    {
        $settings = $this->settings ?? app(Settings::class);
        if (!(bool) $settings->get('enabled', config('ai-support.enabled', true))) {
            throw new RuntimeException('AI support is currently disabled.');
        }

        $product = Product::where('slug', $productSlug)->where('is_active', true)->firstOrFail();
        $conversation = $conversationUuid
            ? Conversation::where('conversation_uuid', $conversationUuid)->where('product_slug', $productSlug)->first()
            : null;

        if (!$conversation) {
            $conversation = Conversation::create([
                'product_slug' => $productSlug,
                'conversation_uuid' => (string) Str::uuid(),
                'user_id' => $userId,
            ]);
        } elseif ($conversation->user_id && $userId && $conversation->user_id !== $userId) {
            throw new RuntimeException('Conversation access denied.');
        }

        $history = $conversation->messages()->latest()->take(8)->get()->reverse()
            ->map(fn($m) => ['role' => $m->role, 'content' => $m->content])->values()->all();

        $documents = $this->search->search($product, $question);
        $context = $documents->map(
            fn($d) =>
            "DOCUMENT: {$d->title}\nURL: {$d->url}\nCONTENT:\n" . mb_substr($d->content, 0, 8000)
        )->implode("\n\n---\n\n");
        $context = mb_substr($context, 0, (int) config('ai-support.retrieval.max_context_characters', 24000));

        $conversation->messages()->create(['role' => 'user', 'content' => $question]);

        if ($documents->isEmpty()) {
            $fallback = trim((string) $settings->get('fallback_message', ''));
            $answer = $fallback !== ''
                ? $fallback
                : (string) config('ai-support.chat.fallback_message', "I couldn't find an answer in the documentation. Please contact our support team.");
            $answer = GeminiProvider::sanitizeResponseText($answer);
            $model = null;
            $sources = [];
            $usage = [];
        } else {
            $result = $this->provider->generate($question, $context, $history);
            $answer = GeminiProvider::sanitizeResponseText((string) $result['answer']);
            if ($answer === '') {
                $answer = (string) config('ai-support.chat.fallback_message', "I couldn't find an answer in the documentation. Please contact our support team.");
            }
            $model = $result['model'];
            $usage = $result['usage'] ?? [];
            $sources = $documents->map(fn($d) => ['title' => $d->title, 'url' => $d->url])->values()->all();
        }

        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $answer,
            'sources' => $sources,
            'model' => $model,
            'input_tokens' => $usage['promptTokenCount'] ?? null,
            'output_tokens' => isset($usage['candidatesTokenCount'])
                ? (int) $usage['candidatesTokenCount'] + (int) ($usage['thoughtsTokenCount'] ?? 0)
                : null,
        ]);

        return ['conversation_id' => $conversation->conversation_uuid, 'answer' => $answer, 'sources' => $sources];
    }
}
