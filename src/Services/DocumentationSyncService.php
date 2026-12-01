<?php

namespace MaheshKerai\SupportAssistant\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use MaheshKerai\SupportAssistant\Models\Document;
use MaheshKerai\SupportAssistant\Models\Product;
use RuntimeException;
use SimpleXMLElement;
use Throwable;

class DocumentationSyncService
{
    private const SETTINGS_KEY = 'sync_state';
    private const PLAN_KEY = 'sync_plan';
    private const BATCH_SIZE = 10;
    private const PENDING_STALE_SECONDS = 30;
    private const PROGRESS_STALE_SECONDS = 120;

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

    public function isSyncRunning(?array $state = null): bool
    {
        $resolved = $state ?? $this->getState();

        return in_array($resolved['status'] ?? '', ['pending', 'in_progress'], true)
            && !empty($resolved['run_id']);
    }

    public function onProductDeleted(string $deletedSlug): array
    {
        $current = $this->getState();
        if (Product::query()->count() === 0 || ($current['product_slug'] ?? null) === $deletedSlug) {
            $this->settings->forget(self::SETTINGS_KEY);
            $this->settings->forget(self::PLAN_KEY);
        }

        return $this->getState();
    }

    public function queueSync(?string $productSlug = null): array
    {
        $slug = $this->cleanSlug($productSlug);

        $callback = function () use ($slug): array {
            $current = $this->getState();
            if ($this->isSyncRunning($current)) {
                return ['started' => false, 'already_running' => true, 'state' => $current];
            }

            $query = Product::query();
            if ($slug !== null) {
                $query->where('slug', $slug);
            }
            $candidates = $query->get();
            $syncableCount = $candidates->filter(
                fn(Product $product): bool => !empty($product->docs_sitemap_url) && !empty($product->docs_base_url)
            )->count();

            if ($syncableCount === 0) {
                $message = $slug !== null
                    ? "No product matching '{$slug}' with sitemap and base URLs found."
                    : 'No products with sitemap and base URLs found to sync.';

                return [
                    'started' => false,
                    'already_running' => false,
                    'error' => $message,
                    'state' => $current,
                ];
            }

            $this->settings->forget(self::PLAN_KEY);

            $runId = (string) Str::uuid();
            $targetProduct = $slug !== null ? $candidates->first() : null;
            $state = $this->normalizeState([
                'run_id' => $runId,
                'runner' => null,
                'command' => $this->formatCommand($slug),
                'product_slug' => $slug,
                'status' => 'pending',
                'total' => 0,
                'processed' => 0,
                'synced_documents' => 0,
                'products_total' => $syncableCount,
                'products_completed' => 0,
                'current_product' => $targetProduct?->name,
                'current_product_slug' => $targetProduct?->slug,
                'completed_slugs' => [],
                'failed_slugs' => [],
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
     * Execute the `ai-support:sync` Artisan command via Laravel's Artisan::call().
     */
    public function runArtisanSync(?string $productSlug = null, ?string $runId = null, bool $step = false): array
    {
        $parameters = [];
        $slug = $this->cleanSlug($productSlug);
        if ($slug !== null) {
            $parameters['product'] = $slug;
        }
        if ($runId !== null && $runId !== '') {
            $parameters['--run-id'] = $runId;
        }
        if ($step) {
            $parameters['--step'] = true;
        }

        Artisan::call('ai-support:sync', $parameters);

        return $this->getState();
    }

    /**
     * Execute one step of a web-driven sync (discover sitemaps first, then index batches concurrently).
     */
    public function executeSyncStep(string $runId, ?string $productSlug = null, int $batchSize = self::BATCH_SIZE): array
    {
        @set_time_limit(0);
        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }

        $slug = $this->cleanSlug($productSlug);
        $callback = function () use ($runId, $slug, $batchSize): array {
            $current = $this->getState();
            if (($current['run_id'] ?? null) !== $runId) {
                return $current;
            }
            if (in_array($current['status'], ['completed', 'failed'], true)) {
                return $current;
            }
            if (($current['runner'] ?? null) === 'cli' && ($current['status'] ?? '') === 'in_progress') {
                return $current;
            }

            $resolvedSlug = $slug ?? $this->cleanSlug($current['product_slug'] ?? null);

            try {
                $plan = $this->settings->get(self::PLAN_KEY);

                if (!is_array($plan) || ($plan['run_id'] ?? null) !== $runId) {
                    $claimed = $this->claimRun($runId, 'web');
                    if (
                        ($claimed['run_id'] ?? null) !== $runId
                        || ($claimed['runner'] ?? null) === 'cli'
                        || in_array($claimed['status'] ?? '', ['completed', 'failed'], true)
                    ) {
                        return $claimed;
                    }

                    $prepared = $this->prepareSyncPlan($resolvedSlug);
                    $plan = [
                        'run_id' => $runId,
                        'product_slug' => $resolvedSlug,
                        'started_at' => $current['started_at'] ?? now()->toIso8601String(),
                        'products_total' => $prepared['products_total'],
                        'products_completed' => 0,
                        'total' => $prepared['total'],
                        'processed' => 0,
                        'synced_documents' => 0,
                        'errors' => $prepared['errors'],
                        'failed_slugs' => $prepared['failed_slugs'],
                        'completed_slugs' => [],
                        'items' => $prepared['items'],
                    ];

                    if ($plan['items'] === [] || $plan['total'] === 0) {
                        foreach ($plan['items'] as &$item) {
                            if (empty($item['finalized'])) {
                                $product = Product::find($item['product_id']);
                                if ($product) {
                                    $this->finalizeProductSync($product, []);
                                    $plan['products_completed']++;
                                    $plan['completed_slugs'][] = $product->slug;
                                }
                                $item['finalized'] = true;
                            }
                        }
                        unset($item);

                        return $this->finalizePlan($plan);
                    }

                    $this->settings->put(self::PLAN_KEY, $plan);

                    return $this->persistPlanProgress(
                        $plan,
                        $plan['items'][0],
                        "Found {$plan['total']} documentation page(s). Syncing {$plan['items'][0]['name']}..."
                    );
                }

                $targetIdx = null;
                foreach ($plan['items'] as $idx => $item) {
                    if (empty($item['finalized'])) {
                        $targetIdx = $idx;
                        break;
                    }
                }

                if ($targetIdx === null) {
                    return $this->finalizePlan($plan);
                }

                $item = $plan['items'][$targetIdx];
                /** @var Product|null $product */
                $product = Product::find($item['product_id']);

                if (!$product) {
                    $item['finalized'] = true;
                    $plan['items'][$targetIdx] = $item;
                } else {
                    $remaining = is_array($item['remaining_urls'] ?? null) ? $item['remaining_urls'] : [];
                    $batchUrls = array_slice($remaining, 0, max(1, $batchSize));
                    $item['remaining_urls'] = array_slice($remaining, count($batchUrls));

                    try {
                        if ($batchUrls !== []) {
                            $batchResult = $this->processBatchForProduct($product, $batchUrls);
                            $item['seen_urls'] = array_merge($item['seen_urls'] ?? [], $batchResult['seen']);
                            $item['indexed'] = (int) ($item['indexed'] ?? 0) + $batchResult['indexed'];
                            $plan['processed'] += count($batchUrls);
                            $plan['synced_documents'] += $batchResult['indexed'];
                        }

                        if ($item['remaining_urls'] === []) {
                            if ($item['expected_count'] > 0 && $item['seen_urls'] === []) {
                                throw new RuntimeException('No readable documentation pages were reachable in this sitemap.');
                            }
                            $this->finalizeProductSync($product, $item['seen_urls']);
                            $item['finalized'] = true;
                            $plan['products_completed']++;
                            $plan['completed_slugs'][] = $product->slug;
                        }
                    } catch (Throwable $e) {
                        $errMsg = mb_substr($e->getMessage(), 0, 60000);
                        $product->forceFill(['last_sync_error' => $errMsg])->save();
                        $plan['errors'][] = "{$product->slug}: {$e->getMessage()}";
                        $plan['failed_slugs'][] = $product->slug;
                        $item['finalized'] = true;
                    }

                    $plan['items'][$targetIdx] = $item;
                }

                $nextItem = null;
                foreach ($plan['items'] as $candidateItem) {
                    if (empty($candidateItem['finalized'])) {
                        $nextItem = $candidateItem;
                        break;
                    }
                }

                if ($nextItem === null) {
                    return $this->finalizePlan($plan);
                }

                $this->settings->put(self::PLAN_KEY, $plan);

                return $this->persistPlanProgress(
                    $plan,
                    $nextItem,
                    "Syncing {$nextItem['name']} ({$plan['processed']}/{$plan['total']} pages)..."
                );
            } catch (Throwable $e) {
                $this->settings->forget(self::PLAN_KEY);

                return $this->persistState([
                    ...$current,
                    'runner' => 'web',
                    'status' => 'failed',
                    'current_product' => null,
                    'current_product_slug' => null,
                    'error' => $e->getMessage(),
                    'message' => mb_substr($e->getMessage(), 0, 500),
                    'completed_at' => now()->toIso8601String(),
                ]);
            }
        };

        try {
            return Cache::lock('ai-support-sync-step-' . $runId, 60)->block(30, $callback);
        } catch (Throwable) {
            return $callback();
        }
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

        if ($runId !== null) {
            $claimed = $this->claimRun($resolvedRunId, 'cli');
            if (
                ($claimed['run_id'] ?? null) === $resolvedRunId
                && (($claimed['runner'] ?? null) === 'web' || in_array($claimed['status'] ?? '', ['completed', 'failed'], true))
            ) {
                return $claimed;
            }
        }

        $startedAt = now()->toIso8601String();
        $this->settings->forget(self::PLAN_KEY);

        $allMatching = Product::query();
        if ($slug !== null) {
            $allMatching->where('slug', $slug);
        }
        $candidates = $allMatching->get();

        $state = $this->normalizeState([
            'run_id' => $resolvedRunId,
            'runner' => 'cli',
            'command' => $this->formatCommand($slug),
            'product_slug' => $slug,
            'status' => 'in_progress',
            'total' => 0,
            'processed' => 0,
            'synced_documents' => 0,
            'products_total' => $candidates->count(),
            'products_completed' => 0,
            'current_product' => null,
            'current_product_slug' => null,
            'completed_slugs' => [],
            'failed_slugs' => [],
            'message' => 'Fetching documentation sitemaps...',
            'error' => null,
            'started_at' => $startedAt,
            'updated_at' => $startedAt,
            'completed_at' => null,
        ]);
        $this->persistState($state);

        $prepared = $this->prepareSyncPlan($slug, $onLog, function (Product $product) use (&$state): void {
            $state['current_product'] = $product->name;
            $state['current_product_slug'] = $product->slug;
            $state['message'] = "Fetching sitemap for {$product->name}...";
            $this->persistState($state);
        });

        if ($prepared['items'] === [] && $prepared['errors'] === []) {
            $message = $slug !== null
                ? "No product matching '{$slug}' with sitemap/base URLs found."
                : 'No products with sitemap and base URLs found to sync.';
            $state['status'] = 'failed';
            $state['error'] = $message;
            $state['message'] = $message;
            $state['completed_at'] = now()->toIso8601String();

            return $this->persistState($state);
        }

        $plan = [
            'run_id' => $resolvedRunId,
            'runner' => 'cli',
            'product_slug' => $slug,
            'started_at' => $startedAt,
            'products_total' => $prepared['products_total'],
            'products_completed' => 0,
            'total' => $prepared['total'],
            'processed' => 0,
            'synced_documents' => 0,
            'errors' => $prepared['errors'],
            'failed_slugs' => $prepared['failed_slugs'],
            'completed_slugs' => [],
            'items' => $prepared['items'],
        ];

        $state['total'] = $plan['total'];
        $state['failed_slugs'] = $plan['failed_slugs'];
        $state['message'] = $plan['total'] > 0
            ? "Found {$plan['total']} documentation page(s). Syncing..."
            : 'Completing sitemap sync...';
        $this->persistState($state);

        foreach ($plan['items'] as $item) {
            /** @var Product|null $product */
            $product = Product::find($item['product_id']);
            if (!$product) {
                continue;
            }

            $urls = $item['remaining_urls'];
            $seen = [];

            try {
                foreach (array_chunk($urls, self::BATCH_SIZE) as $batchUrls) {
                    $batchResult = $this->processBatchForProduct($product, $batchUrls);
                    array_push($seen, ...$batchResult['seen']);
                    $plan['processed'] += count($batchUrls);
                    $plan['synced_documents'] += $batchResult['indexed'];

                    $this->persistPlanProgress(
                        $plan,
                        $item,
                        "Syncing {$product->name} ({$plan['processed']}/{$plan['total']} pages)...",
                        'cli'
                    );
                }

                if ($item['expected_count'] > 0 && $seen === []) {
                    throw new RuntimeException('No readable documentation pages were reachable in this sitemap.');
                }

                $this->finalizeProductSync($product, $seen);
                $plan['products_completed']++;
                $plan['completed_slugs'][] = $product->slug;
                $this->emit($onLog, 'info', "Synced {$product->name}");
            } catch (Throwable $e) {
                $errMsg = mb_substr($e->getMessage(), 0, 60000);
                $product->forceFill(['last_sync_error' => $errMsg])->save();
                $plan['errors'][] = "{$product->slug}: {$e->getMessage()}";
                $plan['failed_slugs'][] = $product->slug;
                $this->emit($onLog, 'error', "{$product->slug}: {$e->getMessage()}");
            }
        }

        return $this->finalizePlan($plan, 'cli');
    }

    /**
     * Collect active products and sitemap URLs into a unified execution plan.
     *
     * @return array{
     *     products_total: int,
     *     total: int,
     *     errors: array<int, string>,
     *     failed_slugs: array<int, string>,
     *     items: array<int, array<string, mixed>>
     * }
     */
    private function prepareSyncPlan(?string $slug, ?callable $onLog = null, ?callable $onFetching = null): array
    {
        $query = Product::query();
        if ($slug !== null) {
            $query->where('slug', $slug);
        }
        $candidates = $query->get();

        $syncable = [];
        $errors = [];
        $failedSlugs = [];
        $items = [];
        $totalUrls = 0;

        foreach ($candidates as $product) {
            if (!$product->docs_sitemap_url || !$product->docs_base_url) {
                $this->emit($onLog, 'warn', "Skipping {$product->slug}: sitemap/base URL missing.");
                continue;
            }
            $syncable[] = $product;
        }

        foreach ($syncable as $product) {
            if ($onFetching) {
                $onFetching($product);
            }

            try {
                $urls = $this->collectSitemapUrls($product);
                $count = count($urls);
                $items[] = [
                    'product_id' => $product->id,
                    'slug' => $product->slug,
                    'name' => $product->name,
                    'expected_count' => $count,
                    'remaining_urls' => $urls,
                    'seen_urls' => [],
                    'indexed' => 0,
                    'finalized' => false,
                ];
                $totalUrls += $count;
            } catch (Throwable $e) {
                $errMsg = mb_substr($e->getMessage(), 0, 60000);
                $product->forceFill(['last_sync_error' => $errMsg])->save();
                $errors[] = "{$product->slug}: {$e->getMessage()}";
                $failedSlugs[] = $product->slug;
                $this->emit($onLog, 'error', "{$product->slug}: {$e->getMessage()}");
            }
        }

        return [
            'products_total' => count($syncable),
            'total' => $totalUrls,
            'errors' => $errors,
            'failed_slugs' => array_values(array_unique($failedSlugs)),
            'items' => $items,
        ];
    }

    /**
     * Fetch a batch of documentation URLs concurrently and upsert parsed content.
     *
     * @param array<int, string> $urls
     * @return array{seen: array<int, string>, indexed: int}
     */
    private function processBatchForProduct(Product $product, array $urls): array
    {
        $timeout = (int) config('ai-support.documentation.timeout', 25);
        $userAgent = (string) config('ai-support.documentation.user_agent', 'MaheshKerai-SupportAssistant/1.0');

        $responses = Http::pool(function (Pool $pool) use ($urls, $timeout, $userAgent): void {
            foreach ($urls as $index => $url) {
                $pool->as((string) $index)
                    ->timeout($timeout)
                    ->withUserAgent($userAgent)
                    ->get($url);
            }
        });

        $seen = [];
        $indexed = 0;

        foreach ($urls as $index => $url) {
            $response = $responses[(string) $index] ?? null;

            if ($response instanceof Throwable) {
                throw $response;
            }
            if (!$response) {
                throw new RuntimeException("No HTTP response received for {$url}.");
            }
            if (in_array($response->status(), [404, 410], true)) {
                continue;
            }
            if ($response->failed()) {
                $response->throw();
            }

            $seen[] = $url;
            if ($this->indexHtml($product, $url, $response->body())) {
                $indexed++;
            }
        }

        return ['seen' => $seen, 'indexed' => $indexed];
    }

    /**
     * @param array<int, string> $seenUrls
     */
    private function finalizeProductSync(Product $product, array $seenUrls): void
    {
        $seenHashes = array_map(static fn(string $u): string => hash('sha256', $u), $seenUrls);
        $deleteQuery = Document::where('product_id', $product->id);
        if ($seenHashes !== []) {
            $deleteQuery->whereNotIn('url_hash', $seenHashes);
        }
        $deleteQuery->delete();

        $product->forceFill(['last_synced_at' => now(), 'last_sync_error' => null])->save();
    }

    private function claimRun(string $runId, string $runner): array
    {
        $callback = function () use ($runId, $runner): array {
            $current = $this->getState();
            if (($current['run_id'] ?? null) !== $runId) {
                return $current;
            }
            if (in_array($current['status'], ['completed', 'failed'], true)) {
                return $current;
            }
            if (!empty($current['runner']) && $current['runner'] !== $runner) {
                return $current;
            }

            return $this->persistState([
                ...$current,
                'runner' => $runner,
                'status' => 'in_progress',
                'message' => 'Fetching documentation sitemaps...',
                'error' => null,
            ]);
        };

        try {
            return Cache::lock('ai-support-sync-claim-' . $runId, 10)->block(5, $callback);
        } catch (Throwable) {
            return $callback();
        }
    }

    private function persistPlanProgress(array $plan, array $currentItem, string $message, string $runner = 'web'): array
    {
        return $this->persistState([
            'run_id' => $plan['run_id'],
            'runner' => $runner,
            'command' => $this->formatCommand($plan['product_slug'] ?? null),
            'product_slug' => $plan['product_slug'] ?? null,
            'status' => 'in_progress',
            'total' => $plan['total'],
            'processed' => $plan['processed'],
            'synced_documents' => $plan['synced_documents'],
            'products_total' => $plan['products_total'],
            'products_completed' => $plan['products_completed'],
            'current_product' => $currentItem['name'] ?? null,
            'current_product_slug' => $currentItem['slug'] ?? null,
            'completed_slugs' => $plan['completed_slugs'] ?? [],
            'failed_slugs' => $plan['failed_slugs'] ?? [],
            'message' => $message,
            'error' => null,
            'started_at' => $plan['started_at'] ?? now()->toIso8601String(),
            'completed_at' => null,
        ]);
    }

    private function finalizePlan(array $plan, string $runner = 'web'): array
    {
        $this->settings->forget(self::PLAN_KEY);

        $errors = $plan['errors'] ?? [];
        $slug = $plan['product_slug'] ?? null;
        $syncedDocuments = (int) ($plan['synced_documents'] ?? 0);
        $productsCompleted = (int) ($plan['products_completed'] ?? 0);

        $state = [
            'run_id' => $plan['run_id'],
            'runner' => $runner,
            'command' => $this->formatCommand($slug),
            'product_slug' => $slug,
            'total' => (int) ($plan['total'] ?? 0),
            'processed' => (int) ($plan['processed'] ?? 0),
            'synced_documents' => $syncedDocuments,
            'products_total' => (int) ($plan['products_total'] ?? 0),
            'products_completed' => $productsCompleted,
            'current_product' => null,
            'current_product_slug' => null,
            'completed_slugs' => $plan['completed_slugs'] ?? [],
            'failed_slugs' => $plan['failed_slugs'] ?? [],
            'started_at' => $plan['started_at'] ?? now()->toIso8601String(),
            'completed_at' => now()->toIso8601String(),
        ];

        if ($errors !== []) {
            $combined = implode(' | ', $errors);
            $state['status'] = 'failed';
            $state['error'] = $combined;
            $state['message'] = mb_substr($combined, 0, 500);
        } elseif (($plan['items'] ?? []) === []) {
            $message = $slug !== null
                ? "No product matching '{$slug}' with sitemap/base URLs found."
                : 'No products with sitemap and base URLs found to sync.';
            $state['status'] = 'failed';
            $state['error'] = $message;
            $state['message'] = $message;
        } else {
            $state['status'] = 'completed';
            $state['processed'] = $state['total'];
            $state['error'] = null;
            if ($slug !== null && $productsCompleted === 1 && !empty($plan['items'][0]['name'])) {
                $state['message'] = "Synced {$syncedDocuments} page(s) for {$plan['items'][0]['name']}.";
            } else {
                $state['message'] = "Synced {$syncedDocuments} page(s) across {$productsCompleted} product(s).";
            }
        }

        return $this->persistState($state);
    }

    /**
     * @return array<int, string>
     */
    private function collectSitemapUrls(Product $product): array
    {
        $xml = $this->fetchSitemapXml((string) $product->docs_sitemap_url);
        $base = rtrim((string) $product->docs_base_url, '/');
        $baseParts = parse_url($base);

        if (isset($xml->sitemap) && count($xml->sitemap) > 0) {
            $urls = [];
            $childCount = 0;
            foreach ($xml->sitemap as $child) {
                if (++$childCount > 20) {
                    break;
                }
                $childUrl = trim((string) $child->loc);
                if ($childUrl === '') {
                    continue;
                }
                $childXml = $this->fetchSitemapXml($childUrl);
                array_push($urls, ...$this->extractUrlsFromUrlset($childXml, $base, $baseParts));
            }

            return array_values(array_unique($urls));
        }

        return $this->extractUrlsFromUrlset($xml, $base, $baseParts);
    }

    private function fetchSitemapXml(string $sitemapUrl): SimpleXMLElement
    {
        $sitemap = Http::timeout((int) config('ai-support.documentation.timeout', 25))
            ->withUserAgent((string) config('ai-support.documentation.user_agent', 'MaheshKerai-SupportAssistant/1.0'))
            ->get($sitemapUrl)
            ->throw()
            ->body();

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($sitemap);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$xml) {
            throw new RuntimeException('Invalid sitemap XML.');
        }

        return $xml;
    }

    /**
     * @param array<string, mixed>|false $baseParts
     * @return array<int, string>
     */
    private function extractUrlsFromUrlset(SimpleXMLElement $xml, string $base, array|false $baseParts): array
    {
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

    private function indexHtml(Product $product, string $url, string $html): bool
    {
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
                'url' => mb_substr($url, 0, 2048),
                'title' => mb_substr($title ?: $product->name, 0, 255),
                'content' => $content,
                'content_hash' => hash('sha256', $content),
            ]
        );

        return true;
    }

    private function deriveInitialState(): array
    {
        $active = Product::withCount('documents')->get();

        if ($active->isEmpty()) {
            return $this->normalizeState([
                'run_id' => null,
                'command' => $this->formatCommand(null),
                'product_slug' => null,
                'status' => 'idle',
                'total' => 0,
                'processed' => 0,
                'synced_documents' => 0,
                'products_total' => 0,
                'products_completed' => 0,
                'current_product' => null,
                'message' => 'Add a product above to start syncing documentation.',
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
                'message' => "Synced {$docsCount} page(s) across {$active->count()} product(s).",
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
            'status' => 'idle',
            'total' => 0,
            'processed' => 0,
            'synced_documents' => (int) $active->sum('documents_count'),
            'products_total' => $active->count(),
            'products_completed' => $active->whereNotNull('last_synced_at')->count(),
            'current_product' => null,
            'message' => 'Ready to sync. Click Sync all or sync an individual product below.',
            'error' => null,
            'started_at' => null,
            'updated_at' => null,
            'completed_at' => null,
        ]);
    }

    private function expireIfStale(array $state): array
    {
        $status = (string) ($state['status'] ?? 'idle');
        if (!in_array($status, ['pending', 'in_progress'], true) || empty($state['run_id'])) {
            return $state;
        }

        $updatedAt = $state['updated_at'] ?? $state['started_at'] ?? null;
        if (!$updatedAt) {
            return $state;
        }

        $elapsed = now()->getTimestamp() - strtotime((string) $updatedAt);
        $limit = $status === 'pending' ? self::PENDING_STALE_SECONDS : self::PROGRESS_STALE_SECONDS;

        if ($elapsed > $limit) {
            $this->settings->forget(self::PLAN_KEY);
            $state['status'] = 'failed';
            $state['current_product'] = null;
            $state['current_product_slug'] = null;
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
        $status = (string) ($state['status'] ?? 'idle');
        if (!in_array($status, ['idle', 'pending', 'in_progress', 'completed', 'failed'], true)) {
            $status = 'idle';
        }
        if ($status === 'pending' && empty($state['run_id'])) {
            $status = 'idle';
        }

        $total = max(0, (int) ($state['total'] ?? 0));
        $processed = max(0, (int) ($state['processed'] ?? 0));
        $percent = $status === 'completed'
            ? 100
            : ($total > 0 ? (int) min(99, floor(($processed / $total) * 100)) : 0);

        return [
            'run_id' => $state['run_id'] ?? null,
            'runner' => $state['runner'] ?? null,
            'command' => $state['command'] ?? $this->formatCommand($state['product_slug'] ?? null),
            'product_slug' => $state['product_slug'] ?? null,
            'status' => $status,
            'status_label' => match ($status) {
                'pending' => 'Pending',
                'in_progress' => 'In Progress',
                'completed' => 'Completed / Synced',
                'failed' => 'Failed',
                default => 'Not synced',
            },
            'total' => $total,
            'processed' => $processed,
            'percent' => $percent,
            'synced_documents' => max(0, (int) ($state['synced_documents'] ?? 0)),
            'products_total' => max(0, (int) ($state['products_total'] ?? 0)),
            'products_completed' => max(0, (int) ($state['products_completed'] ?? 0)),
            'current_product' => $state['current_product'] ?? null,
            'current_product_slug' => $state['current_product_slug'] ?? null,
            'completed_slugs' => array_values(array_unique(array_filter(array_map('strval', (array) ($state['completed_slugs'] ?? []))))),
            'failed_slugs' => array_values(array_unique(array_filter(array_map('strval', (array) ($state['failed_slugs'] ?? []))))),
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
