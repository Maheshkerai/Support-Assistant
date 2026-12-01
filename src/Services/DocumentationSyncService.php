<?php

namespace MaheshKerai\SupportAssistant\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use MaheshKerai\SupportAssistant\Models\Document;
use MaheshKerai\SupportAssistant\Models\Product;
use RuntimeException;
use Symfony\Component\Process\PhpExecutableFinder;
use Throwable;

class DocumentationSyncService
{
    private const SETTINGS_KEY = 'sync_state';
    private const PENDING_STALE_SECONDS = 45;
    private const PROGRESS_STALE_SECONDS = 600;

    public function __construct(private Settings $settings) {}

    public function getState(): array
    {
        $state = $this->settings->get(self::SETTINGS_KEY);
        if (is_array($state) && isset($state['status'])) {
            $state = $this->expireIfStale($state);

            return $this->normalizeState($state);
        }

        return $this->deriveInitialState();
    }

    public function queueSync(?string $productSlug = null): array
    {
        $slug = $this->cleanSlug($productSlug);

        $callback = function () use ($slug): array {
            $current = $this->getState();
            if (in_array($current['status'], ['pending', 'in_progress'], true)) {
                return ['started' => false, 'already_running' => true, 'state' => $current];
            }

            $query = Product::query()->where('is_active', true);
            if ($slug !== null) {
                $query->where('slug', $slug);
            }
            $productsCount = $query->count();

            $runId = (string) Str::uuid();
            $state = $this->normalizeState([
                'run_id' => $runId,
                'command' => $this->formatCommand($slug),
                'product_slug' => $slug,
                'status' => 'pending',
                'total' => 0,
                'processed' => 0,
                'synced_documents' => 0,
                'products_total' => $productsCount,
                'products_completed' => 0,
                'current_product' => null,
                'message' => 'Queued to start...',
                'error' => null,
                'started_at' => now()->toIso8601String(),
                'updated_at' => now()->toIso8601String(),
                'completed_at' => null,
            ]);

            $this->persistState($state);

            return ['started' => true, 'already_running' => false, 'state' => $state];
        };

        try {
            return Cache::lock('ai-support-sync-queue', 5)->block(5, $callback);
        } catch (Throwable) {
            return $callback();
        }
    }

    /**
     * Launch `php artisan ai-support:sync` in a detached OS process when possible.
     */
    public function launchBackgroundSync(?string $productSlug, string $runId): string
    {
        $slug = $this->cleanSlug($productSlug);
        $php = $this->resolvePhpCliBinary();
        if ($php === null) {
            return 'inline_required';
        }

        $artisan = base_path('artisan');
        if (!is_file($artisan)) {
            return 'inline_required';
        }

        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        if (DIRECTORY_SEPARATOR === '\\') {
            if (!function_exists('popen') || !function_exists('pclose') || in_array('popen', $disabled, true)) {
                return 'inline_required';
            }
            $parts = [
                escapeshellarg($php),
                escapeshellarg($artisan),
                'ai-support:sync',
            ];
            if ($slug !== null) {
                $parts[] = escapeshellarg($slug);
            }
            $parts[] = escapeshellarg('--run-id=' . $runId);
            $cmd = 'start /B "" ' . implode(' ', $parts) . ' > NUL 2>&1';
            $handle = @popen($cmd, 'r');
            if (is_resource($handle)) {
                pclose($handle);

                return 'async_cli';
            }

            return 'inline_required';
        }

        if (!function_exists('exec') || in_array('exec', $disabled, true)) {
            return 'inline_required';
        }

        $parts = [
            escapeshellarg($php),
            escapeshellarg($artisan),
            'ai-support:sync',
        ];
        if ($slug !== null) {
            $parts[] = escapeshellarg($slug);
        }
        $parts[] = escapeshellarg('--run-id=' . $runId);

        $shellCmd = 'nohup ' . implode(' ', $parts) . ' >/dev/null 2>&1 </dev/null & echo $!';
        $output = [];
        $code = 0;
        @exec($shellCmd, $output, $code);

        if ($code === 0 && isset($output[0]) && is_numeric(trim((string) $output[0]))) {
            return 'async_cli';
        }

        return 'inline_required';
    }

    /**
     * Execute the documentation sync synchronously while persisting live progress.
     */
    public function executeSync(?string $productSlug = null, ?string $runId = null, ?callable $onLog = null): array
    {
        @set_time_limit(0);
        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }

        $slug = $this->cleanSlug($productSlug);
        $resolvedRunId = $runId ?: (string) Str::uuid();

        $allMatching = Product::query()->where('is_active', true);
        if ($slug !== null) {
            $allMatching->where('slug', $slug);
        }
        $candidates = $allMatching->get();

        $state = $this->normalizeState([
            'run_id' => $resolvedRunId,
            'command' => $this->formatCommand($slug),
            'product_slug' => $slug,
            'status' => 'in_progress',
            'total' => 0,
            'processed' => 0,
            'synced_documents' => 0,
            'products_total' => $candidates->count(),
            'products_completed' => 0,
            'current_product' => null,
            'message' => 'Fetching documentation sitemaps...',
            'error' => null,
            'started_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
            'completed_at' => null,
        ]);
        $this->persistState($state);

        $syncable = [];
        $errors = [];

        foreach ($candidates as $product) {
            if (!$product->docs_sitemap_url || !$product->docs_base_url) {
                $msg = "Skipping {$product->slug}: sitemap/base URL missing.";
                $this->emit($onLog, 'warn', $msg);
                continue;
            }
            $syncable[] = $product;
        }

        if ($syncable === []) {
            $message = $slug !== null
                ? "No active product matching '{$slug}' with sitemap/base URLs found."
                : 'No active products with sitemap and base URLs found to sync.';
            $state['status'] = 'failed';
            $state['error'] = $message;
            $state['message'] = $message;
            $state['completed_at'] = now()->toIso8601String();

            return $this->persistState($state);
        }

        // First collect URLs from each sitemap so total page count is accurate up front.
        $queuedPlans = [];
        $totalUrls = 0;

        foreach ($syncable as $product) {
            $state['current_product'] = $product->name;
            $state['message'] = "Fetching sitemap for {$product->name}...";
            $this->persistState($state);

            try {
                $urls = $this->collectSitemapUrls($product);
                $queuedPlans[] = ['product' => $product, 'urls' => $urls];
                $totalUrls += count($urls);
            } catch (Throwable $e) {
                $errMsg = mb_substr($e->getMessage(), 0, 60000);
                $product->forceFill(['last_sync_error' => $errMsg])->save();
                $errors[] = "{$product->slug}: {$e->getMessage()}";
                $this->emit($onLog, 'error', "{$product->slug}: {$e->getMessage()}");
            }
        }

        $state['total'] = $totalUrls;
        $state['message'] = $totalUrls > 0
            ? "Found {$totalUrls} documentation page(s). Syncing..."
            : 'Completing sitemap sync...';
        $this->persistState($state);

        $processed = 0;
        $syncedDocuments = 0;
        $productsCompleted = 0;

        foreach ($queuedPlans as $plan) {
            /** @var Product $product */
            $product = $plan['product'];
            /** @var array<int, string> $urls */
            $urls = $plan['urls'];

            $state['current_product'] = $product->name;
            $this->persistState($state);

            try {
                $seen = [];
                foreach ($urls as $url) {
                    $seen[] = $url;
                    if ($this->indexPage($product, $url)) {
                        $syncedDocuments++;
                    }
                    $processed++;

                    $state['processed'] = $processed;
                    $state['synced_documents'] = $syncedDocuments;
                    $state['message'] = "Syncing {$product->name} ({$processed}/{$totalUrls} pages)...";
                    $this->persistState($state);
                }

                $seenHashes = array_map(static fn(string $u): string => hash('sha256', $u), $seen);
                $deleteQuery = Document::where('product_id', $product->id);
                if ($seenHashes !== []) {
                    $deleteQuery->whereNotIn('url_hash', $seenHashes);
                }
                $deleteQuery->delete();

                $product->forceFill(['last_synced_at' => now(), 'last_sync_error' => null])->save();
                $productsCompleted++;
                $state['products_completed'] = $productsCompleted;
                $this->emit($onLog, 'info', "Synced {$product->name}");
            } catch (Throwable $e) {
                $errMsg = mb_substr($e->getMessage(), 0, 60000);
                $product->forceFill(['last_sync_error' => $errMsg])->save();
                $errors[] = "{$product->slug}: {$e->getMessage()}";
                $this->emit($onLog, 'error', "{$product->slug}: {$e->getMessage()}");
            }
        }

        $state['current_product'] = null;
        $state['completed_at'] = now()->toIso8601String();

        if ($errors !== []) {
            $combined = implode(' | ', $errors);
            $state['status'] = 'failed';
            $state['error'] = $combined;
            $state['message'] = mb_substr($combined, 0, 500);
        } else {
            $state['status'] = 'completed';
            $state['processed'] = $totalUrls;
            $state['synced_documents'] = $syncedDocuments;
            $state['error'] = null;
            $state['message'] = "Synced {$syncedDocuments} page(s) across {$productsCompleted} product(s).";
        }

        return $this->persistState($state);
    }

    /**
     * @return array<int, string>
     */
    private function collectSitemapUrls(Product $product): array
    {
        $sitemap = Http::timeout((int) config('ai-support.documentation.timeout', 25))
            ->withUserAgent((string) config('ai-support.documentation.user_agent'))
            ->get($product->docs_sitemap_url)
            ->throw()
            ->body();

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($sitemap);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$xml) {
            throw new RuntimeException('Invalid sitemap XML.');
        }

        $base = rtrim((string) $product->docs_base_url, '/');
        $baseParts = parse_url($base);
        $urls = [];

        foreach ($xml->url as $item) {
            $url = trim((string) $item->loc);
            if ($url === '') {
                continue;
            }
            $parts = parse_url($url);
            if (!$parts || !$baseParts || strtolower($parts['host'] ?? '') !== strtolower($baseParts['host'] ?? '')) {
                continue;
            }
            if (!str_starts_with($url, $base . '/') && $url !== $base) {
                continue;
            }
            $urls[] = $url;
        }

        return array_values(array_unique($urls));
    }

    private function indexPage(Product $product, string $url): bool
    {
        $html = Http::timeout((int) config('ai-support.documentation.timeout', 25))
            ->withUserAgent((string) config('ai-support.documentation.user_agent'))
            ->get($url)
            ->throw()
            ->body();

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded) {
            return false;
        }

        $xpath = new DOMXPath($dom);
        $article = $xpath->query('//article')->item(0) ?: $xpath->query('//main')->item(0);
        if (!$article) {
            return false;
        }

        foreach ($xpath->query('.//script|.//style|.//nav|.//button', $article) as $node) {
            $node->parentNode?->removeChild($node);
        }

        $title = trim($xpath->query('.//h1', $article)->item(0)?->textContent ?? '');
        $content = trim((string) preg_replace('/\s+/u', ' ', (string) $article->textContent));
        if (mb_strlen($content) < 40) {
            return false;
        }

        Document::updateOrCreate(
            ['product_id' => $product->id, 'url_hash' => hash('sha256', $url)],
            [
                'url' => $url,
                'title' => $title ?: $product->name,
                'content' => $content,
                'content_hash' => hash('sha256', $content),
            ]
        );

        return true;
    }

    private function resolvePhpCliBinary(): ?string
    {
        $configured = config('ai-support.sync.php_binary');
        $candidates = array_filter([
            is_string($configured) ? trim($configured) : null,
            PHP_SAPI === 'cli' ? PHP_BINARY : null,
            PHP_BINDIR . DIRECTORY_SEPARATOR . 'php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
            PHP_BINDIR . DIRECTORY_SEPARATOR . (DIRECTORY_SEPARATOR === '\\' ? 'php.exe' : 'php'),
            (new PhpExecutableFinder())->find(false) ?: null,
            '/opt/homebrew/opt/php@' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '/bin/php',
            '/opt/homebrew/bin/php',
            '/usr/local/bin/php',
            '/usr/bin/php',
        ]);

        foreach ($candidates as $path) {
            $base = strtolower(basename($path));
            if (
                str_contains($base, 'fpm')
                || str_contains($base, 'cgi')
                || str_contains($base, 'httpd')
                || str_contains($base, 'lsphp')
            ) {
                continue;
            }
            if (@is_file($path) && (DIRECTORY_SEPARATOR === '\\' || @is_executable($path))) {
                return $path;
            }
        }

        return null;
    }

    private function deriveInitialState(): array
    {
        $products = Product::withCount('documents')->get();
        $active = $products->where('is_active', true);

        if ($active->isEmpty()) {
            return $this->normalizeState([
                'run_id' => null,
                'command' => $this->formatCommand(null),
                'product_slug' => null,
                'status' => 'pending',
                'total' => 0,
                'processed' => 0,
                'synced_documents' => 0,
                'products_total' => 0,
                'products_completed' => 0,
                'current_product' => null,
                'message' => 'Ready to sync when an active product is added.',
                'error' => null,
                'started_at' => null,
                'updated_at' => null,
                'completed_at' => null,
            ]);
        }

        $errored = $active->first(fn(Product $p) => (string) $p->last_sync_error !== '');
        if ($errored) {
            return $this->normalizeState([
                'run_id' => null,
                'command' => $this->formatCommand(null),
                'product_slug' => null,
                'status' => 'failed',
                'total' => 0,
                'processed' => 0,
                'synced_documents' => (int) $active->sum('documents_count'),
                'products_total' => $active->count(),
                'products_completed' => $active->whereNotNull('last_synced_at')->count(),
                'current_product' => null,
                'message' => (string) $errored->last_sync_error,
                'error' => (string) $errored->last_sync_error,
                'started_at' => null,
                'updated_at' => null,
                'completed_at' => null,
            ]);
        }

        $allSynced = $active->every(fn(Product $p) => $p->last_synced_at !== null);
        if ($allSynced) {
            $docsCount = (int) $active->sum('documents_count');
            $latestSync = $active->max('last_synced_at');

            return $this->normalizeState([
                'run_id' => null,
                'command' => $this->formatCommand(null),
                'product_slug' => null,
                'status' => 'completed',
                'total' => $docsCount,
                'processed' => $docsCount,
                'synced_documents' => $docsCount,
                'products_total' => $active->count(),
                'products_completed' => $active->count(),
                'current_product' => null,
                'message' => "Synced {$docsCount} page(s) across {$active->count()} active product(s).",
                'error' => null,
                'started_at' => null,
                'updated_at' => null,
                'completed_at' => $latestSync ? (string) $latestSync : null,
            ]);
        }

        return $this->normalizeState([
            'run_id' => null,
            'command' => $this->formatCommand(null),
            'product_slug' => null,
            'status' => 'pending',
            'total' => 0,
            'processed' => 0,
            'synced_documents' => (int) $active->sum('documents_count'),
            'products_total' => $active->count(),
            'products_completed' => $active->whereNotNull('last_synced_at')->count(),
            'current_product' => null,
            'message' => 'Pending execution. Click Run to index configured sitemaps.',
            'error' => null,
            'started_at' => null,
            'updated_at' => null,
            'completed_at' => null,
        ]);
    }

    private function expireIfStale(array $state): array
    {
        $status = (string) ($state['status'] ?? 'pending');
        if (!in_array($status, ['pending', 'in_progress'], true)) {
            return $state;
        }

        $updatedAt = $state['updated_at'] ?? $state['started_at'] ?? null;
        if (!$updatedAt) {
            return $state;
        }

        $elapsed = now()->getTimestamp() - strtotime((string) $updatedAt);
        $limit = $status === 'pending' ? self::PENDING_STALE_SECONDS : self::PROGRESS_STALE_SECONDS;

        if ($elapsed > $limit) {
            $state['status'] = 'failed';
            $state['error'] = 'Sync timed out before finishing. Please try running again.';
            $state['message'] = $state['error'];
            $state['completed_at'] = now()->toIso8601String();
            $this->persistState($this->normalizeState($state));
        }

        return $state;
    }

    private function persistState(array $state): array
    {
        $state['updated_at'] = now()->toIso8601String();
        $normalized = $this->normalizeState($state);
        $this->settings->put(self::SETTINGS_KEY, $normalized);

        return $normalized;
    }

    private function normalizeState(array $state): array
    {
        $status = (string) ($state['status'] ?? 'pending');
        if (!in_array($status, ['pending', 'in_progress', 'completed', 'failed'], true)) {
            $status = 'pending';
        }

        $total = max(0, (int) ($state['total'] ?? 0));
        $processed = max(0, (int) ($state['processed'] ?? 0));
        $percent = $status === 'completed'
            ? 100
            : ($total > 0 ? (int) min(99, floor(($processed / $total) * 100)) : 0);

        return [
            'run_id' => $state['run_id'] ?? null,
            'command' => $state['command'] ?? $this->formatCommand($state['product_slug'] ?? null),
            'product_slug' => $state['product_slug'] ?? null,
            'status' => $status,
            'status_label' => match ($status) {
                'in_progress' => 'In Progress',
                'completed' => 'Completed / Synced',
                'failed' => 'Failed',
                default => 'Pending',
            },
            'total' => $total,
            'processed' => $processed,
            'percent' => $percent,
            'synced_documents' => max(0, (int) ($state['synced_documents'] ?? 0)),
            'products_total' => max(0, (int) ($state['products_total'] ?? 0)),
            'products_completed' => max(0, (int) ($state['products_completed'] ?? 0)),
            'current_product' => $state['current_product'] ?? null,
            'message' => (string) ($state['message'] ?? ''),
            'error' => $state['error'] ?? null,
            'started_at' => $state['started_at'] ?? null,
            'updated_at' => $state['updated_at'] ?? null,
            'completed_at' => $state['completed_at'] ?? null,
        ];
    }

    private function cleanSlug(?string $slug): ?string
    {
        $trimmed = trim((string) $slug);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function formatCommand(?string $slug): string
    {
        return $slug ? "php artisan ai-support:sync {$slug}" : 'php artisan ai-support:sync';
    }

    private function emit(?callable $onLog, string $level, string $message): void
    {
        if ($onLog) {
            $onLog($level, $message);
        }
    }
}
