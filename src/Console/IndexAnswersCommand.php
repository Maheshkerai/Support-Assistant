<?php

namespace MaheshKerai\SupportAssistant\Console;

use Illuminate\Console\Command;
use MaheshKerai\SupportAssistant\Models\Conversation;
use MaheshKerai\SupportAssistant\Models\Document;
use MaheshKerai\SupportAssistant\Models\Message;
use MaheshKerai\SupportAssistant\Models\Product;
use MaheshKerai\SupportAssistant\Services\AiChatService;
use MaheshKerai\SupportAssistant\Services\AnswerReuseService;
use MaheshKerai\SupportAssistant\Services\TenantResolver;

class IndexAnswersCommand extends Command
{
    protected $signature = 'ai-support:index-answers
        {product? : Product slug; all active products when omitted}
        {--force : Skip the single-tenant confirmation}';

    protected $description = 'Make answers from existing conversations available for reuse';

    public function handle(AnswerReuseService $answers, TenantResolver $tenants): int
    {
        $this->warn('Stored conversations do not record which tenant they came from.');
        $this->warn('All of them will be filed under the tenant resolved for this console process.');
        if (!$this->option('force') && !$this->confirm('Is this a single-tenant installation, safe to share these answers?')) {
            $this->info('Nothing was indexed.');

            return self::SUCCESS;
        }

        $tenantKey = $tenants->current(request());
        if ($tenantKey === null || !$answers->enabled()) {
            $this->error('Answer reuse is disabled, or no tenant could be resolved.');

            return self::FAILURE;
        }

        $products = Product::query()
            ->where('is_active', true)
            ->when($this->argument('product'), fn($q, $slug) => $q->where('slug', $slug))
            ->get();

        foreach ($products as $product) {
            $indexed = 0;
            $maxAgeDays = (int) config('ai-support.answer_reuse.max_age_days', 30);

            Conversation::query()
                ->where('product_slug', $product->slug)
                // Exchanges in the shared conversation are indexed as they happen.
                ->where('conversation_uuid', '!=', AiChatService::sharedConversationUuid($product->slug))
                ->when($maxAgeDays > 0, fn($q) => $q->where('created_at', '>=', now()->subDays($maxAgeDays)))
                ->chunkById(200, function ($conversations) use ($answers, $product, $tenantKey, &$indexed): void {
                    foreach ($conversations as $conversation) {
                        $indexed += $this->indexOpeningExchange($answers, $product, $conversation, $tenantKey) ? 1 : 0;
                    }
                });

            $this->info("{$product->slug}: {$indexed} answer(s) indexed.");
        }

        return self::SUCCESS;
    }

    /**
     * Only the first exchange is standalone, and only if its documentation is provably unchanged since.
     */
    private function indexOpeningExchange(
        AnswerReuseService $answers,
        Product $product,
        Conversation $conversation,
        string $tenantKey
    ): bool {
        $opening = $conversation->messages()->orderBy('id')->limit(2)->get();
        if ($opening->count() < 2) {
            return false;
        }

        /** @var Message $question */
        /** @var Message $answer */
        [$question, $answer] = [$opening[0], $opening[1]];
        if (
            $question->role !== 'user'
            || $answer->role !== 'assistant'
            || $answer->model === null
            || $answer->answer_id !== null
            || empty($answer->sources)
            || $answer->created_at === null
        ) {
            return false;
        }

        $hashes = collect($answer->sources)->pluck('url')->filter()->map(fn($url) => hash('sha256', (string) $url))->unique();
        $documents = Document::query()->where('product_id', $product->id)->whereIn('url_hash', $hashes->all())->get();
        if ($documents->isEmpty() || $documents->count() !== $hashes->count()) {
            return false;
        }

        $changedSince = Document::query()
            ->where('product_id', $product->id)
            ->where(function ($q) use ($documents, $answer) {
                $q->where('created_at', '>', $answer->created_at)
                    ->orWhere(fn($inner) => $inner
                        ->whereIn('id', $documents->pluck('id')->all())
                        ->where('updated_at', '>', $answer->created_at));
            })
            ->exists();
        if ($changedSince) {
            return false;
        }

        return $answers->remember($product, (string) $question->content, $question, $answer, $documents, $tenantKey, $answer->created_at) !== null;
    }
}
