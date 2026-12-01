<?php

namespace MaheshKerai\SupportAssistant\Console;

use Illuminate\Console\Command;
use MaheshKerai\SupportAssistant\Services\DocumentationSyncService;

class SyncDocumentationCommand extends Command
{
    protected $signature = 'ai-support:sync {product? : Product slug} {--run-id= : Execution tracking ID}';
    protected $description = 'Import documentation pages from configured product sitemaps';

    public function handle(DocumentationSyncService $sync): int
    {
        $slug = $this->argument('product');
        $runId = $this->option('run-id');

        $state = $sync->executeSync(
            is_string($slug) ? $slug : null,
            is_string($runId) && $runId !== '' ? $runId : null,
            function (string $level, string $message): void {
                match ($level) {
                    'warn' => $this->warn($message),
                    'error' => $this->error($message),
                    default => $this->info($message),
                };
            }
        );

        return ($state['status'] ?? '') === 'failed' ? self::FAILURE : self::SUCCESS;
    }
}
