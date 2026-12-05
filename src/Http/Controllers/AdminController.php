<?php

namespace MaheshKerai\SupportAssistant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use MaheshKerai\SupportAssistant\Models\Document;
use MaheshKerai\SupportAssistant\Models\Product;
use MaheshKerai\SupportAssistant\Services\DocumentationSyncService;
use MaheshKerai\SupportAssistant\Services\GeminiProvider;
use MaheshKerai\SupportAssistant\Services\SecuritySettings;
use MaheshKerai\SupportAssistant\Services\Settings;
use MaheshKerai\SupportAssistant\Services\WidgetTemplates;
use Throwable;

class AdminController extends Controller
{
    public function index(
        Request $request,
        Settings $settings,
        SecuritySettings $security,
        GeminiProvider $gemini,
        DocumentationSyncService $sync
    ) {
        $activeTab = $request->query('tab') === 'products' ? 'products' : 'settings';

        return $this->renderAdmin($settings, $security, $gemini, $sync, $activeTab);
    }

    public function settingsPage(
        Settings $settings,
        SecuritySettings $security,
        GeminiProvider $gemini,
        DocumentationSyncService $sync
    ) {
        return $this->renderAdmin($settings, $security, $gemini, $sync, 'settings');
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
        Product::updateOrCreate(['slug' => $data['slug']], $data + ['is_active' => true]);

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

    public function settings(Request $request, Settings $settings, SecuritySettings $security)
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
            'widget_template' => ['nullable', 'string', Rule::in(WidgetTemplates::keys())],
            'fallback_message' => ['required', 'string', 'max:1000'],
            'rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:300'],
            'rate_limit_per_hour' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'ip_rate_limit_per_minute' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'ip_rate_limit_per_hour' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'max_messages_per_conversation' => ['nullable', 'integer', 'min:0', 'max:500'],
            'duplicate_window_seconds' => ['nullable', 'integer', 'min:0', 'max:300'],
            'max_output_tokens' => ['required', 'integer', 'min:100', 'max:8192'],
            'recaptcha_enabled' => ['nullable', 'boolean'],
            'recaptcha_version' => ['nullable', Rule::in(['v3', 'v2'])],
            'recaptcha_site_key' => ['nullable', 'string', 'max:255'],
            'recaptcha_secret_key' => ['nullable', 'string', 'max:500'],
            'clear_recaptcha_secret_key' => ['nullable', 'boolean'],
            'recaptcha_min_score' => ['nullable', 'numeric', 'min:0.1', 'max:0.9'],
            'recaptcha_skip_authenticated' => ['nullable', 'boolean'],
            'allowed_origins' => ['nullable', 'string', 'max:2000'],
            'api_access_token' => ['nullable', 'string', 'max:500'],
            'clear_api_access_token' => ['nullable', 'boolean'],
        ]);

        $recaptchaEnabled = $request->boolean('recaptcha_enabled');
        $recaptchaSiteKey = $request->has('recaptcha_site_key')
            ? trim((string) ($data['recaptcha_site_key'] ?? ''))
            : $security->recaptchaSiteKey();
        $recaptchaSecretInput = trim((string) ($data['recaptcha_secret_key'] ?? ''));
        $clearRecaptchaSecret = $request->boolean('clear_recaptcha_secret_key');

        $validationErrors = [];
        if ($recaptchaEnabled) {
            if ($recaptchaSiteKey === '') {
                $validationErrors['recaptcha_site_key'] = 'A Google reCAPTCHA Site Key is required when reCAPTCHA is enabled.';
            }

            $hasEffectiveSecret = $recaptchaSecretInput !== ''
                || (!$clearRecaptchaSecret && $security->hasRecaptchaSecretKey());
            if (!$hasEffectiveSecret) {
                $validationErrors['recaptcha_secret_key'] = 'A Google reCAPTCHA Secret Key is required when reCAPTCHA is enabled.';
            }
        }

        $normalizedOrigins = null;
        if ($request->has('allowed_origins')) {
            try {
                $normalizedOrigins = $this->normalizeAllowedOrigins((string) ($data['allowed_origins'] ?? ''));
            } catch (ValidationException $e) {
                $validationErrors = array_merge($validationErrors, $e->errors());
            }
        }

        if ($validationErrors !== []) {
            throw ValidationException::withMessages($validationErrors);
        }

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

        $settings->put('widget_template', WidgetTemplates::resolve($data['widget_template'] ?? $settings->get('widget_template')));
        $settings->put('rate_limit_per_minute', (int) $data['rate_limit_per_minute']);
        $settings->put('max_output_tokens', (int) $data['max_output_tokens']);

        foreach (
            [
                'rate_limit_per_hour',
                'ip_rate_limit_per_minute',
                'ip_rate_limit_per_hour',
                'max_messages_per_conversation',
                'duplicate_window_seconds',
            ] as $intKey
        ) {
            if (array_key_exists($intKey, $data) && $data[$intKey] !== null) {
                $settings->put($intKey, (int) $data[$intKey]);
            }
        }

        $settings->put('recaptcha_enabled', $recaptchaEnabled);
        if (array_key_exists('recaptcha_version', $data) && $data['recaptcha_version'] !== null) {
            $settings->put('recaptcha_version', $data['recaptcha_version']);
        }
        if ($request->has('recaptcha_site_key')) {
            $settings->put('recaptcha_site_key', $recaptchaSiteKey);
        }
        if (array_key_exists('recaptcha_min_score', $data) && $data['recaptcha_min_score'] !== null) {
            $settings->put('recaptcha_min_score', round(max(0.1, min(0.9, (float) $data['recaptcha_min_score'])), 2));
        }
        if ($request->has('recaptcha_skip_authenticated')) {
            $settings->put('recaptcha_skip_authenticated', $request->boolean('recaptcha_skip_authenticated'));
        }

        if ($recaptchaSecretInput !== '') {
            $settings->put('recaptcha_secret_key', Crypt::encryptString($recaptchaSecretInput));
        } elseif ($clearRecaptchaSecret) {
            $settings->forget('recaptcha_secret_key');
        }

        if ($normalizedOrigins !== null) {
            $settings->put('allowed_origins', $normalizedOrigins);
        }

        $apiKey = trim((string) ($data['api_key'] ?? ''));
        if ($apiKey !== '') {
            $settings->put('api_key', Crypt::encryptString($apiKey));
        }

        $apiAccessTokenInput = trim((string) ($data['api_access_token'] ?? ''));
        $clearApiAccessToken = $request->boolean('clear_api_access_token');
        if ($apiAccessTokenInput !== '') {
            $settings->put('api_access_token', Crypt::encryptString($apiAccessTokenInput));
        } elseif ($clearApiAccessToken) {
            $settings->forget('api_access_token');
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
                'execution_mode' => ($state['runner'] ?? null) === 'cli' ? 'cli' : 'artisan',
                'state' => $state,
                'products' => $this->serializeProducts(),
            ]);
        }

        if (empty($queued['started'])) {
            return response()->json([
                'ok' => false,
                'message' => $queued['error'] ?? 'Unable to queue documentation sync.',
                'state' => $state,
                'products' => $this->serializeProducts(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'already_running' => false,
            'execution_mode' => 'artisan',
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

        if ($request->hasSession()) {
            $request->session()->save();
        }

        $finalState = $sync->runArtisanSync($data['product'] ?? null, $data['run_id'], true);

        return response()->json([
            'ok' => true,
            'state' => $finalState,
            'products' => $this->serializeProducts(),
        ]);
    }

    public function syncStatus(DocumentationSyncService $sync)
    {
        $state = $sync->getState();

        return response()->json([
            'ok' => true,
            'state' => $state,
            'products' => $this->serializeProducts(),
        ]);
    }

    public function deleteProduct(Request $request, Product $product, DocumentationSyncService $sync)
    {
        if ($sync->isSyncRunning()) {
            $message = 'Cannot delete a product while documentation sync is in progress.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 409);
            }

            return redirect()
                ->route('ai-support.admin.index', ['tab' => 'products'])
                ->withErrors($message);
        }

        $slug = $product->slug;
        $name = $product->name;
        $product->documents()->delete();
        $product->delete();

        $state = $sync->onProductDeleted($slug);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Deleted {$name}.",
                'state' => $state,
                'products' => $this->serializeProducts(),
            ]);
        }

        return redirect()
            ->route('ai-support.admin.index', ['tab' => 'products'])
            ->with('status', "Deleted {$name}.");
    }

    public function deleteDocument(Document $document)
    {
        $document->delete();

        return redirect()
            ->route('ai-support.admin.index', ['tab' => 'products'])
            ->with('status', 'Document deleted.');
    }

    private function renderAdmin(
        Settings $settings,
        SecuritySettings $security,
        GeminiProvider $gemini,
        DocumentationSyncService $sync,
        string $activeTab
    ) {
        $products = Product::withCount('documents')->latest()->get();
        $syncState = $sync->getState();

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
            'syncState' => $syncState,
            'syncIsRunning' => $sync->isSyncRunning($syncState),
            'widgetTemplates' => WidgetTemplates::all(),
            'currentTemplate' => WidgetTemplates::resolve($settings->get('widget_template')),
            'recaptchaEnabled' => $security->recaptchaEnabled(),
            'recaptchaVersion' => $security->recaptchaVersion(),
            'recaptchaSiteKey' => $security->recaptchaSiteKey(),
            'recaptchaMinScore' => $security->recaptchaMinScore(),
            'recaptchaSkipAuthenticated' => $security->recaptchaSkipAuthenticated(),
            'hasRecaptchaSecretKey' => $security->hasRecaptchaSecretKey(),
            'allowedOrigins' => $security->allowedOriginsRaw(),
            'rateLimitPerMinute' => $security->rateLimitPerMinute(),
            'rateLimitPerHour' => $security->rateLimitPerHour(),
            'ipRateLimitPerMinute' => $security->ipRateLimitPerMinute(),
            'ipRateLimitPerHour' => $security->ipRateLimitPerHour(),
            'maxMessagesPerConversation' => $security->maxMessagesPerConversation(),
            'duplicateWindowSeconds' => $security->duplicateWindowSeconds(),
            'hasApiAccessToken' => $security->hasApiAccessToken(),
        ]);
    }

    private function normalizeAllowedOrigins(string $raw): string
    {
        $entries = preg_split('/[\r\n,]+/', $raw) ?: [];
        $normalized = [];

        foreach ($entries as $entry) {
            $rule = trim($entry);
            if ($rule === '') {
                continue;
            }

            if (preg_match('/\s/', $rule) === 1 || $rule === '*' || $rule === '*.*') {
                throw ValidationException::withMessages([
                    'allowed_origins' => "Invalid origin entry \"{$rule}\". Use full origins like https://docs.example.com or *.example.com.",
                ]);
            }

            if (preg_match('#^(?:https?://)?(?:\*\.)?[a-z0-9.-]+(?::\d{1,5})?(?:/.*)?$#i', $rule) !== 1) {
                throw ValidationException::withMessages([
                    'allowed_origins' => "Invalid origin entry \"{$rule}\". Use http(s)://domain, domain, or *.domain.",
                ]);
            }

            $normalized[] = rtrim($rule, '/');
        }

        return implode("\n", array_values(array_unique($normalized)));
    }

    private function serializeProducts(): array
    {
        return Product::withCount('documents')
            ->latest()
            ->get()
            ->map(function (Product $product): array {
                $canSync = !empty($product->docs_sitemap_url) && !empty($product->docs_base_url);

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'docs_version' => $product->docs_version,
                    'can_sync' => $canSync,
                    'documents_count' => (int) $product->documents_count,
                    'last_synced_at' => $product->last_synced_at ? (string) $product->last_synced_at : 'Never',
                    'last_sync_error' => $product->last_sync_error,
                ];
            })
            ->values()
            ->all();
    }
}
