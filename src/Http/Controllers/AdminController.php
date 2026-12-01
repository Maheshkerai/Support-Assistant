<?php

namespace MaheshKerai\SupportAssistant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Crypt;
use MaheshKerai\SupportAssistant\Models\Document;
use MaheshKerai\SupportAssistant\Models\Product;
use MaheshKerai\SupportAssistant\Services\DocumentationSyncService;
use MaheshKerai\SupportAssistant\Services\GeminiProvider;
use MaheshKerai\SupportAssistant\Services\Settings;
use Throwable;

class AdminController extends Controller
{
    public function index(Request $request, Settings $settings, GeminiProvider $gemini, DocumentationSyncService $sync)
    {
        $activeTab = $request->query('tab') === 'products' ? 'products' : 'settings';

        return $this->renderAdmin($settings, $gemini, $sync, $activeTab);
    }

    public function settingsPage(Settings $settings, GeminiProvider $gemini, DocumentationSyncService $sync)
    {
        return $this->renderAdmin($settings, $gemini, $sync, 'settings');
    }

    public function saveProduct(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'alpha_dash', 'max:100'],
            'docs_base_url' => ['required', 'url', 'max:2048'],
            'docs_sitemap_url' => ['required', 'url', 'max:2048'],
            'docs_version' => ['nullable', 'string', 'max:50'],
        ]);
        Product::updateOrCreate(['slug' => $data['slug']], $data + ['is_active' => $request->boolean('is_active')]);

        return redirect()
            ->route('ai-support.admin.index', ['tab' => 'products'])
            ->with('status', 'Product saved.');
    }

    public function models(Request $request, GeminiProvider $gemini)
    {
        $data = $request->validate([
            'provider' => ['nullable', 'in:gemini'],
            'api_key' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $models = $gemini->listModels($data['api_key'] ?? null);

            return response()->json([
                'ok' => true,
                'models' => $models,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function settings(Request $request, Settings $settings)
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'widget_enabled' => ['nullable', 'boolean'],
            'api_enabled' => ['nullable', 'boolean'],
            'provider' => ['required', 'in:gemini'],
            'model' => ['required', 'string', 'max:100'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'widget_title' => ['required', 'string', 'max:100'],
            'widget_show_label' => ['nullable', 'boolean'],
            'welcome_message' => ['required', 'string', 'max:1000'],
            'widget_position' => ['required', 'in:bottom-right,bottom-left'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'fallback_message' => ['required', 'string', 'max:1000'],
            'rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:300'],
            'max_output_tokens' => ['required', 'integer', 'min:100', 'max:8192'],
        ]);

        $enabled = $request->boolean('enabled');
        $settings->put('enabled', $enabled);
        $settings->put('widget_enabled', $enabled && $request->boolean('widget_enabled'));
        $settings->put('api_enabled', $enabled && $request->boolean('api_enabled'));
        $settings->put('widget_show_label', $request->boolean('widget_show_label'));

        foreach (
            [
                'provider',
                'model',
                'widget_title',
                'welcome_message',
                'widget_position',
                'primary_color',
                'fallback_message',
            ] as $key
        ) {
            $settings->put($key, $data[$key]);
        }

        $settings->put('rate_limit_per_minute', (int) $data['rate_limit_per_minute']);
        $settings->put('max_output_tokens', (int) $data['max_output_tokens']);

        $apiKey = trim((string) ($data['api_key'] ?? ''));
        if ($apiKey !== '') {
            $settings->put('api_key', Crypt::encryptString($apiKey));
        }

        return back()->with('status', 'Settings saved.');
    }

    public function runSync(Request $request, DocumentationSyncService $sync)
    {
        $data = $request->validate([
            'product' => ['nullable', 'alpha_dash', 'max:100'],
        ]);

        $queued = $sync->queueSync($data['product'] ?? null);
        $state = $queued['state'];

        if (!empty($queued['already_running'])) {
            return response()->json([
                'ok' => true,
                'already_running' => true,
                'execution_mode' => 'async_cli',
                'state' => $state,
                'products' => $this->serializeProducts(),
            ]);
        }

        $mode = $sync->launchBackgroundSync($state['product_slug'] ?? null, (string) $state['run_id']);

        return response()->json([
            'ok' => true,
            'already_running' => false,
            'execution_mode' => $mode,
            'state' => $state,
            'products' => $this->serializeProducts(),
        ]);
    }

    public function executeSyncFallback(Request $request, DocumentationSyncService $sync)
    {
        $data = $request->validate([
            'run_id' => ['required', 'string', 'max:100'],
            'product' => ['nullable', 'alpha_dash', 'max:100'],
        ]);

        $current = $sync->getState();
        if (($current['run_id'] ?? null) !== $data['run_id'] || ($current['status'] ?? '') !== 'pending') {
            return response()->json([
                'ok' => true,
                'state' => $current,
                'products' => $this->serializeProducts(),
            ]);
        }

        if ($request->hasSession()) {
            $request->session()->save();
        }

        $finalState = $sync->executeSync($data['product'] ?? null, $data['run_id']);

        return response()->json([
            'ok' => true,
            'state' => $finalState,
            'products' => $this->serializeProducts(),
        ]);
    }

    public function syncStatus(DocumentationSyncService $sync)
    {
        return response()->json([
            'ok' => true,
            'state' => $sync->getState(),
            'products' => $this->serializeProducts(),
        ]);
    }

    public function deleteDocument(Document $document)
    {
        $document->delete();

        return redirect()
            ->route('ai-support.admin.index', ['tab' => 'products'])
            ->with('status', 'Document deleted.');
    }

    private function renderAdmin(Settings $settings, GeminiProvider $gemini, DocumentationSyncService $sync, string $activeTab)
    {
        $products = Product::withCount('documents')->latest()->get();
        $currentModel = (string) ($settings->get('model') ?: config('ai-support.model', 'gemini-3.5-flash-lite'));
        $seedModels = array_values(array_unique(array_filter([
            $currentModel,
            'gemini-3.5-flash-lite',
            'gemini-3.6-flash',
            'gemini-3.5-flash',
            'gemini-3.8-flash',
        ])));
        $apiEndpoint = url('/' . trim(config('ai-support.api_prefix', 'api/ai-support'), '/') . '/chat');
        $exampleProduct = (string) ($products->first()?->slug ?: config('ai-support.product_id', 'your-product'));

        return view('ai-support::admin.index', [
            'products' => $products,
            'settings' => $settings,
            'hasApiKey' => $gemini->hasApiKey(),
            'currentModel' => $currentModel,
            'seedModels' => $seedModels,
            'activeTab' => $activeTab,
            'apiEndpoint' => $apiEndpoint,
            'exampleProduct' => $exampleProduct,
            'syncState' => $sync->getState(),
        ]);
    }

    private function serializeProducts(): array
    {
        return Product::withCount('documents')
            ->latest()
            ->get()
            ->map(static fn(Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'is_active' => (bool) $product->is_active,
                'documents_count' => (int) $product->documents_count,
                'last_synced_at' => $product->last_synced_at ? (string) $product->last_synced_at : 'Never',
                'last_sync_error' => $product->last_sync_error,
            ])
            ->values()
            ->all();
    }
}
