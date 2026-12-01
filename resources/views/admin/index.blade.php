@php
    $isSettingsPost = old('_section') === 'settings';
    $isProductsPost = old('_section') === 'products';
    $resolvedTab = $isProductsPost ? 'products' : ($isSettingsPost ? 'settings' : ($activeTab ?? 'settings'));

    $valEnabled = $isSettingsPost ? (bool) old('enabled') : (bool) $settings->get('enabled', config('ai-support.enabled', true));
    $valWidgetEnabled = $valEnabled && ($isSettingsPost ? (bool) old('widget_enabled') : (bool) $settings->get('widget_enabled', config('ai-support.widget.enabled', true)));
    $valApiEnabled = $valEnabled && ($isSettingsPost ? (bool) old('api_enabled') : (bool) $settings->get('api_enabled', config('ai-support.api_enabled', true)));

    $resolvedApiEndpoint = $apiEndpoint ?? url('/'.trim(config('ai-support.api_prefix', 'api/ai-support'), '/').'/chat');
    $resolvedProductSlug = $exampleProduct ?? (string) config('ai-support.product_id', 'your-product');
    $curlExample = sprintf(
        "curl -X POST \"%s\" \\\n  -H \"Content-Type: application/json\" \\\n  -H \"Accept: application/json\" \\\n  -d '{\n    \"product\": \"%s\",\n    \"message\": \"How to setup queue on server?\",\n    \"conversation_id\": null\n  }'",
        $resolvedApiEndpoint,
        addslashes($resolvedProductSlug)
    );
    $resolvedSyncState = $syncState ?? [
        'run_id' => null,
        'runner' => null,
        'command' => 'php artisan ai-support:sync',
        'product_slug' => null,
        'status' => 'idle',
        'status_label' => 'Not synced',
        'total' => 0,
        'processed' => 0,
        'percent' => 0,
        'synced_documents' => 0,
        'products_total' => 0,
        'products_completed' => 0,
        'current_product' => null,
        'current_product_slug' => null,
        'completed_slugs' => [],
        'failed_slugs' => [],
        'message' => 'Ready to sync. Click Sync all or sync an individual product below.',
        'error' => null,
        'started_at' => null,
        'updated_at' => null,
        'completed_at' => null,
    ];
    $syncIsRunning = $syncIsRunning ?? (in_array($resolvedSyncState['status'], ['pending', 'in_progress'], true) && !empty($resolvedSyncState['run_id']));
    $formatSyncTimestamp = static function (?string $value): string {
        if (!$value) {
            return '';
        }
        try {
            return \Illuminate\Support\Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return $value;
        }
    };

    $valProvider = $isSettingsPost ? (string) old('provider', 'gemini') : (string) $settings->get('provider', config('ai-support.provider', 'gemini'));
    $valModel = $isSettingsPost ? (string) old('model', $currentModel) : (string) $currentModel;
    $valTitle = $isSettingsPost ? (string) old('widget_title') : (string) $settings->get('widget_title', config('ai-support.widget.title', 'AI Support Assistant'));
    $valWidgetShowLabel = $isSettingsPost ? (bool) old('widget_show_label') : (bool) $settings->get('widget_show_label', config('ai-support.widget.show_label', true));
    $valWelcome = $isSettingsPost ? (string) old('welcome_message') : (string) $settings->get('welcome_message', config('ai-support.widget.welcome_message', 'Hello! How can we help you today?'));
    $valPosition = $isSettingsPost ? (string) old('widget_position') : (string) $settings->get('widget_position', config('ai-support.widget.position', 'bottom-right'));
    $valColor = $isSettingsPost ? (string) old('primary_color') : (string) $settings->get('primary_color', config('ai-support.widget.primary_color', '#2563eb'));
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $valColor)) {
        $valColor = '#2563eb';
    }
    $valFallback = $isSettingsPost ? (string) old('fallback_message') : (string) ($settings->get('fallback_message') ?: config('ai-support.chat.fallback_message', "I couldn't find an answer in the documentation. Please contact our support team."));
    $valRateLimit = $isSettingsPost ? (int) old('rate_limit_per_minute') : (int) ($settings->get('rate_limit_per_minute') ?: config('ai-support.chat.rate_limit_per_minute', 10));
    $valMaxTokens = $isSettingsPost ? (int) old('max_output_tokens') : (int) ($settings->get('max_output_tokens') ?: config('ai-support.chat.max_output_tokens', 1500));

    $modelOptions = array_values(array_unique(array_filter([$valModel, ...($seedModels ?? [])])));
@endphp
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>AI Support Settings | {{ config('app.name', 'Laravel') }}</title>
    <style>
        :root {
            color-scheme: light dark;
            --bg-page-light: #f4f6f9;
            --bg-page-dark: #090b0f;
            --bg-card-light: #ffffff;
            --bg-card-dark: #11141b;
            --bg-subcard-light: #ffffff;
            --bg-subcard-dark: #151922;
            --bg-input-light: #ffffff;
            --bg-input-dark: #0d1017;
            --border-light: #e2e6ee;
            --border-dark: #252b38;
            --border-input-light: #c8d0dc;
            --border-input-dark: #323949;
            --text-primary-light: #151922;
            --text-primary-dark: #f1f5f9;
            --text-muted-light: #5c6577;
            --text-muted-dark: #9aa4b5;
            --accent-light: #2563eb;
            --accent-dark: #3b82f6;
            --accent-hover-light: #1d4ed8;
            --accent-hover-dark: #2563eb;
            --pill-on-bg-light: #dcfce7;
            --pill-on-bg-dark: #0c3b24;
            --pill-on-text-light: #166534;
            --pill-on-text-dark: #4ade80;
            --pill-off-bg-light: #f1f5f9;
            --pill-off-bg-dark: #1f2532;
            --pill-off-text-light: #475569;
            --pill-off-text-dark: #94a3b8;
            --pill-warn-bg-light: #fef3c7;
            --pill-warn-bg-dark: #3b2a0c;
            --pill-warn-text-light: #92400e;
            --pill-warn-text-dark: #fcd34d;
            --pill-info-bg-light: #dbeafe;
            --pill-info-bg-dark: #12284a;
            --pill-info-text-light: #1e40af;
            --pill-info-text-dark: #93c5fd;
            --danger-bg-light: #fef2f2;
            --danger-bg-dark: #2f1417;
            --danger-text-light: #b91c1c;
            --danger-text-dark: #fca5a5;
            --danger-border-light: #fecaca;
            --danger-border-dark: #7f1d1d;
            --focus-ring-light: #1d4ed8;
            --focus-ring-dark: #60a5fa;

            --bg-page: var(--bg-page-light);
            --bg-card: var(--bg-card-light);
            --bg-subcard: var(--bg-subcard-light);
            --bg-input: var(--bg-input-light);
            --border: var(--border-light);
            --border-input: var(--border-input-light);
            --text-primary: var(--text-primary-light);
            --text-muted: var(--text-muted-light);
            --accent: var(--accent-light);
            --accent-hover: var(--accent-hover-light);
            --pill-on-bg: var(--pill-on-bg-light);
            --pill-on-text: var(--pill-on-text-light);
            --pill-off-bg: var(--pill-off-bg-light);
            --pill-off-text: var(--pill-off-text-light);
            --pill-warn-bg: var(--pill-warn-bg-light);
            --pill-warn-text: var(--pill-warn-text-light);
            --pill-info-bg: var(--pill-info-bg-light);
            --pill-info-text: var(--pill-info-text-light);
            --danger-bg: var(--danger-bg-light);
            --danger-text: var(--danger-text-light);
            --danger-border: var(--danger-border-light);
            --focus-ring: var(--focus-ring-light);
        }

        @media (prefers-color-scheme: dark) {
            :root:not([data-theme="light"]) {
                --bg-page: var(--bg-page-dark);
                --bg-card: var(--bg-card-dark);
                --bg-subcard: var(--bg-subcard-dark);
                --bg-input: var(--bg-input-dark);
                --border: var(--border-dark);
                --border-input: var(--border-input-dark);
                --text-primary: var(--text-primary-dark);
                --text-muted: var(--text-muted-dark);
                --accent: var(--accent-dark);
                --accent-hover: var(--accent-hover-dark);
                --pill-on-bg: var(--pill-on-bg-dark);
                --pill-on-text: var(--pill-on-text-dark);
                --pill-off-bg: var(--pill-off-bg-dark);
                --pill-off-text: var(--pill-off-text-dark);
                --pill-warn-bg: var(--pill-warn-bg-dark);
                --pill-warn-text: var(--pill-warn-text-dark);
                --pill-info-bg: var(--pill-info-bg-dark);
                --pill-info-text: var(--pill-info-text-dark);
                --danger-bg: var(--danger-bg-dark);
                --danger-text: var(--danger-text-dark);
                --danger-border: var(--danger-border-dark);
                --focus-ring: var(--focus-ring-dark);
            }
        }

        :root[data-theme="light"] {
            color-scheme: only light;
            --bg-page: var(--bg-page-light);
            --bg-card: var(--bg-card-light);
            --bg-subcard: var(--bg-subcard-light);
            --bg-input: var(--bg-input-light);
            --border: var(--border-light);
            --border-input: var(--border-input-light);
            --text-primary: var(--text-primary-light);
            --text-muted: var(--text-muted-light);
            --accent: var(--accent-light);
            --accent-hover: var(--accent-hover-light);
            --pill-on-bg: var(--pill-on-bg-light);
            --pill-on-text: var(--pill-on-text-light);
            --pill-off-bg: var(--pill-off-bg-light);
            --pill-off-text: var(--pill-off-text-light);
            --pill-warn-bg: var(--pill-warn-bg-light);
            --pill-warn-text: var(--pill-warn-text-light);
            --pill-info-bg: var(--pill-info-bg-light);
            --pill-info-text: var(--pill-info-text-light);
            --danger-bg: var(--danger-bg-light);
            --danger-text: var(--danger-text-light);
            --danger-border: var(--danger-border-light);
            --focus-ring: var(--focus-ring-light);
        }

        :root[data-theme="dark"] {
            color-scheme: only dark;
            --bg-page: var(--bg-page-dark);
            --bg-card: var(--bg-card-dark);
            --bg-subcard: var(--bg-subcard-dark);
            --bg-input: var(--bg-input-dark);
            --border: var(--border-dark);
            --border-input: var(--border-input-dark);
            --text-primary: var(--text-primary-dark);
            --text-muted: var(--text-muted-dark);
            --accent: var(--accent-dark);
            --accent-hover: var(--accent-hover-dark);
            --pill-on-bg: var(--pill-on-bg-dark);
            --pill-on-text: var(--pill-on-text-dark);
            --pill-off-bg: var(--pill-off-bg-dark);
            --pill-off-text: var(--pill-off-text-dark);
            --pill-warn-bg: var(--pill-warn-bg-dark);
            --pill-warn-text: var(--pill-warn-text-dark);
            --pill-info-bg: var(--pill-info-bg-dark);
            --pill-info-text: var(--pill-info-text-dark);
            --danger-bg: var(--danger-bg-dark);
            --danger-text: var(--danger-text-dark);
            --danger-border: var(--danger-border-dark);
            --focus-ring: var(--focus-ring-dark);
        }

        @supports (color: light-dark(white, black)) {
            :root {
                --bg-page: light-dark(var(--bg-page-light), var(--bg-page-dark));
                --bg-card: light-dark(var(--bg-card-light), var(--bg-card-dark));
                --bg-subcard: light-dark(var(--bg-subcard-light), var(--bg-subcard-dark));
                --bg-input: light-dark(var(--bg-input-light), var(--bg-input-dark));
                --border: light-dark(var(--border-light), var(--border-dark));
                --border-input: light-dark(var(--border-input-light), var(--border-input-dark));
                --text-primary: light-dark(var(--text-primary-light), var(--text-primary-dark));
                --text-muted: light-dark(var(--text-muted-light), var(--text-muted-dark));
                --accent: light-dark(var(--accent-light), var(--accent-dark));
                --accent-hover: light-dark(var(--accent-hover-light), var(--accent-hover-dark));
                --pill-on-bg: light-dark(var(--pill-on-bg-light), var(--pill-on-bg-dark));
                --pill-on-text: light-dark(var(--pill-on-text-light), var(--pill-on-text-dark));
                --pill-off-bg: light-dark(var(--pill-off-bg-light), var(--pill-off-bg-dark));
                --pill-off-text: light-dark(var(--pill-off-text-light), var(--pill-off-text-dark));
                --pill-warn-bg: light-dark(var(--pill-warn-bg-light), var(--pill-warn-bg-dark));
                --pill-warn-text: light-dark(var(--pill-warn-text-light), var(--pill-warn-text-dark));
                --pill-info-bg: light-dark(var(--pill-info-bg-light), var(--pill-info-bg-dark));
                --pill-info-text: light-dark(var(--pill-info-text-light), var(--pill-info-text-dark));
                --danger-bg: light-dark(var(--danger-bg-light), var(--danger-bg-dark));
                --danger-text: light-dark(var(--danger-text-light), var(--danger-text-dark));
                --danger-border: light-dark(var(--danger-border-light), var(--danger-border-dark));
                --focus-ring: light-dark(var(--focus-ring-light), var(--focus-ring-dark));
            }
        }

        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 15px;
            line-height: 1.5;
            background: var(--bg-page);
            color: var(--text-primary);
            margin: 0;
            padding: 28px 18px 48px;
        }

        .wrap {
            max-width: 920px;
            margin-inline: auto;
        }

        .page-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            margin-block-end: 20px;
        }

        .page-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-badge {
            inline-size: 46px;
            block-size: 46px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--pill-info-bg);
            color: var(--accent);
            border: 1px solid var(--border);
            flex-shrink: 0;
        }

        .brand-badge-icon {
            width: 28px;
            height: 28px;
            display: block;
            flex: none;
            pointer-events: none;
        }

        .preview-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .preview-surface {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 12px;
            border: 1px solid var(--border);
        }

        .preview-surface[data-preview-theme="light"] {
            color-scheme: only light;
            background: #f8fafc;
            color: #0f172a;
            border-color: #cbd5e1;
        }

        .preview-surface[data-preview-theme="dark"] {
            color-scheme: only dark;
            background: #0b1220;
            color: #f1f5f9;
            border-color: #334155;
        }

        .preview-surface-label {
            font-size: 0.84rem;
            font-weight: 600;
            opacity: 0.85;
        }

        .preview-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-inline-size: 44px;
            min-block-size: 44px;
            padding: 10px 18px;
            border-radius: 28px;
            color: #ffffff;
            background: var(--preview-color, #2563eb);
            font-size: 0.9rem;
            font-weight: 600;
            line-height: 1.2;
        }

        .preview-surface[data-preview-theme="light"] .preview-toggle {
            border: 1px solid rgba(15, 23, 42, 0.08);
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.22);
        }

        .preview-surface[data-preview-theme="dark"] .preview-toggle {
            border: 1px solid rgba(255, 255, 255, 0.22);
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.6);
        }

        .preview-toggle-icon {
            width: 22px;
            height: 22px;
            display: block;
            flex: none;
            pointer-events: none;
        }

        .preview-grid[data-launcher="icon"] .preview-toggle {
            inline-size: 50px;
            block-size: 50px;
            min-inline-size: 50px;
            min-block-size: 50px;
            padding: 0;
            border-radius: 50%;
        }

        .preview-grid[data-launcher="icon"] .preview-toggle-icon {
            width: 25px;
            height: 25px;
        }

        .preview-grid[data-launcher="icon"] .preview-toggle-label {
            display: none;
        }

        @media (max-width: 680px) {
            .preview-grid {
                grid-template-columns: 1fr;
            }
        }

        .page-title {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.01em;
        }

        .page-crumb {
            margin: 4px 0 0;
            color: var(--text-muted);
            font-size: 0.875rem;
        }

        .tabs {
            display: inline-flex;
            gap: 4px;
            padding: 4px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--bg-card);
        }

        .tab-btn {
            border: 0;
            background: transparent;
            color: var(--text-muted);
            padding: 8px 14px;
            min-block-size: 40px;
            border-radius: 7px;
            font: inherit;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
        }

        .tab-btn[aria-selected="true"] {
            background: var(--accent);
            color: #ffffff;
        }

        .tab-btn:focus-visible,
        button:focus-visible,
        input:focus-visible,
        select:focus-visible,
        textarea:focus-visible {
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
        }

        .banner {
            padding: 12px 16px;
            border-radius: 10px;
            margin-block-end: 16px;
            font-size: 0.925rem;
        }

        .banner-success {
            background: var(--pill-on-bg);
            color: var(--pill-on-text);
            border: 1px solid var(--pill-on-text);
        }

        .banner-error {
            background: var(--danger-bg);
            color: var(--danger-text);
            border: 1px solid var(--danger-border);
        }

        .banner-error ul {
            margin: 6px 0 0;
            padding-inline-start: 20px;
        }

        .card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px;
        }

        .card-head {
            margin-block-end: 20px;
        }

        .card-title {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 700;
        }

        .card-subtitle {
            margin: 4px 0 0;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .subcard {
            background: var(--bg-subcard);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px 20px;
            margin: 0 0 18px;
        }

        .subcard legend {
            font-size: 1rem;
            font-weight: 700;
            padding-inline: 6px;
            color: var(--text-primary);
        }

        .toggle-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding-block: 14px;
        }

        .toggle-row:not(:last-child) {
            border-block-end: 1px solid var(--border);
        }

        .toggle-row:first-of-type {
            padding-block-start: 6px;
        }

        .toggle-row:last-of-type {
            padding-block-end: 4px;
        }

        .toggle-info {
            min-inline-size: 0;
        }

        .toggle-label {
            display: block;
            font-weight: 600;
            cursor: pointer;
        }

        .toggle-desc {
            display: block;
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-block-start: 2px;
        }

        .toggle-controls {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-inline-size: 74px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            background: var(--pill-off-bg);
            color: var(--pill-off-text);
        }

        .status-pill[data-enabled="true"] {
            background: var(--pill-on-bg);
            color: var(--pill-on-text);
        }

        .status-pill-wide {
            min-inline-size: 98px;
        }

        .toggle-row-standalone {
            border-block: 1px solid var(--border);
            padding-block: 14px;
            margin-block: 4px 16px;
        }

        .mk-switch {
            appearance: none;
            -webkit-appearance: none;
            position: relative;
            inline-size: 46px;
            block-size: 26px;
            border-radius: 999px;
            border: 1px solid var(--border-input);
            background: var(--pill-off-bg);
            cursor: pointer;
            margin: 0;
            transition: background-color 0.15s ease, border-color 0.15s ease;
            flex-shrink: 0;
        }

        .mk-switch::after {
            content: "";
            position: absolute;
            inset-block-start: 2px;
            inset-inline-start: 2px;
            inline-size: 20px;
            block-size: 20px;
            border-radius: 50%;
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
            transition: transform 0.15s ease;
        }

        .mk-switch:checked {
            background: var(--accent);
            border-color: var(--accent);
        }

        .mk-switch:checked::after {
            transform: translateX(20px);
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-block-end: 16px;
        }

        .field:last-child {
            margin-block-end: 0;
        }

        .field label {
            font-weight: 600;
            font-size: 0.925rem;
        }

        .control,
        select.control,
        textarea.control {
            width: 100%;
            box-sizing: border-box;
            min-block-size: 44px;
            padding: 10px 12px;
            border: 1px solid var(--border-input);
            border-radius: 10px;
            background: var(--bg-input);
            color: var(--text-primary);
            font: inherit;
            font-size: max(1rem, 0.95rem);
        }

        textarea.control {
            min-block-size: 88px;
            resize: vertical;
        }

        .control[aria-invalid="true"] {
            border-color: var(--danger-text);
        }

        .inline-row {
            display: flex;
            align-items: stretch;
            gap: 10px;
        }

        .inline-row .control {
            flex: 1;
            min-inline-size: 0;
        }

        .color-picker {
            inline-size: 52px;
            min-block-size: 44px;
            padding: 4px;
            border: 1px solid var(--border-input);
            border-radius: 10px;
            background: var(--bg-input);
            cursor: pointer;
            flex-shrink: 0;
        }

        .hint {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        .hint-ok {
            color: var(--pill-on-text);
            font-weight: 500;
        }

        .hint-error {
            color: var(--danger-text);
        }

        .btn-primary,
        .btn-secondary,
        .btn-danger,
        .btn-danger-solid {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-block-size: 44px;
            padding: 10px 18px;
            border-radius: 10px;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn-primary {
            border: 0;
            background: var(--accent);
            color: #ffffff;
        }

        .btn-primary:hover:not(:disabled) {
            background: var(--accent-hover);
        }

        .btn-secondary {
            border: 1px solid var(--border-input);
            background: var(--bg-card);
            color: var(--text-primary);
        }

        .btn-secondary:hover:not(:disabled) {
            border-color: var(--accent);
        }

        .btn-danger {
            border: 1px solid var(--danger-border);
            background: var(--danger-bg);
            color: var(--danger-text);
        }

        .btn-danger:hover:not(:disabled) {
            border-color: var(--danger-text);
        }

        .btn-danger-solid {
            border: 0;
            background: #dc2626;
            color: #ffffff;
        }

        .btn-danger-solid:hover:not(:disabled) {
            background: #b91c1c;
        }

        .row-actions {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: nowrap;
        }

        button:disabled {
            opacity: 0.6;
            cursor: wait;
        }

        .mk-switch:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .toggle-row[data-locked="true"] .toggle-label,
        .toggle-row[data-locked="true"] .toggle-desc {
            opacity: 0.65;
        }

        .toggle-row-stack {
            flex-direction: column;
            align-items: stretch;
        }

        .toggle-row-main {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .api-endpoint-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-block-start: 10px;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--bg-input);
        }

        .api-endpoint-info {
            display: flex;
            align-items: center;
            gap: 8px;
            min-inline-size: 0;
            flex: 1;
        }

        .method-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            background: var(--pill-on-bg);
            color: var(--pill-on-text);
            flex-shrink: 0;
        }

        .endpoint-url {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.85rem;
            color: var(--text-primary);
            overflow-wrap: anywhere;
        }

        .btn-sm {
            min-block-size: 36px;
            padding: 6px 12px;
            font-size: 0.85rem;
        }

        dialog.api-dialog {
            margin: auto;
            padding: 0;
            width: min(680px, calc(100vw - 32px));
            max-height: calc(100dvh - 48px);
            border: 1px solid var(--border);
            border-radius: 14px;
            background: var(--bg-card);
            color: var(--text-primary);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        }

        dialog.api-dialog.confirm-dialog {
            width: min(460px, calc(100vw - 32px));
        }

        .dialog-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin: 6px 0 0;
        }

        dialog.api-dialog:modal {
            overscroll-behavior: contain;
        }

        dialog.api-dialog::backdrop {
            background: rgba(0, 0, 0, 0.58);
            backdrop-filter: blur(2px);
            overflow: hidden;
            overscroll-behavior: contain;
        }

        .dialog-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 20px;
            border-block-end: 1px solid var(--border);
        }

        .dialog-title {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 700;
        }

        .dialog-close-form {
            margin: 0;
        }

        .dialog-close-btn {
            min-inline-size: 34px;
            min-block-size: 34px;
            padding: 4px 10px;
            border-radius: 8px;
            border: 1px solid var(--border-input);
            background: transparent;
            color: var(--text-primary);
            font-size: 1.15rem;
            line-height: 1;
            cursor: pointer;
        }

        .dialog-body {
            padding: 18px 20px 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .code-box {
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid var(--border);
            background: #0b1220;
            color: #e2e8f0;
            color-scheme: only dark;
        }

        .code-box-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 12px;
            background: #162032;
            color: #cbd5e1;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .copy-wrap {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-copy {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            min-inline-size: 28px;
            min-block-size: 28px;
            padding: 4px 10px;
            border: 1px solid #475569;
            border-radius: 6px;
            background: #0b1220;
            color: #e2e8f0;
            font: inherit;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-copy:hover {
            background: #334155;
        }

        .btn-copy svg {
            width: 14px;
            height: 14px;
            display: block;
        }

        .btn-copy .icon-check {
            display: none;
            color: #4ade80;
        }

        .btn-copy[data-copied] .icon-copy {
            display: none;
        }

        .btn-copy[data-copied] .icon-check {
            display: block;
        }

        .copy-tip {
            font-size: 0.78rem;
            color: #86efac;
            opacity: 0;
            transition: opacity 0.15s ease;
        }

        .btn-copy[data-copied] + .copy-tip {
            opacity: 1;
        }

        .btn-copy[data-failed] + .copy-tip {
            opacity: 1;
            color: #fca5a5;
        }

        .code-box pre {
            margin: 0;
            padding: 14px;
            overflow-x: auto;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.84rem;
            line-height: 1.5;
            white-space: pre;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-block-start: 6px;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .table-wrap {
            overflow: auto;
            max-inline-size: 100%;
            margin-block-start: 16px;
        }

        .responsive-table-wrap {
            container-type: inline-size;
        }

        .responsive-table-wrap:focus-visible {
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
            border-radius: 10px;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        thead th {
            position: sticky;
            inset-block-start: 0;
            z-index: 1;
            background: var(--bg-subcard);
            color: var(--text-muted);
            font-size: 0.85rem;
            font-weight: 600;
        }

        th,
        td {
            text-align: left;
            padding: 12px;
            border-block-end: 1px solid var(--border);
            vertical-align: top;
        }

        tbody th {
            font-weight: 600;
            color: var(--text-primary);
        }

        .sync-card {
            margin-block-start: 20px;
            margin-block-end: 20px;
        }

        .sync-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .subcard-title {
            margin: 0 0 2px;
            font-size: 1rem;
            font-weight: 700;
        }

        .sync-time-nowrap {
            white-space: nowrap;
        }

        .sync-cmd-code {
            display: inline-block;
            padding: 3px 8px;
            margin-block-end: 6px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--bg-input);
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.82rem;
            font-weight: 600;
            max-inline-size: 100%;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .sync-table th,
        .sync-table td {
            padding: 10px;
        }

        .sync-details-cell {
            min-inline-size: 0;
        }

        .sync-detail-msg {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-primary);
        }

        .sync-progress-wrap {
            margin-block-start: 8px;
        }

        .sync-progress-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-block-end: 5px;
        }

        .sync-pct-text {
            font-size: 0.82rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            color: var(--text-primary);
        }

        .sync-meta-line {
            margin-block-start: 6px;
        }

        /* Native <progress> custom styling (separate vendor rules per guidance) */
        progress.sync-progress {
            display: block;
            inline-size: 100%;
            block-size: 8px;
            appearance: none;
            border: 0 solid;
            overflow: clip;
            container-type: inline-size;
            --progress-bar-radius: 1e5px;
            --progress-bar-indeterminate-size: 32%;
            --progress-bar-indeterminate-animation-duration: 1.4s;
            border-radius: var(--progress-bar-radius);
            background: var(--border);
        }

        @media (prefers-reduced-motion: reduce) {
            progress.sync-progress {
                --progress-bar-indeterminate-animation-duration: 10s;
            }
        }

        progress.sync-progress:dir(rtl) {
            --progress-bar-indeterminate-animation: progress-bar-indeterminate var(--progress-bar-indeterminate-animation-duration) infinite linear reverse;
        }

        progress.sync-progress:indeterminate {
            --progress-bar-animation: var(
                --progress-bar-indeterminate-animation,
                progress-bar-indeterminate var(--progress-bar-indeterminate-animation-duration) infinite linear
            );
        }

        progress.sync-progress::-webkit-progress-bar {
            background: transparent;
        }

        progress.sync-progress::-webkit-progress-value {
            background: var(--accent);
            border-radius: var(--progress-bar-radius);
            transition: inline-size 0.25s ease;
            animation: var(--progress-bar-animation, revert-rule);
        }

        progress.sync-progress::-moz-progress-bar {
            background: var(--accent);
            border-radius: var(--progress-bar-radius);
            transition: inline-size 0.25s ease;
            animation: var(--progress-bar-animation, revert-rule);
        }

        @keyframes progress-bar-indeterminate {
            from,
            to {
                inline-size: var(--progress-bar-indeterminate-size);
                margin-right: auto;
            }
            from {
                translate: -100%;
            }
            to {
                translate: 100cqi;
            }
        }

        .sync-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .sync-pill[data-sync-status="idle"],
        .sync-pill[data-sync-status="inactive"] {
            background: var(--pill-off-bg);
            color: var(--pill-off-text);
        }

        .sync-pill[data-sync-status="pending"] {
            background: var(--pill-warn-bg);
            color: var(--pill-warn-text);
        }

        .sync-pill[data-sync-status="in_progress"] {
            background: var(--pill-info-bg);
            color: var(--pill-info-text);
        }

        .sync-pill[data-sync-status="completed"] {
            background: var(--pill-on-bg);
            color: var(--pill-on-text);
        }

        .sync-pill[data-sync-status="failed"] {
            background: var(--danger-bg);
            color: var(--danger-text);
        }

        .sync-pulse {
            display: none;
            inline-size: 8px;
            block-size: 8px;
            border-radius: 50%;
            background: currentColor;
        }

        .sync-pill[data-sync-status="pending"] .sync-pulse,
        .sync-pill[data-sync-status="in_progress"] .sync-pulse {
            display: inline-block;
            animation: sync-pulse-anim 1.2s ease-in-out infinite;
        }

        @keyframes sync-pulse-anim {
            0%,
            100% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.35;
                transform: scale(0.75);
            }
        }

        @container (width < 600px) {
            .responsive-table-wrap table,
            .responsive-table-wrap thead,
            .responsive-table-wrap tbody,
            .responsive-table-wrap tr,
            .responsive-table-wrap th,
            .responsive-table-wrap td {
                display: block;
            }

            .responsive-table-wrap thead {
                display: none;
            }

            .responsive-table-wrap tbody tr {
                margin-block-end: 12px;
                border: 1px solid var(--border);
                border-radius: 10px;
                overflow: hidden;
                background: var(--bg-card);
            }

            .responsive-table-wrap tbody th {
                background: var(--bg-input);
                border-block-end: 1px solid var(--border);
            }

            .responsive-table-wrap tbody td[colspan]::before {
                content: none;
            }

            .sync-table {
                --label-2: "Details";
                --label-3: "Execution status";
                --label-4: "Action";
            }

            .products-table {
                --label-2: "Slug";
                --label-3: "Documents";
                --label-4: "Last sync";
                --label-5: "Action";
            }

            .responsive-table-wrap td:nth-child(n+2)::before {
                font-weight: 600;
                color: var(--text-muted);
                display: block;
                margin-block-end: 4px;
                font-size: 0.8rem;
            }

            .responsive-table-wrap td:nth-child(2)::before {
                content: var(--label-2) ": ";
            }

            .responsive-table-wrap td:nth-child(3)::before {
                content: var(--label-3) ": ";
            }

            .responsive-table-wrap td:nth-child(4)::before {
                content: var(--label-4) ": ";
            }

            .responsive-table-wrap td:nth-child(5)::before {
                content: var(--label-5) ": ";
            }
        }

        .visually-hidden:where(:not(:focus-within, :active)) {
            position: absolute !important;
            clip-path: inset(50%) !important;
            overflow: hidden !important;
            width: 1px !important;
            height: 1px !important;
            margin: -1px !important;
            padding: 0 !important;
            border: 0 !important;
            white-space: nowrap !important;
        }

        @media (prefers-reduced-motion: reduce) {
            .mk-switch,
            .mk-switch::after {
                transition: none;
            }

            .sync-pill .sync-pulse {
                animation: none;
            }
        }

        @media (max-width: 680px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }

            .inline-row {
                flex-wrap: wrap;
            }

            .toggle-row {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <svg aria-hidden="true" width="0" height="0" style="position:absolute;width:0;height:0;overflow:hidden">
        <symbol id="mk-ai-support-symbol" viewBox="0 0 48 48">
            <path d="M8 21.5A16 16 0 0 1 40 21.5" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round"/>
            <path fill="currentColor" d="M10 18H11.2C11.8 18 12.2 18.4 12.2 19V29C12.2 29.6 11.8 30 11.2 30H10C6.2 30 4 27.6 4 24C4 20.4 6.2 18 10 18ZM38 18H36.8C36.2 18 35.8 18.4 35.8 19V29C35.8 29.6 36.2 30 36.8 30H38C41.8 30 44 27.6 44 24C44 20.4 41.8 18 38 18Z"/>
            <path d="M40.2 29C40.2 36.6 36.8 40.5 31.5 40.5" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round"/>
            <rect x="26" y="38" width="8.5" height="5" rx="2.5" fill="currentColor"/>
            <path fill="currentColor" fill-rule="evenodd" d="M20 13.5H28A5.8 5.8 0 0 1 33.8 19.3V24.5A5.8 5.8 0 0 1 28 30.3H26.8L24 34.1L21.2 30.3H20A5.8 5.8 0 0 1 14.2 24.5V19.3A5.8 5.8 0 0 1 20 13.5ZM17.35 21.9A1.65 1.65 0 1 0 20.65 21.9A1.65 1.65 0 1 0 17.35 21.9ZM22.35 21.9A1.65 1.65 0 1 0 25.65 21.9A1.65 1.65 0 1 0 22.35 21.9ZM27.35 21.9A1.65 1.65 0 1 0 30.65 21.9A1.65 1.65 0 1 0 27.35 21.9Z"/>
        </symbol>
    </svg>
    <main class="wrap">
        <header class="page-head">
            <div class="page-brand">
                <span class="brand-badge" aria-hidden="true">
                    <svg class="brand-badge-icon"><use href="#mk-ai-support-symbol"/></svg>
                </span>
                <div>
                    <h1 class="page-title">AI Support</h1>
                    <p class="page-crumb">Admin Panel &rarr; AI Support &rarr; <span id="crumb-section">{{ $resolvedTab === 'products' ? 'Products' : 'Settings' }}</span></p>
                </div>
            </div>
            <div class="tabs" role="tablist" aria-label="AI Support sections">
                <button type="button" class="tab-btn" role="tab" id="tab-settings"
                    aria-controls="panel-settings"
                    aria-selected="{{ $resolvedTab === 'settings' ? 'true' : 'false' }}"
                    data-tab="settings">Settings</button>
                <button type="button" class="tab-btn" role="tab" id="tab-products"
                    aria-controls="panel-products"
                    aria-selected="{{ $resolvedTab === 'products' ? 'true' : 'false' }}"
                    data-tab="products">Products &amp; Documentation</button>
            </div>
        </header>

        @if (session('status'))
            <div class="banner banner-success" role="status">{{ session('status') }}</div>
        @endif
        <div id="ajax-status-banner" class="banner banner-success" role="status" hidden></div>

        @if ($errors->any())
            <div class="banner banner-error" role="alert">
                <strong>Please review the following errors:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section id="panel-settings" class="card" role="tabpanel" aria-labelledby="tab-settings" @if ($resolvedTab !== 'settings') hidden @endif>
            <div class="card-head">
                <h2 id="settings-heading" class="card-title">AI Support Settings</h2>
                <p class="card-subtitle">Configure general availability, Gemini credentials, widget appearance, and response behavior.</p>
            </div>

            <form id="ai-settings-form" method="post" action="{{ route('ai-support.admin.settings') }}" aria-labelledby="settings-heading">
                @csrf
                <input type="hidden" name="_section" value="settings">

                <fieldset class="subcard">
                    <legend>General settings</legend>

                    <div class="toggle-row">
                        <div class="toggle-info">
                            <label class="toggle-label" for="setting-enabled">Enable AI support</label>
                            <span id="setting-enabled-desc" class="toggle-desc">Enable or disable the assistant across the product.</span>
                        </div>
                        <div class="toggle-controls">
                            <span class="status-pill" data-pill-for="setting-enabled" data-enabled="{{ $valEnabled ? 'true' : 'false' }}">{{ $valEnabled ? 'Enabled' : 'Disabled' }}</span>
                            <input type="checkbox" id="setting-enabled" name="enabled" value="1" switch role="switch" class="mk-switch" aria-describedby="setting-enabled-desc" @checked($valEnabled)>
                        </div>
                    </div>

                    <div class="toggle-row" id="row-widget-enabled" data-locked="{{ $valEnabled ? 'false' : 'true' }}">
                        <div class="toggle-info">
                            <label class="toggle-label" for="setting-widget-enabled">Show chat widget</label>
                            <span id="setting-widget-enabled-desc" class="toggle-desc">Display the floating chat button on the frontend.</span>
                            <span id="setting-widget-dep-note" class="hint" @if ($valEnabled) hidden @endif>Automatically disabled while AI support is off.</span>
                        </div>
                        <div class="toggle-controls">
                            <span class="status-pill" data-pill-for="setting-widget-enabled" data-enabled="{{ $valWidgetEnabled ? 'true' : 'false' }}">{{ $valWidgetEnabled ? 'Enabled' : 'Disabled' }}</span>
                            <input type="checkbox" id="setting-widget-enabled" name="widget_enabled" value="1" switch role="switch" class="mk-switch" aria-describedby="setting-widget-enabled-desc setting-widget-dep-note" @checked($valWidgetEnabled) @disabled(!$valEnabled)>
                        </div>
                    </div>

                    <div class="toggle-row toggle-row-stack" id="row-api-enabled" data-locked="{{ $valEnabled ? 'false' : 'true' }}">
                        <div class="toggle-row-main">
                            <div class="toggle-info">
                                <label class="toggle-label" for="setting-api-enabled">Enable API</label>
                                <span id="setting-api-enabled-desc" class="toggle-desc">Allow external applications (such as Next.js or mobile apps) to send chat requests via the API.</span>
                                <span id="setting-api-dep-note" class="hint" @if ($valEnabled) hidden @endif>Automatically disabled while AI support is off.</span>
                            </div>
                            <div class="toggle-controls">
                                <span class="status-pill" data-pill-for="setting-api-enabled" data-enabled="{{ $valApiEnabled ? 'true' : 'false' }}">{{ $valApiEnabled ? 'Enabled' : 'Disabled' }}</span>
                                <input type="checkbox" id="setting-api-enabled" name="api_enabled" value="1" switch role="switch" class="mk-switch" aria-describedby="setting-api-enabled-desc setting-api-dep-note" @checked($valApiEnabled) @disabled(!$valEnabled)>
                            </div>
                        </div>
                        <div class="api-endpoint-bar">
                            <div class="api-endpoint-info">
                                <span class="method-badge">POST</span>
                                <code class="endpoint-url">{{ $resolvedApiEndpoint }}</code>
                            </div>
                            <button type="button" class="btn-secondary btn-sm" id="open-api-modal-btn" command="show-modal" commandfor="api-example-dialog">View API example</button>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="subcard">
                    <legend>AI provider</legend>

                    <div class="field">
                        <label for="setting-provider">Provider</label>
                        <select id="setting-provider" name="provider" class="control" @if ($errors->has('provider')) aria-invalid="true" @endif>
                            <option value="gemini" @selected($valProvider === 'gemini')>Google Gemini</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="setting-model">Model</label>
                        <div class="inline-row">
                            <select id="setting-model" name="model" class="control" required aria-describedby="model-status" @if ($errors->has('model')) aria-invalid="true" @endif>
                                @foreach ($modelOptions as $option)
                                    <option value="{{ $option }}" @selected($valModel === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                            <button type="button" id="refresh-models-btn" class="btn-secondary">Refresh models</button>
                        </div>
                        <p id="model-status" class="hint" role="status" aria-live="polite">
                            {{ $hasApiKey ? 'Loading available Gemini models...' : 'Enter an API key below and click Refresh models to load available Gemini models.' }}
                        </p>
                    </div>

                    <div class="field">
                        <label for="setting-api-key">API key</label>
                        <div class="inline-row">
                            <input type="password" id="setting-api-key" name="api_key" value=""
                                class="control" placeholder="Enter API key"
                                autocomplete="new-password" autocorrect="off" autocapitalize="none" spellcheck="false"
                                aria-describedby="api-key-help"
                                @if ($errors->has('api_key')) aria-invalid="true" @endif>
                            <button type="button" id="toggle-api-key" class="btn-secondary" aria-pressed="false" aria-label="Show API key" aria-describedby="toggle-key-warning">Show</button>
                            <span id="toggle-key-warning" class="visually-hidden">Warning: this will display your API key on the screen.</span>
                        </div>
                        @if ($hasApiKey)
                            <p id="api-key-help" class="hint hint-ok">Already configured. Leave it empty to keep the existing API key unchanged.</p>
                        @else
                            <p id="api-key-help" class="hint">Store API keys securely and never expose them in the frontend.</p>
                        @endif
                    </div>
                </fieldset>

                <fieldset class="subcard">
                    <legend>Widget appearance</legend>

                    <div class="field">
                        <label for="setting-widget-title">Widget title</label>
                        <input type="text" id="setting-widget-title" name="widget_title" class="control"
                            value="{{ $valTitle }}" maxlength="100" required
                            @if ($errors->has('widget_title')) aria-invalid="true" @endif>
                    </div>

                    <div class="toggle-row toggle-row-standalone">
                        <div class="toggle-info">
                            <label class="toggle-label" for="setting-widget-show-label">Show button text label</label>
                            <span id="setting-widget-show-label-desc" class="toggle-desc">Display both the support icon and text label on the launcher button, or turn off to show only the icon.</span>
                        </div>
                        <div class="toggle-controls">
                            <span class="status-pill status-pill-wide" data-pill-for="setting-widget-show-label" data-enabled="{{ $valWidgetShowLabel ? 'true' : 'false' }}">{{ $valWidgetShowLabel ? 'Icon & label' : 'Icon only' }}</span>
                            <input type="checkbox" id="setting-widget-show-label" name="widget_show_label" value="1" switch role="switch" class="mk-switch" data-on-label="Icon & label" data-off-label="Icon only" aria-describedby="setting-widget-show-label-desc" @checked($valWidgetShowLabel)>
                        </div>
                    </div>

                    <div class="field">
                        <label for="setting-welcome-message">Welcome message</label>
                        <textarea id="setting-welcome-message" name="welcome_message" class="control" rows="3" maxlength="1000" required
                            @if ($errors->has('welcome_message')) aria-invalid="true" @endif>{{ $valWelcome }}</textarea>
                    </div>

                    <div class="field">
                        <label for="setting-widget-position">Widget position</label>
                        <select id="setting-widget-position" name="widget_position" class="control"
                            @if ($errors->has('widget_position')) aria-invalid="true" @endif>
                            <option value="bottom-right" @selected($valPosition === 'bottom-right')>Bottom right</option>
                            <option value="bottom-left" @selected($valPosition === 'bottom-left')>Bottom left</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="setting-primary-color">Widget color</label>
                        <div class="inline-row">
                            <input type="color" id="setting-color-picker" class="color-picker" value="{{ $valColor }}" aria-label="Pick widget color">
                            <input type="text" id="setting-primary-color" name="primary_color" class="control"
                                value="{{ $valColor }}" pattern="^#[0-9A-Fa-f]{6}$" maxlength="7"
                                autocorrect="off" autocapitalize="none" spellcheck="false" required
                                @if ($errors->has('primary_color')) aria-invalid="true" @endif>
                        </div>
                    </div>

                    <div class="field">
                        <span class="toggle-label">Launcher icon preview (Light &amp; Dark)</span>
                        <div id="launcher-preview-wrap" class="preview-grid" data-launcher="{{ $valWidgetShowLabel ? 'icon-text' : 'icon' }}" style="--preview-color: {{ $valColor }}">
                            <div class="preview-surface" data-preview-theme="light">
                                <span class="preview-surface-label">Light theme</span>
                                <span class="preview-toggle" aria-hidden="true">
                                    <svg class="preview-toggle-icon"><use href="#mk-ai-support-symbol"/></svg>
                                    <span class="preview-toggle-label">{{ $valTitle }}</span>
                                </span>
                            </div>
                            <div class="preview-surface" data-preview-theme="dark">
                                <span class="preview-surface-label">Dark theme</span>
                                <span class="preview-toggle" aria-hidden="true">
                                    <svg class="preview-toggle-icon"><use href="#mk-ai-support-symbol"/></svg>
                                    <span class="preview-toggle-label">{{ $valTitle }}</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="subcard">
                    <legend>AI behavior</legend>

                    <div class="field">
                        <label for="setting-fallback-message">Fallback message</label>
                        <textarea id="setting-fallback-message" name="fallback_message" class="control" rows="3" maxlength="1000" required
                            @if ($errors->has('fallback_message')) aria-invalid="true" @endif>{{ $valFallback }}</textarea>
                    </div>

                    <div class="grid-2">
                        <div class="field">
                            <label for="setting-rate-limit">Maximum messages per minute</label>
                            <input type="number" id="setting-rate-limit" name="rate_limit_per_minute" class="control"
                                value="{{ $valRateLimit }}" min="1" max="300" inputmode="numeric" required
                                @if ($errors->has('rate_limit_per_minute')) aria-invalid="true" @endif>
                        </div>

                        <div class="field">
                            <label for="setting-max-tokens">Maximum response length</label>
                            <input type="number" id="setting-max-tokens" name="max_output_tokens" class="control"
                                value="{{ $valMaxTokens }}" min="100" max="8192" inputmode="numeric" required
                                @if ($errors->has('max_output_tokens')) aria-invalid="true" @endif>
                        </div>
                    </div>
                </fieldset>

                <div class="form-actions">
                    <button type="submit" id="save-settings-btn" class="btn-primary">Save settings</button>
                </div>
            </form>
        </section>

        <section id="panel-products" class="card" role="tabpanel" aria-labelledby="tab-products" @if ($resolvedTab !== 'products') hidden @endif>
            <div class="card-head">
                <h2 id="products-heading" class="card-title">Products and Documentation</h2>
                <p class="card-subtitle">Register products and documentation sitemaps, then click <strong>Sync all</strong> or sync any added documentation row directly below — no SSH or terminal access required.</p>
            </div>

            <form method="post" action="{{ route('ai-support.admin.products.save') }}" aria-labelledby="products-heading">
                @csrf
                <input type="hidden" name="_section" value="products">
                <div class="grid-2">
                    <div class="field">
                        <label for="product-name">Product name</label>
                        <input id="product-name" name="name" class="control" value="{{ $isProductsPost ? old('name') : '' }}" required placeholder="eSchool SaaS">
                    </div>
                    <div class="field">
                        <label for="product-slug">Product slug</label>
                        <input id="product-slug" name="slug" class="control" value="{{ $isProductsPost ? old('slug') : '' }}" required placeholder="eschool-saas" autocorrect="off" autocapitalize="none" spellcheck="false">
                    </div>
                    <div class="field">
                        <label for="product-base-url">Documentation base URL</label>
                        <input id="product-base-url" type="url" name="docs_base_url" class="control" value="{{ $isProductsPost ? old('docs_base_url') : '' }}" required placeholder="https://docs.example.com">
                    </div>
                    <div class="field">
                        <label for="product-sitemap-url">Sitemap URL</label>
                        <input id="product-sitemap-url" type="url" name="docs_sitemap_url" class="control" value="{{ $isProductsPost ? old('docs_sitemap_url') : '' }}" required placeholder="https://docs.example.com/sitemap.xml">
                    </div>
                    <div class="field">
                        <label for="product-version">Documentation version</label>
                        <input id="product-version" name="docs_version" class="control" value="{{ $isProductsPost ? old('docs_version') : '' }}" placeholder="1.13.0">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Save product</button>
                </div>
            </form>

            <div class="subcard sync-card">
                <div class="sync-head">
                    <div>
                        <h3 id="sync-heading" class="subcard-title">Documentation sync command</h3>
                        <p class="hint">Run <code>php artisan ai-support:sync</code> for all documentation from this page without SSH or terminal access.</p>
                    </div>
                </div>

                <div tabindex="0" role="region" aria-labelledby="sync-table-caption" class="table-wrap responsive-table-wrap">
                    <table id="sync-command-table" class="sync-table">
                        <caption id="sync-table-caption" class="visually-hidden">General documentation sync execution and live status</caption>
                        <thead>
                            <tr>
                                <th scope="col">Command</th>
                                <th scope="col">Details</th>
                                <th scope="col">Status</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th scope="row">
                                    <code id="sync-command-text" class="sync-cmd-code">{{ $resolvedSyncState['command'] }}</code>
                                    <div class="hint">Fetches XML sitemaps and indexes page content into local search documents.</div>
                                </th>
                                <td class="sync-details-cell">
                                    <div id="sync-detail-message" class="sync-detail-msg">{{ $resolvedSyncState['message'] }}</div>
                                    <div id="sync-progress-wrap" class="sync-progress-wrap" @if (!$syncIsRunning) hidden @endif>
                                        <div class="sync-progress-meta">
                                            <span id="sync-progress-label" class="hint">
                                                @if (($resolvedSyncState['total'] ?? 0) > 0)
                                                    {{ $resolvedSyncState['processed'] }} / {{ $resolvedSyncState['total'] }} pages
                                                @else
                                                    Discovering sitemap URLs...
                                                @endif
                                            </span>
                                            <span id="sync-progress-pct" class="sync-pct-text">
                                                {{ ($resolvedSyncState['total'] ?? 0) > 0 ? ($resolvedSyncState['percent'].'%') : '' }}
                                            </span>
                                        </div>
                                        <progress id="sync-progress-bar" class="sync-progress" aria-labelledby="sync-progress-label"
                                            @if (($resolvedSyncState['total'] ?? 0) > 0) max="{{ $resolvedSyncState['total'] }}" value="{{ $resolvedSyncState['processed'] }}" @endif></progress>
                                    </div>
                                    <div id="sync-timestamps" class="hint sync-meta-line">
                                        @if (!empty($resolvedSyncState['completed_at']))
                                            Last completed: <span class="sync-time-nowrap">{{ $formatSyncTimestamp($resolvedSyncState['completed_at']) }}</span>
                                        @elseif (!empty($resolvedSyncState['started_at']))
                                            Started: <span class="sync-time-nowrap">{{ $formatSyncTimestamp($resolvedSyncState['started_at']) }}</span>
                                        @else
                                            Ready to run from admin panel
                                        @endif
                                    </div>
                                    <div id="sync-error-box" class="hint hint-error" @if (empty($resolvedSyncState['error'])) hidden @endif>{{ $resolvedSyncState['error'] ?? '' }}</div>
                                </td>
                                <td>
                                    <span id="sync-status-pill" class="status-pill sync-pill" data-sync-status="{{ $resolvedSyncState['status'] }}">
                                        <span class="sync-pulse" aria-hidden="true"></span>
                                        <span id="sync-status-text">{{ $resolvedSyncState['status_label'] }}</span>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" id="run-sync-btn" class="btn-primary btn-sm"
                                        aria-label="Sync all documentation"
                                        @disabled($syncIsRunning)>{{ ($syncIsRunning && empty($resolvedSyncState['product_slug'])) ? 'Syncing...' : 'Sync all' }}</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div id="sync-live-status" class="visually-hidden" role="status" aria-live="polite"></div>
            </div>

            <div tabindex="0" role="region" aria-labelledby="products-table-caption" class="table-wrap responsive-table-wrap">
                <table id="products-table" class="products-table">
                    <caption id="products-table-caption" class="visually-hidden">Added documentation products with individual sync and delete actions</caption>
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">Slug</th>
                            <th scope="col">Documents</th>
                            <th scope="col">Last sync</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody id="products-table-body">
                        @forelse($products as $product)
                            @php
                                $canSync = !empty($product->docs_sitemap_url) && !empty($product->docs_base_url);
                                $rowSyncing = $syncIsRunning && (($resolvedSyncState['current_product_slug'] ?? null) === $product->slug || ($resolvedSyncState['product_slug'] ?? null) === $product->slug);
                            @endphp
                            <tr data-product-row="{{ $product->slug }}">
                                <th scope="row">{{ $product->name }}</th>
                                <td><code>{{ $product->slug }}</code></td>
                                <td data-cell="documents">{{ $product->documents_count }}</td>
                                <td data-cell="last-sync">
                                    <span class="sync-time-nowrap">{{ $product->last_synced_at ?? 'Never' }}</span>
                                    @if ($product->last_sync_error)
                                        <br><small class="hint-error">{{ $product->last_sync_error }}</small>
                                    @endif
                                </td>
                                <td data-cell="action">
                                    <div class="row-actions">
                                        <button type="button"
                                            class="btn-primary btn-sm sync-product-btn"
                                            data-sync-product="{{ $product->slug }}"
                                            data-product-name="{{ $product->name }}"
                                            data-can-sync="{{ $canSync ? '1' : '0' }}"
                                            aria-label="Sync {{ $product->name }}"
                                            @disabled($syncIsRunning || !$canSync)>{{ $rowSyncing ? 'Syncing...' : 'Sync' }}</button>
                                        <button type="button"
                                            class="btn-danger btn-sm delete-product-btn"
                                            data-delete-url="{{ route('ai-support.admin.products.delete', $product) }}"
                                            data-product-id="{{ $product->id }}"
                                            data-product-slug="{{ $product->slug }}"
                                            data-product-name="{{ $product->name }}"
                                            data-documents-count="{{ $product->documents_count }}"
                                            aria-label="Delete {{ $product->name }}"
                                            @disabled($syncIsRunning)>Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="hint">No products configured yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <dialog id="delete-product-dialog" class="api-dialog confirm-dialog" closedby="any" aria-labelledby="delete-dialog-title">
        <div class="dialog-head">
            <h1 id="delete-dialog-title" class="dialog-title">Delete product?</h1>
            <form method="dialog" class="dialog-close-form">
                <button type="submit" value="cancel" class="dialog-close-btn" aria-label="Close confirmation">&times;</button>
            </form>
        </div>
        <div class="dialog-body">
            <p id="delete-dialog-message" class="hint">This will remove the product and all of its synced documentation pages.</p>
            <form method="dialog" class="dialog-actions">
                <button type="submit" value="cancel" class="btn-secondary btn-sm" autofocus>Cancel</button>
                <button type="submit" value="delete" class="btn-danger-solid btn-sm">Delete</button>
            </form>
        </div>
    </dialog>

    <dialog id="api-example-dialog" class="api-dialog" closedby="any" aria-labelledby="api-example-title">
        <div class="dialog-head">
            <h3 id="api-example-title" class="dialog-title">API Usage Example</h3>
            <form method="dialog" class="dialog-close-form">
                <button type="submit" class="dialog-close-btn" aria-label="Close modal" autofocus>&times;</button>
            </form>
        </div>
        <div class="dialog-body">
            <p class="hint">Send a <code>POST</code> request from your Next.js backend, frontend route, or mobile app to the endpoint below using a configured product slug.</p>
            <div class="code-box">
                <div class="code-box-head">
                    <span>cURL</span>
                    <span class="copy-wrap">
                        <button type="button" class="btn-copy" id="copy-curl-btn" command="--copy" commandfor="api-curl-code" aria-label="Copy cURL command">
                            <svg class="icon-copy" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                            <svg class="icon-check" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Copy</span>
                        </button>
                        <span class="copy-tip" role="status"></span>
                    </span>
                </div>
                <pre tabindex="0"><code id="api-curl-code">{{ $curlExample }}</code></pre>
            </div>
            <p class="hint">Include the returned <code>conversation_id</code> in follow-up requests to preserve conversation history.</p>
        </div>
    </dialog>

    <script>
        (function () {
            const tabButtons = document.querySelectorAll('.tab-btn[role="tab"]');
            const panels = {
                settings: document.getElementById('panel-settings'),
                products: document.getElementById('panel-products'),
            };
            const crumbSection = document.getElementById('crumb-section');

            function activateTab(name) {
                tabButtons.forEach((btn) => {
                    const active = btn.dataset.tab === name;
                    btn.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                Object.entries(panels).forEach(([key, panel]) => {
                    if (panel) panel.hidden = key !== name;
                });
                if (crumbSection) {
                    crumbSection.textContent = name === 'products' ? 'Products' : 'Settings';
                }
                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', name);
                    window.history.replaceState({}, '', url);
                } catch {}
            }

            tabButtons.forEach((btn) => {
                btn.addEventListener('click', () => activateTab(btn.dataset.tab));
            });

            // Sync status pills with switch inputs + enforce Enable AI support dependency
            function syncSwitchPill(sw) {
                const pill = document.querySelector('[data-pill-for="' + sw.id + '"]');
                if (!pill) return;
                const on = sw.checked && !sw.disabled;
                pill.dataset.enabled = on ? 'true' : 'false';
                pill.textContent = on ? (sw.dataset.onLabel || 'Enabled') : (sw.dataset.offLabel || 'Disabled');
            }

            const masterSwitch = document.getElementById('setting-enabled');
            const dependentControls = [
                {
                    sw: document.getElementById('setting-widget-enabled'),
                    row: document.getElementById('row-widget-enabled'),
                    note: document.getElementById('setting-widget-dep-note'),
                },
                {
                    sw: document.getElementById('setting-api-enabled'),
                    row: document.getElementById('row-api-enabled'),
                    note: document.getElementById('setting-api-dep-note'),
                },
            ];

            function syncMasterDependency() {
                if (!masterSwitch) return;
                const active = masterSwitch.checked;
                dependentControls.forEach(({ sw, row, note }) => {
                    if (!sw) return;
                    if (!active) {
                        sw.checked = false;
                    }
                    sw.disabled = !active;
                    if (row) row.dataset.locked = active ? 'false' : 'true';
                    if (note) note.hidden = active;
                    syncSwitchPill(sw);
                });
            }

            document.querySelectorAll('.mk-switch[id]').forEach((sw) => {
                sw.addEventListener('change', () => {
                    syncSwitchPill(sw);
                    if (sw === masterSwitch) {
                        syncMasterDependency();
                    }
                });
            });
            syncMasterDependency();

            // Fallback for modal open & light dismiss when native Invoker Commands or closedby are absent
            const apiDialog = document.getElementById('api-example-dialog');
            const openApiModalBtn = document.getElementById('open-api-modal-btn');
            if (apiDialog && openApiModalBtn && !('commandForElement' in HTMLButtonElement.prototype)) {
                openApiModalBtn.addEventListener('click', () => apiDialog.showModal());
            }
            if (!('closedBy' in HTMLDialogElement.prototype)) {
                const isOutside = (e, dlg) => {
                    const r = dlg.getBoundingClientRect();
                    return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
                };
                document.querySelectorAll('dialog[closedby="any"]').forEach((dlg) => {
                    let pressedOutside = false;
                    dlg.addEventListener('pointerdown', (e) => { pressedOutside = isOutside(e, dlg); });
                    dlg.addEventListener('pointerup', (e) => { if (pressedOutside && isOutside(e, dlg)) dlg.close(); });
                });
            }

            // Copy cURL button with Invoker Commands + fallback + live-region feedback
            let lastCopyAnnouncement = '';
            const copyTimers = new WeakMap();

            function reportCopy(button, ok) {
                const tip = button.nextElementSibling;
                if (!tip) return;
                clearTimeout(copyTimers.get(button));
                button.removeAttribute('data-copied');
                button.removeAttribute('data-failed');
                let message = ok ? 'Copied' : 'Copy failed';
                if (message === lastCopyAnnouncement) message += '\u00A0';
                lastCopyAnnouncement = message;
                tip.textContent = '';
                void button.offsetWidth;
                button.setAttribute(ok ? 'data-copied' : 'data-failed', '');
                requestAnimationFrame(() => { tip.textContent = message; });
                copyTimers.set(button, setTimeout(() => {
                    button.removeAttribute('data-copied');
                    button.removeAttribute('data-failed');
                    tip.textContent = '';
                }, 2000));
            }

            function legacyCopy(text) {
                const prev = document.activeElement;
                const field = Object.assign(document.createElement('textarea'), { value: text });
                field.setAttribute('readonly', '');
                field.style.cssText = 'position:fixed;inset-block-start:0;opacity:0';
                (apiDialog && apiDialog.open ? apiDialog : document.body).append(field);
                field.select();
                try { return typeof document.execCommand === 'function' && document.execCommand('copy'); }
                catch { return false; }
                finally { field.remove(); prev?.focus({ preventScroll: true }); }
            }

            async function copyFromTarget(button, target) {
                const text = (target.innerText || target.textContent || '').trim();
                if (!text) return;
                try {
                    await navigator.clipboard.writeText(text);
                    reportCopy(button, true);
                } catch {
                    reportCopy(button, legacyCopy(text));
                }
            }

            document.addEventListener('command', (event) => {
                if (event.command === '--copy' && event.source && event.target) {
                    copyFromTarget(event.source, event.target);
                }
            }, true);
            if (!('CommandEvent' in window)) {
                document.addEventListener('click', (event) => {
                    if (event.defaultPrevented) return;
                    const button = event.target.closest('button[command="--copy"]');
                    if (!button) return;
                    const target = document.getElementById(button.getAttribute('commandfor') || '');
                    if (target) copyFromTarget(button, target);
                });
            }

            // Toggle API key visibility
            const apiKeyInput = document.getElementById('setting-api-key');
            const toggleApiKeyBtn = document.getElementById('toggle-api-key');
            if (apiKeyInput && toggleApiKeyBtn) {
                toggleApiKeyBtn.addEventListener('click', () => {
                    const show = apiKeyInput.type === 'password';
                    apiKeyInput.type = show ? 'text' : 'password';
                    toggleApiKeyBtn.textContent = show ? 'Hide' : 'Show';
                    toggleApiKeyBtn.setAttribute('aria-pressed', show ? 'true' : 'false');
                    toggleApiKeyBtn.setAttribute('aria-label', show ? 'Hide API key' : 'Show API key');
                });
            }

            // Sync color picker, hex input, title, and launcher display mode with Light & Dark previews
            const colorPicker = document.getElementById('setting-color-picker');
            const colorText = document.getElementById('setting-primary-color');
            const widgetTitleInput = document.getElementById('setting-widget-title');
            const widgetShowLabelSwitch = document.getElementById('setting-widget-show-label');
            const launcherPreviewWrap = document.getElementById('launcher-preview-wrap');

            function syncLauncherPreview() {
                if (!launcherPreviewWrap) return;
                const hex = colorText ? colorText.value.trim() : '';
                if (/^#[0-9A-Fa-f]{6}$/.test(hex)) {
                    launcherPreviewWrap.style.setProperty('--preview-color', hex);
                }
                if (widgetShowLabelSwitch) {
                    launcherPreviewWrap.dataset.launcher = widgetShowLabelSwitch.checked ? 'icon-text' : 'icon';
                }
                if (widgetTitleInput) {
                    const labelText = widgetTitleInput.value.trim() || 'Support';
                    launcherPreviewWrap.querySelectorAll('.preview-toggle-label').forEach((el) => {
                        el.textContent = labelText;
                    });
                }
            }

            if (colorPicker && colorText) {
                colorPicker.addEventListener('input', () => {
                    colorText.value = colorPicker.value;
                    syncLauncherPreview();
                });
                colorText.addEventListener('input', () => {
                    if (/^#[0-9A-Fa-f]{6}$/.test(colorText.value.trim())) {
                        colorPicker.value = colorText.value.trim();
                    }
                    syncLauncherPreview();
                });
            }
            if (widgetTitleInput) {
                widgetTitleInput.addEventListener('input', syncLauncherPreview);
            }
            if (widgetShowLabelSwitch) {
                widgetShowLabelSwitch.addEventListener('change', syncLauncherPreview);
            }
            syncLauncherPreview();

            // Dynamic Gemini models fetching
            const modelSelect = document.getElementById('setting-model');
            const refreshModelsBtn = document.getElementById('refresh-models-btn');
            const modelStatus = document.getElementById('model-status');
            const providerSelect = document.getElementById('setting-provider');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const modelsUrl = @json(route('ai-support.admin.models'));
            const hasSavedApiKey = @json($hasApiKey);

            function setModelStatus(message, isError = false) {
                if (!modelStatus) return;
                modelStatus.textContent = message;
                modelStatus.classList.toggle('hint-error', isError);
            }

            async function loadGeminiModels(manualTrigger) {
                if (!modelSelect || !refreshModelsBtn) return;
                const typedKey = apiKeyInput ? apiKeyInput.value.trim() : '';
                if (!typedKey && !hasSavedApiKey) {
                    if (manualTrigger) {
                        setModelStatus('Please enter a Gemini API key first to load models.', true);
                        apiKeyInput?.focus();
                    }
                    return;
                }

                const selectedValue = modelSelect.value;
                refreshModelsBtn.disabled = true;
                setModelStatus('Loading available Gemini models...');

                try {
                    const response = await fetch(modelsUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            provider: providerSelect ? providerSelect.value : 'gemini',
                            api_key: typedKey || null,
                        }),
                    });
                    const payload = await response.json();
                    if (!response.ok || !payload.ok) {
                        throw new Error(payload.message || 'Unable to load Gemini models.');
                    }

                    const models = Array.isArray(payload.models) ? payload.models : [];
                    if (!models.length) {
                        throw new Error('No generateContent Gemini models were returned for this API key.');
                    }

                    const options = models.map((item) => {
                        const opt = document.createElement('option');
                        opt.value = item.id;
                        opt.textContent = item.name && item.name !== item.id
                            ? item.id + ' — ' + item.name
                            : item.id;
                        return opt;
                    });

                    const hasSelected = models.some((item) => item.id === selectedValue);
                    if (selectedValue && !hasSelected) {
                        const preserved = document.createElement('option');
                        preserved.value = selectedValue;
                        preserved.textContent = selectedValue + ' (saved)';
                        options.unshift(preserved);
                    }

                    modelSelect.replaceChildren(...options);
                    if (selectedValue) {
                        modelSelect.value = selectedValue;
                    }
                    setModelStatus('Loaded ' + models.length + ' available Gemini models.');
                } catch (err) {
                    setModelStatus(err.message || 'Failed to fetch Gemini models.', true);
                } finally {
                    refreshModelsBtn.disabled = false;
                }
            }

            if (refreshModelsBtn) {
                refreshModelsBtn.addEventListener('click', () => loadGeminiModels(true));
            }
            if (hasSavedApiKey) {
                loadGeminiModels(false);
            }

            // Documentation sync & product delete actions (general Sync all + per-product Sync & Delete)
            const syncCommandText = document.getElementById('sync-command-text');
            const runSyncBtn = document.getElementById('run-sync-btn');
            const syncStatusPill = document.getElementById('sync-status-pill');
            const syncStatusText = document.getElementById('sync-status-text');
            const syncDetailMessage = document.getElementById('sync-detail-message');
            const syncProgressWrap = document.getElementById('sync-progress-wrap');
            const syncProgressLabel = document.getElementById('sync-progress-label');
            const syncProgressPct = document.getElementById('sync-progress-pct');
            const syncProgressBar = document.getElementById('sync-progress-bar');
            const syncTimestamps = document.getElementById('sync-timestamps');
            const syncErrorBox = document.getElementById('sync-error-box');
            const syncLiveStatus = document.getElementById('sync-live-status');
            const productsTableBody = document.getElementById('products-table-body');
            const ajaxStatusBanner = document.getElementById('ajax-status-banner');
            const deleteDialog = document.getElementById('delete-product-dialog');
            const deleteDialogMessage = document.getElementById('delete-dialog-message');

            const syncRunUrl = @json(route('ai-support.admin.sync.run'));
            const syncExecuteUrl = @json(route('ai-support.admin.sync.execute'));
            const syncStatusUrl = @json(route('ai-support.admin.sync.status'));
            const deleteProductUrlTemplate = @json(route('ai-support.admin.products.delete', ['product' => '__PRODUCT_ID__']));
            const initialSyncState = @json($resolvedSyncState);

            let syncPollTimer = null;
            let syncPollBusy = false;
            let syncStartBusy = false;
            let activeInlineRunId = null;
            let pendingSince = null;
            let pendingRunId = null;
            let pendingDeleteBtn = null;
            let latestSyncState = initialSyncState || { status: 'idle' };
            let sawActiveSync = isActiveSyncState(latestSyncState);

            function showAjaxBanner(message, isError = false) {
                if (!ajaxStatusBanner) return;
                ajaxStatusBanner.textContent = message || '';
                ajaxStatusBanner.className = 'banner ' + (isError ? 'banner-error' : 'banner-success');
                ajaxStatusBanner.setAttribute('role', isError ? 'alert' : 'status');
                ajaxStatusBanner.hidden = !message;
            }

            function buildDeleteUrl(productId) {
                return deleteProductUrlTemplate.replace('__PRODUCT_ID__', encodeURIComponent(String(productId ?? '')));
            }

            function formatCommandLabel(slug) {
                return slug ? 'php artisan ai-support:sync ' + slug : 'php artisan ai-support:sync';
            }

            function formatTimestamp(value) {
                if (!value) return '';
                const text = String(value).trim();
                const match = text.match(/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2}:\d{2})/);
                return match ? match[1] + ' ' + match[2] : text;
            }

            function isActiveSyncState(state) {
                if (!state || typeof state !== 'object') return false;
                const status = state.status || 'idle';
                return (status === 'pending' || status === 'in_progress') && Boolean(state.run_id || state._optimistic);
            }

            function statusLabelFor(status) {
                switch (status) {
                    case 'pending': return 'Pending';
                    case 'in_progress': return 'In Progress';
                    case 'completed': return 'Completed / Synced';
                    case 'failed': return 'Failed';
                    default: return 'Not synced';
                }
            }

            function createRowActions(product, state, active) {
                const wrap = document.createElement('div');
                wrap.className = 'row-actions';

                const canSync = product.can_sync !== false;
                const syncBtn = document.createElement('button');
                syncBtn.type = 'button';
                syncBtn.className = 'btn-primary btn-sm sync-product-btn';
                syncBtn.dataset.syncProduct = product.slug || '';
                syncBtn.dataset.productName = product.name || product.slug || '';
                syncBtn.dataset.canSync = canSync ? '1' : '0';
                syncBtn.setAttribute('aria-label', 'Sync ' + (product.name || product.slug || 'documentation'));
                const rowSyncing = active && ((state?.current_product_slug === product.slug) || (state?.product_slug === product.slug));
                syncBtn.disabled = active || !canSync;
                syncBtn.textContent = rowSyncing ? 'Syncing...' : 'Sync';

                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'btn-danger btn-sm delete-product-btn';
                delBtn.dataset.deleteUrl = buildDeleteUrl(product.id);
                delBtn.dataset.productId = String(product.id ?? '');
                delBtn.dataset.productSlug = product.slug || '';
                delBtn.dataset.productName = product.name || product.slug || '';
                delBtn.dataset.documentsCount = String(product.documents_count ?? 0);
                delBtn.setAttribute('aria-label', 'Delete ' + (product.name || product.slug || 'product'));
                delBtn.disabled = active;
                delBtn.textContent = 'Delete';

                wrap.append(syncBtn, delBtn);
                return wrap;
            }

            function buildProductRow(product, state, active) {
                const tr = document.createElement('tr');
                tr.dataset.productRow = product.slug || '';

                const th = document.createElement('th');
                th.scope = 'row';
                th.textContent = product.name || '';
                tr.appendChild(th);

                const tdSlug = document.createElement('td');
                const code = document.createElement('code');
                code.textContent = product.slug || '';
                tdSlug.appendChild(code);
                tr.appendChild(tdSlug);

                const tdDocs = document.createElement('td');
                tdDocs.dataset.cell = 'documents';
                tdDocs.textContent = String(product.documents_count ?? 0);
                tr.appendChild(tdDocs);

                const tdSync = document.createElement('td');
                tdSync.dataset.cell = 'last-sync';
                const timeSpan = document.createElement('span');
                timeSpan.className = 'sync-time-nowrap';
                timeSpan.textContent = product.last_synced_at || 'Never';
                tdSync.appendChild(timeSpan);
                if (product.last_sync_error) {
                    tdSync.appendChild(document.createElement('br'));
                    const small = document.createElement('small');
                    small.className = 'hint-error';
                    small.textContent = product.last_sync_error;
                    tdSync.appendChild(small);
                }
                tr.appendChild(tdSync);

                const tdAction = document.createElement('td');
                tdAction.dataset.cell = 'action';
                tdAction.appendChild(createRowActions(product, state, active));
                tr.appendChild(tdAction);

                return tr;
            }

            function updateExistingRow(tr, product, state, active) {
                const tdDocs = tr.querySelector('[data-cell="documents"]');
                if (tdDocs) {
                    tdDocs.textContent = String(product.documents_count ?? 0);
                }

                const tdSync = tr.querySelector('[data-cell="last-sync"]');
                if (tdSync) {
                    const timeSpan = document.createElement('span');
                    timeSpan.className = 'sync-time-nowrap';
                    timeSpan.textContent = product.last_synced_at || 'Never';
                    const nodes = [timeSpan];
                    if (product.last_sync_error) {
                        nodes.push(document.createElement('br'));
                        const small = document.createElement('small');
                        small.className = 'hint-error';
                        small.textContent = product.last_sync_error;
                        nodes.push(small);
                    }
                    tdSync.replaceChildren(...nodes);
                }

                const canSync = product.can_sync !== false;
                const syncBtn = tr.querySelector('.sync-product-btn');
                if (syncBtn) {
                    syncBtn.dataset.canSync = canSync ? '1' : '0';
                    const rowSyncing = active && ((state?.current_product_slug === product.slug) || (state?.product_slug === product.slug));
                    syncBtn.disabled = active || !canSync;
                    syncBtn.textContent = rowSyncing ? 'Syncing...' : 'Sync';
                }

                const delBtn = tr.querySelector('.delete-product-btn');
                if (delBtn) {
                    delBtn.dataset.documentsCount = String(product.documents_count ?? 0);
                    delBtn.disabled = active;
                }
            }

            function renderProductsRows(products, state, active) {
                if (!productsTableBody || !Array.isArray(products)) return;
                if (!products.length) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = 5;
                    td.className = 'hint';
                    td.textContent = 'No products configured yet.';
                    tr.appendChild(td);
                    productsTableBody.replaceChildren(tr);
                    return;
                }

                const existingRows = Array.from(productsTableBody.querySelectorAll('tr[data-product-row]'));
                const sameShape = existingRows.length === products.length
                    && existingRows.every((tr, idx) => tr.dataset.productRow === products[idx].slug);

                if (sameShape) {
                    existingRows.forEach((tr, idx) => updateExistingRow(tr, products[idx], state, active));
                    return;
                }

                productsTableBody.replaceChildren(...products.map((product) => buildProductRow(product, state, active)));
            }

            function syncRowButtonsWithoutProducts(state, active) {
                if (!productsTableBody) return;
                productsTableBody.querySelectorAll('tr[data-product-row]').forEach((tr) => {
                    const slug = tr.dataset.productRow || '';
                    const syncBtn = tr.querySelector('.sync-product-btn');
                    const delBtn = tr.querySelector('.delete-product-btn');
                    const canSync = syncBtn ? syncBtn.dataset.canSync !== '0' : true;
                    const isCurrent = active && (state?.current_product_slug === slug || state?.product_slug === slug);

                    if (syncBtn) {
                        syncBtn.disabled = active || !canSync;
                        syncBtn.textContent = isCurrent ? 'Syncing...' : 'Sync';
                    }
                    if (delBtn) {
                        delBtn.disabled = active;
                    }
                });
            }

            function stopSyncPolling() {
                if (syncPollTimer !== null) {
                    clearInterval(syncPollTimer);
                    syncPollTimer = null;
                }
            }

            function renderSyncTimestampLine(state) {
                if (!syncTimestamps) return;
                if (state.completed_at) {
                    const span = document.createElement('span');
                    span.className = 'sync-time-nowrap';
                    span.textContent = formatTimestamp(state.completed_at);
                    syncTimestamps.replaceChildren(document.createTextNode('Last completed: '), span);
                } else if (state.started_at) {
                    const span = document.createElement('span');
                    span.className = 'sync-time-nowrap';
                    span.textContent = formatTimestamp(state.started_at);
                    syncTimestamps.replaceChildren(document.createTextNode('Started: '), span);
                } else if (isActiveSyncState(state)) {
                    syncTimestamps.textContent = 'Starting sync...';
                } else {
                    syncTimestamps.textContent = 'Ready to run from admin panel';
                }
            }

            function applySyncState(state, products) {
                if (!state || typeof state !== 'object') return;

                const status = state.status || 'idle';
                const statusLabel = state.status_label || statusLabelFor(status);
                const isActive = isActiveSyncState(state);
                const wasActive = isActiveSyncState(latestSyncState);

                if (isActive) {
                    sawActiveSync = true;
                }

                if (syncCommandText && state.command) {
                    syncCommandText.textContent = state.command;
                }
                if (syncStatusPill) {
                    syncStatusPill.dataset.syncStatus = status;
                }
                if (syncStatusText) {
                    syncStatusText.textContent = statusLabel;
                }
                if (syncDetailMessage) {
                    syncDetailMessage.textContent = state.message || '';
                }

                renderSyncTimestampLine(state);

                if (syncErrorBox) {
                    const errText = state.error || '';
                    syncErrorBox.textContent = errText;
                    syncErrorBox.hidden = !errText;
                }

                const total = Number(state.total || 0);
                const processed = Number(state.processed || 0);
                const percent = Number(state.percent || 0);

                if (syncProgressWrap && syncProgressBar && syncProgressLabel && syncProgressPct) {
                    const showProgress = isActive || (sawActiveSync && status === 'completed' && total > 0);
                    syncProgressWrap.hidden = !showProgress;

                    if (total > 0) {
                        const effectiveProcessed = status === 'completed' ? total : Math.min(processed, total);
                        const effectivePct = status === 'completed' ? 100 : percent;
                        syncProgressBar.setAttribute('max', String(total));
                        syncProgressBar.setAttribute('value', String(effectiveProcessed));
                        syncProgressLabel.textContent = effectiveProcessed + ' / ' + total + ' pages';
                        syncProgressPct.textContent = effectivePct + '%';
                    } else {
                        syncProgressBar.removeAttribute('value');
                        syncProgressBar.removeAttribute('max');
                        syncProgressLabel.textContent = status === 'pending'
                            ? 'Queued to start...'
                            : 'Discovering sitemap URLs...';
                        syncProgressPct.textContent = '';
                    }
                }

                if (runSyncBtn) {
                    runSyncBtn.disabled = isActive;
                    runSyncBtn.textContent = (isActive && !state.product_slug) ? 'Syncing...' : 'Sync all';
                }

                if (products) {
                    renderProductsRows(products, state, isActive);
                } else {
                    syncRowButtonsWithoutProducts(state, isActive);
                }

                if (wasActive && !isActive && syncLiveStatus) {
                    syncLiveStatus.textContent = statusLabel + (state.message ? ': ' + state.message : '');
                }

                latestSyncState = state;
                if (!isActive) {
                    stopSyncPolling();
                    pendingSince = null;
                    pendingRunId = null;
                }
            }

            async function driveInlineSyncSteps(runId, slug) {
                if (!runId || activeInlineRunId === runId) return;
                activeInlineRunId = runId;
                stopSyncPolling();

                try {
                    while (activeInlineRunId === runId) {
                        const response = await fetch(syncExecuteUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                run_id: runId,
                                product: slug || null,
                            }),
                        });

                        let execPayload = null;
                        try {
                            execPayload = await response.json();
                        } catch {
                            execPayload = null;
                        }

                        if (!response.ok || !execPayload || !execPayload.ok || !execPayload.state) {
                            await pollSyncStatus();
                            if (!isActiveSyncState(latestSyncState)) {
                                break;
                            }
                            throw new Error((execPayload && execPayload.message) || 'Sync step failed.');
                        }

                        applySyncState(execPayload.state, execPayload.products);

                        if (!isActiveSyncState(execPayload.state)) {
                            break;
                        }

                        if (execPayload.state.runner === 'cli') {
                            startSyncPolling(runId, slug);
                            break;
                        }
                    }
                } catch (err) {
                    await pollSyncStatus();
                    if (isActiveSyncState(latestSyncState)) {
                        applySyncState({
                            ...latestSyncState,
                            status: 'failed',
                            status_label: 'Failed',
                            message: err.message || 'Failed while syncing documentation.',
                            error: err.message || 'Failed while syncing documentation.',
                        });
                    }
                } finally {
                    if (activeInlineRunId === runId) {
                        activeInlineRunId = null;
                    }
                }
            }

            async function pollSyncStatus() {
                if (syncPollBusy) return;
                syncPollBusy = true;
                try {
                    const response = await fetch(syncStatusUrl, {
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store',
                    });
                    if (!response.ok) return;
                    const payload = await response.json();
                    if (payload && payload.ok && payload.state) {
                        applySyncState(payload.state, payload.products);

                        const needsResume = (
                            payload.state.status === 'pending'
                            || (payload.state.status === 'in_progress' && payload.state.runner === 'web')
                        ) && payload.state.run_id && activeInlineRunId !== payload.state.run_id;

                        if (needsResume) {
                            const stateStamp = String(payload.state.run_id) + ':' + String(payload.state.updated_at || '');
                            const stallThreshold = payload.state.status === 'pending' ? 2000 : 8000;
                            if (pendingRunId !== stateStamp) {
                                pendingRunId = stateStamp;
                                pendingSince = Date.now();
                            } else if (pendingSince && (Date.now() - pendingSince) >= stallThreshold) {
                                driveInlineSyncSteps(payload.state.run_id, payload.state.product_slug || null);
                            }
                        } else {
                            pendingSince = null;
                            pendingRunId = null;
                        }
                    }
                } catch {
                    // Keep polling silently while transient network blips settle.
                } finally {
                    syncPollBusy = false;
                }
            }

            function startSyncPolling(runId = null, slug = null) {
                if (runId) {
                    pendingRunId = runId;
                    pendingSince = Date.now();
                }
                if (syncPollTimer !== null) return;
                syncPollTimer = setInterval(pollSyncStatus, 1000);
            }

            async function startSync(slug = '') {
                if (syncStartBusy || isActiveSyncState(latestSyncState)) return;
                syncStartBusy = true;
                stopSyncPolling();
                activeInlineRunId = null;

                const cleanSlug = String(slug || '').trim();
                sawActiveSync = true;
                applySyncState({
                    _optimistic: true,
                    run_id: null,
                    command: formatCommandLabel(cleanSlug),
                    product_slug: cleanSlug || null,
                    current_product_slug: cleanSlug || null,
                    status: 'pending',
                    status_label: 'Pending',
                    total: 0,
                    processed: 0,
                    percent: 0,
                    message: 'Queuing documentation sync...',
                    error: null,
                    started_at: null,
                    completed_at: null,
                });

                try {
                    const response = await fetch(syncRunUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ product: cleanSlug || null }),
                    });
                    const payload = await response.json();
                    if (!response.ok || !payload.ok) {
                        throw new Error((payload && payload.message) || 'Failed to start documentation sync.');
                    }

                    applySyncState(payload.state, payload.products);

                    if (isActiveSyncState(payload.state) && payload.state.run_id) {
                        if (payload.execution_mode === 'cli') {
                            startSyncPolling(payload.state.run_id, payload.state.product_slug || null);
                        } else {
                            driveInlineSyncSteps(payload.state.run_id, payload.state.product_slug || null);
                        }
                    }
                } catch (err) {
                    applySyncState({
                        command: formatCommandLabel(cleanSlug),
                        product_slug: cleanSlug || null,
                        status: 'failed',
                        status_label: 'Failed',
                        total: 0,
                        processed: 0,
                        percent: 0,
                        message: err.message || 'Failed to execute sync command.',
                        error: err.message || 'Failed to execute sync command.',
                    });
                } finally {
                    syncStartBusy = false;
                }
            }

            async function performProductDelete(btn) {
                if (!btn || btn.disabled) return;
                const deleteUrl = btn.dataset.deleteUrl || buildDeleteUrl(btn.dataset.productId);
                if (!deleteUrl) return;

                const row = btn.closest('tr');
                const syncBtn = row ? row.querySelector('.sync-product-btn') : null;
                btn.disabled = true;
                btn.textContent = 'Deleting...';
                if (syncBtn) syncBtn.disabled = true;

                try {
                    const response = await fetch(deleteUrl, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });
                    const payload = await response.json();
                    if (!response.ok || !payload.ok) {
                        throw new Error((payload && payload.message) || 'Failed to delete product.');
                    }

                    if (payload.state) {
                        sawActiveSync = false;
                        applySyncState(payload.state, payload.products);
                    } else if (payload.products) {
                        renderProductsRows(payload.products, latestSyncState, isActiveSyncState(latestSyncState));
                    }

                    const msg = payload.message || 'Product deleted.';
                    showAjaxBanner(msg, false);
                    if (syncLiveStatus) syncLiveStatus.textContent = msg;
                } catch (err) {
                    btn.disabled = false;
                    btn.textContent = 'Delete';
                    if (syncBtn) syncBtn.disabled = syncBtn.dataset.canSync === '0' || isActiveSyncState(latestSyncState);
                    const msg = err.message || 'Failed to delete product.';
                    showAjaxBanner(msg, true);
                    if (syncLiveStatus) syncLiveStatus.textContent = msg;
                }
            }

            if (deleteDialog) {
                deleteDialog.addEventListener('close', () => {
                    const choice = deleteDialog.returnValue;
                    deleteDialog.returnValue = '';
                    const targetBtn = pendingDeleteBtn;
                    pendingDeleteBtn = null;
                    if (choice === 'delete' && targetBtn) {
                        performProductDelete(targetBtn);
                    }
                });
            }

            if (runSyncBtn) {
                runSyncBtn.addEventListener('click', () => startSync(''));
            }

            if (productsTableBody) {
                productsTableBody.addEventListener('click', (event) => {
                    const syncBtn = event.target.closest('.sync-product-btn');
                    if (syncBtn && !syncBtn.disabled) {
                        startSync(syncBtn.dataset.syncProduct || '');
                        return;
                    }

                    const delBtn = event.target.closest('.delete-product-btn');
                    if (!delBtn || delBtn.disabled) return;

                    if (deleteDialog && typeof deleteDialog.showModal === 'function') {
                        pendingDeleteBtn = delBtn;
                        if (deleteDialogMessage) {
                            const name = delBtn.dataset.productName || delBtn.dataset.productSlug || 'this product';
                            const docs = Number(delBtn.dataset.documentsCount || 0);
                            deleteDialogMessage.textContent = 'Delete "' + name + '" and remove ' + docs + ' synced documentation page(s)? This cannot be undone.';
                        }
                        deleteDialog.showModal();
                    } else {
                        performProductDelete(delBtn);
                    }
                });
            }

            if (sawActiveSync) {
                startSyncPolling(latestSyncState.run_id || null, latestSyncState.product_slug || null);
                pollSyncStatus();
            }

            // Prevent duplicate settings form submissions
            const settingsForm = document.getElementById('ai-settings-form');
            const saveSettingsBtn = document.getElementById('save-settings-btn');
            if (settingsForm && saveSettingsBtn) {
                settingsForm.addEventListener('submit', () => {
                    saveSettingsBtn.disabled = true;
                    saveSettingsBtn.textContent = 'Saving...';
                });
            }
        })();
    </script>
</body>

</html>
