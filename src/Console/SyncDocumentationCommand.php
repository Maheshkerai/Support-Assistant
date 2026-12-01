<?php

namespace MaheshKerai\SupportAssistant\Console;

use Illuminate\Console\Command;
use MaheshKerai\SupportAssistant\Services\DocumentationSyncService;

class SyncDocumentationCommand extends Command
{
    protected $signature = 'ai-support:sync {product? : Product slug} {--run-id= : Execution tracking ID} {--step : Execute a single batch step for web-driven syncs}';
    protected $description = 'Import documentation pages from configured product sitemaps';

    public function handle(DocumentationSyncService $sync): int
    {
        $slug = $this->argument('product');
        $runId = $this->option('run-id');
        $resolvedSlug = is_string($slug) ? $slug : null;
        $resolvedRunId = is_string($runId) && $runId !== '' ? $runId : null;

        if ((bool) $this->option('step') && $resolvedRunId !== null) {
            $state = $sync->executeSyncStep($resolvedRunId, $resolvedSlug);
        } else {
            $state = $sync->executeSync(
                $resolvedSlug,
                $resolvedRunId,
                function (string $level, string $message): void {
                    match ($level) {
                        'warn' => $this->warn($message),
                        'error' => $this->error($message),
                        default => $this->info($message),
                    };
                }
            );
        }

        return ($state['status'] ?? '') === 'failed' ? self::FAILURE : self::SUCCESS;
    }
}
