@php
    $scopeSelector = $scope ?? '#mk-ai-support';
@endphp
{{ $scopeSelector }} {
    /* Structural & spacing defaults (Classic Clean) */
    --mk-panel-w: 360px;
    --mk-panel-h: 480px;
    --mk-panel-radius: 14px;
    --mk-head-pad: 10px 12px 10px 14px;
    --mk-head-border-w: 1px;
    --mk-head-icon-pad: 0;
    --mk-head-icon-radius: 0;
    --mk-messages-pad: 12px;
    --mk-messages-gap: 8px;
    --mk-msg-pad: 9px 13px;
    --mk-msg-radius: 12px;
    --mk-assistant-tail-radius: 4px;
    --mk-user-tail-radius: 4px;
    --mk-msg-max-w: 85%;
    --mk-assistant-accent-w: 1px;
    --mk-loading-pad: 10px 14px;
    --mk-footer-pad: 10px;
    --mk-footer-gap: 6px;
    --mk-input-radius: 8px;
    --mk-input-pad: 10px;
    --mk-send-radius: 8px;
    --mk-send-pad: 0 14px;
    --mk-link-radius: 8px;

    /* Light palette defaults (Classic Clean) */
    --mk-panel-bg-light: #ffffff;
    --mk-panel-border-light: #dde2e8;
    --mk-canvas-bg-light: #ffffff;
    --mk-text-light: #1e293b;
    --mk-text-muted-light: #64748b;
    --mk-head-bg-light: var(--mk-ai-color);
    --mk-head-text-light: var(--mk-on-brand, #ffffff);
    --mk-head-border-light: transparent;
    --mk-head-top-accent-light: none;
    --mk-head-btn-hover-light: rgba(255, 255, 255, 0.18);
    --mk-head-icon-bg-light: transparent;
    --mk-head-icon-color-light: var(--mk-on-brand, #ffffff);
    --mk-msg-bg-light: #f1f5f9;
    --mk-msg-text-light: #1e293b;
    --mk-msg-border-light: transparent;
    --mk-msg-accent-color-light: transparent;
    --mk-msg-shadow-light: none;
    --mk-user-bg-light: #e3efff;
    --mk-user-text-light: #0f172a;
    --mk-user-border-light: transparent;
    --mk-user-shadow-light: none;
    --mk-dot-color-light: #64748b;
    --mk-inline-code-bg-light: #e2e8f0;
    --mk-inline-code-text-light: #0f172a;
    --mk-code-bg-light: #0f172a;
    --mk-code-head-light: #1e293b;
    --mk-code-border-light: #1e293b;
    --mk-sources-border-light: #e2e8f0;
    --mk-link-light: #1557bd;
    --mk-link-bg-light: #eff6ff;
    --mk-link-border-light: #bfdbfe;
    --mk-link-hover-bg-light: #dbeafe;
    --mk-link-hover-border-light: #93c5fd;
    --mk-footer-bg-light: #ffffff;
    --mk-footer-border-light: #e2e8f0;
    --mk-input-bg-light: #ffffff;
    --mk-input-text-light: #1e293b;
    --mk-input-border-light: #cbd5e1;
    --mk-shadow-light: 0 10px 35px rgba(0, 0, 0, .2);
    --mk-toggle-shadow-light: 0 6px 20px rgba(15, 23, 42, .22);
    --mk-toggle-ring-light: rgba(15, 23, 42, .08);
    --mk-focus-ring-light: #1d4ed8;

    /* Dark palette defaults (Classic Clean) */
    --mk-panel-bg-dark: #111827;
    --mk-panel-border-dark: #263244;
    --mk-canvas-bg-dark: #111827;
    --mk-text-dark: #e2e8f0;
    --mk-text-muted-dark: #94a3b8;
    --mk-head-bg-dark: var(--mk-ai-color);
    --mk-head-text-dark: var(--mk-on-brand, #ffffff);
    --mk-head-border-dark: transparent;
    --mk-head-top-accent-dark: none;
    --mk-head-btn-hover-dark: rgba(255, 255, 255, 0.18);
    --mk-head-icon-bg-dark: transparent;
    --mk-head-icon-color-dark: var(--mk-on-brand, #ffffff);
    --mk-msg-bg-dark: #1e293b;
    --mk-msg-text-dark: #e2e8f0;
    --mk-msg-border-dark: transparent;
    --mk-msg-accent-color-dark: transparent;
    --mk-msg-shadow-dark: none;
    --mk-user-bg-dark: #1d3a5f;
    --mk-user-text-dark: #f1f5f9;
    --mk-user-border-dark: transparent;
    --mk-user-shadow-dark: none;
    --mk-dot-color-dark: #94a3b8;
    --mk-inline-code-bg-dark: #334155;
    --mk-inline-code-text-dark: #f1f5f9;
    --mk-code-bg-dark: #090e1a;
    --mk-code-head-dark: #162032;
    --mk-code-border-dark: #334155;
    --mk-sources-border-dark: #334155;
    --mk-link-dark: #93c5fd;
    --mk-link-bg-dark: #17253b;
    --mk-link-border-dark: #2c4b75;
    --mk-link-hover-bg-dark: #1e3557;
    --mk-link-hover-border-dark: #60a5fa;
    --mk-footer-bg-dark: #111827;
    --mk-footer-border-dark: #263244;
    --mk-input-bg-dark: #0b1220;
    --mk-input-text-dark: #f1f5f9;
    --mk-input-border-dark: #334155;
    --mk-shadow-dark: 0 12px 38px rgba(0, 0, 0, .55);
    --mk-toggle-shadow-dark: 0 8px 24px rgba(0, 0, 0, .62);
    --mk-toggle-ring-dark: rgba(255, 255, 255, .22);
    --mk-focus-ring-dark: #93c5fd;
}

@supports (color: color-mix(in oklab, red, white)) {
    {{ $scopeSelector }}[data-template="classic"],
    {{ $scopeSelector }}:not([data-template]) {
        --mk-user-bg-light: color-mix(in oklab, var(--mk-ai-color) 14%, #ffffff);
        --mk-user-bg-dark: color-mix(in oklab, var(--mk-ai-color) 28%, #0f172a);
        --mk-dot-color-light: color-mix(in oklab, var(--mk-ai-color) 65%, #475569);
        --mk-dot-color-dark: color-mix(in oklab, var(--mk-ai-color) 65%, #cbd5e1);
        --mk-link-light: color-mix(in oklab, var(--mk-ai-color) 42%, #0f172a);
        --mk-link-bg-light: color-mix(in oklab, var(--mk-ai-color) 10%, #ffffff);
        --mk-link-border-light: color-mix(in oklab, var(--mk-ai-color) 28%, #cbd5e1);
        --mk-link-hover-bg-light: color-mix(in oklab, var(--mk-ai-color) 18%, #ffffff);
        --mk-link-hover-border-light: color-mix(in oklab, var(--mk-ai-color) 45%, #94a3b8);
        --mk-link-dark: color-mix(in oklab, var(--mk-ai-color) 24%, #e0f2fe);
        --mk-link-bg-dark: color-mix(in oklab, var(--mk-ai-color) 20%, #0f172a);
        --mk-link-border-dark: color-mix(in oklab, var(--mk-ai-color) 40%, #334155);
        --mk-link-hover-bg-dark: color-mix(in oklab, var(--mk-ai-color) 30%, #0f172a);
        --mk-link-hover-border-dark: color-mix(in oklab, var(--mk-ai-color) 55%, #64748b);
    }
}

/* Template: Modern Soft */
{{ $scopeSelector }}[data-template="modern"] {
    --mk-panel-w: 380px;
    --mk-panel-h: 510px;
    --mk-panel-radius: 20px;
    --mk-head-pad: 13px 14px 13px 16px;
    --mk-messages-pad: 14px;
    --mk-messages-gap: 11px;
    --mk-msg-pad: 10px 15px;
    --mk-msg-radius: 18px;
    --mk-assistant-tail-radius: 6px;
    --mk-user-tail-radius: 6px;
    --mk-msg-max-w: 84%;
    --mk-loading-pad: 10px 16px;
    --mk-footer-pad: 11px 12px;
    --mk-footer-gap: 8px;
    --mk-input-radius: 999px;
    --mk-input-pad: 9px 15px;
    --mk-send-radius: 999px;
    --mk-send-pad: 0 18px;
    --mk-link-radius: 999px;

    --mk-panel-bg-light: #f8fafc;
    --mk-panel-border-light: #e2e8f0;
    --mk-canvas-bg-light: #f8fafc;
    --mk-msg-bg-light: #ffffff;
    --mk-msg-border-light: #e2e8f0;
    --mk-msg-accent-color-light: #e2e8f0;
    --mk-msg-shadow-light: 0 2px 8px rgba(15, 23, 42, 0.06);
    --mk-user-bg-light: var(--mk-ai-color);
    --mk-user-text-light: var(--mk-on-brand, #ffffff);
    --mk-user-shadow-light: 0 3px 10px rgba(15, 23, 42, 0.14);
    --mk-dot-color-light: #475569;
    --mk-footer-bg-light: #ffffff;
    --mk-input-bg-light: #f8fafc;
    --mk-shadow-light: 0 16px 42px rgba(15, 23, 42, .18);

    --mk-panel-bg-dark: #0d1424;
    --mk-panel-border-dark: #243044;
    --mk-canvas-bg-dark: #0d1424;
    --mk-msg-bg-dark: #182234;
    --mk-msg-border-dark: #2a374e;
    --mk-msg-accent-color-dark: #2a374e;
    --mk-msg-shadow-dark: 0 2px 10px rgba(0, 0, 0, 0.28);
    --mk-user-bg-dark: var(--mk-ai-color);
    --mk-user-text-dark: var(--mk-on-brand, #ffffff);
    --mk-user-shadow-dark: 0 4px 14px rgba(0, 0, 0, 0.32);
    --mk-dot-color-dark: #94a3b8;
    --mk-footer-bg-dark: #11192c;
    --mk-input-bg-dark: #09101d;
    --mk-shadow-dark: 0 18px 46px rgba(0, 0, 0, .58);
}

@supports (color: color-mix(in oklab, red, white)) {
    {{ $scopeSelector }}[data-template="modern"] {
        --mk-head-bg-light: linear-gradient(135deg, var(--mk-ai-color), color-mix(in oklab, var(--mk-ai-color) 76%, #0f172a));
        --mk-head-bg-dark: linear-gradient(135deg, var(--mk-ai-color), color-mix(in oklab, var(--mk-ai-color) 66%, #020617));
        --mk-user-shadow-light: 0 4px 12px color-mix(in oklab, var(--mk-ai-color) 24%, transparent);
        --mk-dot-color-light: color-mix(in oklab, var(--mk-ai-color) 65%, #334155);
        --mk-dot-color-dark: color-mix(in oklab, var(--mk-ai-color) 60%, #e2e8f0);
        --mk-link-light: color-mix(in oklab, var(--mk-ai-color) 42%, #0f172a);
        --mk-link-bg-light: color-mix(in oklab, var(--mk-ai-color) 11%, #ffffff);
        --mk-link-border-light: color-mix(in oklab, var(--mk-ai-color) 30%, #cbd5e1);
        --mk-link-hover-bg-light: color-mix(in oklab, var(--mk-ai-color) 19%, #ffffff);
        --mk-link-hover-border-light: color-mix(in oklab, var(--mk-ai-color) 48%, #94a3b8);
        --mk-link-dark: color-mix(in oklab, var(--mk-ai-color) 24%, #e0f2fe);
        --mk-link-bg-dark: color-mix(in oklab, var(--mk-ai-color) 22%, #0f172a);
        --mk-link-border-dark: color-mix(in oklab, var(--mk-ai-color) 42%, #334155);
        --mk-link-hover-bg-dark: color-mix(in oklab, var(--mk-ai-color) 32%, #0f172a);
        --mk-link-hover-border-dark: color-mix(in oklab, var(--mk-ai-color) 58%, #64748b);
    }
}

/* Template: Minimal Outline */
{{ $scopeSelector }}[data-template="minimal"] {
    --mk-panel-w: 370px;
    --mk-panel-h: 495px;
    --mk-panel-radius: 12px;
    --mk-head-pad: 12px 12px 11px 14px;
    --mk-head-icon-pad: 5px;
    --mk-head-icon-radius: 8px;
    --mk-messages-pad: 13px;
    --mk-messages-gap: 9px;
    --mk-msg-pad: 9px 13px;
    --mk-msg-radius: 10px;
    --mk-assistant-tail-radius: 10px;
    --mk-user-tail-radius: 10px;
    --mk-msg-max-w: 85%;
    --mk-loading-pad: 9px 14px;
    --mk-footer-pad: 10px 12px;
    --mk-input-radius: 8px;
    --mk-input-pad: 9px 11px;
    --mk-send-radius: 8px;
    --mk-send-pad: 0 14px;
    --mk-link-radius: 6px;

    --mk-panel-bg-light: #ffffff;
    --mk-panel-border-light: #e2e8f0;
    --mk-canvas-bg-light: #ffffff;
    --mk-head-bg-light: #ffffff;
    --mk-head-text-light: #0f172a;
    --mk-head-border-light: #e2e8f0;
    --mk-head-top-accent-light: inset 0 3px 0 var(--mk-ai-color);
    --mk-head-btn-hover-light: #f1f5f9;
    --mk-head-icon-bg-light: var(--mk-ai-color);
    --mk-head-icon-color-light: var(--mk-on-brand, #ffffff);
    --mk-msg-bg-light: #ffffff;
    --mk-msg-border-light: #e2e8f0;
    --mk-msg-accent-color-light: #e2e8f0;
    --mk-user-bg-light: #eff6ff;
    --mk-user-text-light: #0f172a;
    --mk-user-border-light: #bfdbfe;
    --mk-dot-color-light: #475569;
    --mk-link-bg-light: transparent;
    --mk-link-hover-bg-light: #f1f5f9;
    --mk-shadow-light: 0 10px 30px rgba(15, 23, 42, .12);

    --mk-panel-bg-dark: #111827;
    --mk-panel-border-dark: #273142;
    --mk-canvas-bg-dark: #111827;
    --mk-head-bg-dark: #111827;
    --mk-head-text-dark: #f1f5f9;
    --mk-head-border-dark: #273142;
    --mk-head-top-accent-dark: inset 0 3px 0 var(--mk-ai-color);
    --mk-head-btn-hover-dark: #1e293b;
    --mk-head-icon-bg-dark: var(--mk-ai-color);
    --mk-head-icon-color-dark: var(--mk-on-brand, #ffffff);
    --mk-msg-bg-dark: #161f30;
    --mk-msg-border-dark: #2b3649;
    --mk-msg-accent-color-dark: #2b3649;
    --mk-user-bg-dark: #17253b;
    --mk-user-text-dark: #f1f5f9;
    --mk-user-border-dark: #2e486f;
    --mk-dot-color-dark: #94a3b8;
    --mk-link-bg-dark: transparent;
    --mk-link-hover-bg-dark: #1e293b;
    --mk-shadow-dark: 0 12px 34px rgba(0, 0, 0, .48);
}

@supports (color: color-mix(in oklab, red, white)) {
    {{ $scopeSelector }}[data-template="minimal"] {
        --mk-user-bg-light: color-mix(in oklab, var(--mk-ai-color) 9%, #ffffff);
        --mk-user-border-light: color-mix(in oklab, var(--mk-ai-color) 32%, #cbd5e1);
        --mk-user-bg-dark: color-mix(in oklab, var(--mk-ai-color) 20%, #111827);
        --mk-user-border-dark: color-mix(in oklab, var(--mk-ai-color) 42%, #334155);
        --mk-dot-color-light: color-mix(in oklab, var(--mk-ai-color) 65%, #334155);
        --mk-dot-color-dark: color-mix(in oklab, var(--mk-ai-color) 60%, #e2e8f0);
        --mk-link-light: color-mix(in oklab, var(--mk-ai-color) 42%, #0f172a);
        --mk-link-border-light: color-mix(in oklab, var(--mk-ai-color) 34%, #cbd5e1);
        --mk-link-hover-bg-light: color-mix(in oklab, var(--mk-ai-color) 10%, #ffffff);
        --mk-link-hover-border-light: color-mix(in oklab, var(--mk-ai-color) 52%, #94a3b8);
        --mk-link-dark: color-mix(in oklab, var(--mk-ai-color) 24%, #e0f2fe);
        --mk-link-border-dark: color-mix(in oklab, var(--mk-ai-color) 45%, #334155);
        --mk-link-hover-bg-dark: color-mix(in oklab, var(--mk-ai-color) 18%, #161f30);
        --mk-link-hover-border-dark: color-mix(in oklab, var(--mk-ai-color) 60%, #64748b);
    }
}

/* Template: Compact Crisp */
{{ $scopeSelector }}[data-template="compact"] {
    --mk-panel-w: 336px;
    --mk-panel-h: 450px;
    --mk-panel-radius: 10px;
    --mk-head-pad: 8px 10px 8px 12px;
    --mk-head-border-w: 2px;
    --mk-head-icon-pad: 4px;
    --mk-head-icon-radius: 6px;
    --mk-messages-pad: 10px;
    --mk-messages-gap: 6px;
    --mk-msg-pad: 7px 11px;
    --mk-msg-radius: 8px;
    --mk-assistant-tail-radius: 8px;
    --mk-user-tail-radius: 3px;
    --mk-msg-max-w: 87%;
    --mk-assistant-accent-w: 3px;
    --mk-loading-pad: 8px 12px;
    --mk-footer-pad: 8px 10px;
    --mk-footer-gap: 6px;
    --mk-input-radius: 6px;
    --mk-input-pad: 8px 10px;
    --mk-send-radius: 6px;
    --mk-send-pad: 0 12px;
    --mk-link-radius: 6px;

    --mk-panel-bg-light: #ffffff;
    --mk-panel-border-light: #cbd5e1;
    --mk-canvas-bg-light: #f8fafc;
    --mk-head-bg-light: #0f172a;
    --mk-head-text-light: #f8fafc;
    --mk-head-border-light: var(--mk-ai-color);
    --mk-head-btn-hover-light: rgba(255, 255, 255, 0.14);
    --mk-head-icon-bg-light: var(--mk-ai-color);
    --mk-head-icon-color-light: var(--mk-on-brand, #ffffff);
    --mk-msg-bg-light: #ffffff;
    --mk-msg-border-light: #e2e8f0;
    --mk-msg-accent-color-light: var(--mk-ai-color);
    --mk-user-bg-light: var(--mk-ai-color);
    --mk-user-text-light: var(--mk-on-brand, #ffffff);
    --mk-dot-color-light: #475569;
    --mk-footer-bg-light: #ffffff;

    --mk-panel-bg-dark: #0f172a;
    --mk-panel-border-dark: #293548;
    --mk-canvas-bg-dark: #0b1120;
    --mk-head-bg-dark: #090e1a;
    --mk-head-text-dark: #f8fafc;
    --mk-head-border-dark: var(--mk-ai-color);
    --mk-head-btn-hover-dark: rgba(255, 255, 255, 0.14);
    --mk-head-icon-bg-dark: var(--mk-ai-color);
    --mk-head-icon-color-dark: var(--mk-on-brand, #ffffff);
    --mk-msg-bg-dark: #162033;
    --mk-msg-border-dark: #25334a;
    --mk-msg-accent-color-dark: var(--mk-ai-color);
    --mk-user-bg-dark: var(--mk-ai-color);
    --mk-user-text-dark: var(--mk-on-brand, #ffffff);
    --mk-dot-color-dark: #94a3b8;
    --mk-footer-bg-dark: #0f172a;
}

@supports (color: color-mix(in oklab, red, white)) {
    {{ $scopeSelector }}[data-template="compact"] {
        --mk-dot-color-light: color-mix(in oklab, var(--mk-ai-color) 65%, #334155);
        --mk-dot-color-dark: color-mix(in oklab, var(--mk-ai-color) 60%, #e2e8f0);
        --mk-link-light: color-mix(in oklab, var(--mk-ai-color) 42%, #0f172a);
        --mk-link-bg-light: color-mix(in oklab, var(--mk-ai-color) 10%, #ffffff);
        --mk-link-border-light: color-mix(in oklab, var(--mk-ai-color) 30%, #cbd5e1);
        --mk-link-hover-bg-light: color-mix(in oklab, var(--mk-ai-color) 18%, #ffffff);
        --mk-link-hover-border-light: color-mix(in oklab, var(--mk-ai-color) 48%, #94a3b8);
        --mk-link-dark: color-mix(in oklab, var(--mk-ai-color) 24%, #e0f2fe);
        --mk-link-bg-dark: color-mix(in oklab, var(--mk-ai-color) 20%, #162033);
        --mk-link-border-dark: color-mix(in oklab, var(--mk-ai-color) 40%, #334155);
        --mk-link-hover-bg-dark: color-mix(in oklab, var(--mk-ai-color) 30%, #162033);
        --mk-link-hover-border-dark: color-mix(in oklab, var(--mk-ai-color) 55%, #64748b);
    }
}

/* Active theme mappings (Default Light -> System Dark -> Explicit Light -> Explicit Dark) */
{{ $scopeSelector }} {
    --mk-scheme: light;
    --mk-panel-bg: var(--mk-panel-bg-light);
    --mk-panel-border: var(--mk-panel-border-light);
    --mk-canvas-bg: var(--mk-canvas-bg-light);
    --mk-text: var(--mk-text-light);
    --mk-text-muted: var(--mk-text-muted-light);
    --mk-head-bg: var(--mk-head-bg-light);
    --mk-head-text: var(--mk-head-text-light);
    --mk-head-border: var(--mk-head-border-light);
    --mk-head-top-accent: var(--mk-head-top-accent-light);
    --mk-head-btn-hover: var(--mk-head-btn-hover-light);
    --mk-head-icon-bg: var(--mk-head-icon-bg-light);
    --mk-head-icon-color: var(--mk-head-icon-color-light);
    --mk-msg-bg: var(--mk-msg-bg-light);
    --mk-msg-text: var(--mk-msg-text-light);
    --mk-msg-border: var(--mk-msg-border-light);
    --mk-msg-accent-color: var(--mk-msg-accent-color-light);
    --mk-msg-shadow: var(--mk-msg-shadow-light);
    --mk-user-bg: var(--mk-user-bg-light);
    --mk-user-text: var(--mk-user-text-light);
    --mk-user-border: var(--mk-user-border-light);
    --mk-user-shadow: var(--mk-user-shadow-light);
    --mk-dot-color: var(--mk-dot-color-light);
    --mk-inline-code-bg: var(--mk-inline-code-bg-light);
    --mk-inline-code-text: var(--mk-inline-code-text-light);
    --mk-code-bg: var(--mk-code-bg-light);
    --mk-code-head: var(--mk-code-head-light);
    --mk-code-border: var(--mk-code-border-light);
    --mk-sources-border: var(--mk-sources-border-light);
    --mk-link: var(--mk-link-light);
    --mk-link-bg: var(--mk-link-bg-light);
    --mk-link-border: var(--mk-link-border-light);
    --mk-link-hover-bg: var(--mk-link-hover-bg-light);
    --mk-link-hover-border: var(--mk-link-hover-border-light);
    --mk-footer-bg: var(--mk-footer-bg-light);
    --mk-footer-border: var(--mk-footer-border-light);
    --mk-input-bg: var(--mk-input-bg-light);
    --mk-input-text: var(--mk-input-text-light);
    --mk-input-border: var(--mk-input-border-light);
    --mk-shadow: var(--mk-shadow-light);
    --mk-toggle-shadow: var(--mk-toggle-shadow-light);
    --mk-toggle-ring: var(--mk-toggle-ring-light);
    --mk-focus-ring: var(--mk-focus-ring-light);
}

@media (prefers-color-scheme: dark) {
    {{ $scopeSelector }}:not([data-theme="light"]):not([data-theme="light"] *) {
        --mk-scheme: dark;
        --mk-panel-bg: var(--mk-panel-bg-dark);
        --mk-panel-border: var(--mk-panel-border-dark);
        --mk-canvas-bg: var(--mk-canvas-bg-dark);
        --mk-text: var(--mk-text-dark);
        --mk-text-muted: var(--mk-text-muted-dark);
        --mk-head-bg: var(--mk-head-bg-dark);
        --mk-head-text: var(--mk-head-text-dark);
        --mk-head-border: var(--mk-head-border-dark);
        --mk-head-top-accent: var(--mk-head-top-accent-dark);
        --mk-head-btn-hover: var(--mk-head-btn-hover-dark);
        --mk-head-icon-bg: var(--mk-head-icon-bg-dark);
        --mk-head-icon-color: var(--mk-head-icon-color-dark);
        --mk-msg-bg: var(--mk-msg-bg-dark);
        --mk-msg-text: var(--mk-msg-text-dark);
        --mk-msg-border: var(--mk-msg-border-dark);
        --mk-msg-accent-color: var(--mk-msg-accent-color-dark);
        --mk-msg-shadow: var(--mk-msg-shadow-dark);
        --mk-user-bg: var(--mk-user-bg-dark);
        --mk-user-text: var(--mk-user-text-dark);
        --mk-user-border: var(--mk-user-border-dark);
        --mk-user-shadow: var(--mk-user-shadow-dark);
        --mk-dot-color: var(--mk-dot-color-dark);
        --mk-inline-code-bg: var(--mk-inline-code-bg-dark);
        --mk-inline-code-text: var(--mk-inline-code-text-dark);
        --mk-code-bg: var(--mk-code-bg-dark);
        --mk-code-head: var(--mk-code-head-dark);
        --mk-code-border: var(--mk-code-border-dark);
        --mk-sources-border: var(--mk-sources-border-dark);
        --mk-link: var(--mk-link-dark);
        --mk-link-bg: var(--mk-link-bg-dark);
        --mk-link-border: var(--mk-link-border-dark);
        --mk-link-hover-bg: var(--mk-link-hover-bg-dark);
        --mk-link-hover-border: var(--mk-link-hover-border-dark);
        --mk-footer-bg: var(--mk-footer-bg-dark);
        --mk-footer-border: var(--mk-footer-border-dark);
        --mk-input-bg: var(--mk-input-bg-dark);
        --mk-input-text: var(--mk-input-text-dark);
        --mk-input-border: var(--mk-input-border-dark);
        --mk-shadow: var(--mk-shadow-dark);
        --mk-toggle-shadow: var(--mk-toggle-shadow-dark);
        --mk-toggle-ring: var(--mk-toggle-ring-dark);
        --mk-focus-ring: var(--mk-focus-ring-dark);
    }
}

:where([data-theme="light"]) {{ $scopeSelector }},
{{ $scopeSelector }}[data-theme="light"] {
    --mk-scheme: only light;
    --mk-panel-bg: var(--mk-panel-bg-light);
    --mk-panel-border: var(--mk-panel-border-light);
    --mk-canvas-bg: var(--mk-canvas-bg-light);
    --mk-text: var(--mk-text-light);
    --mk-text-muted: var(--mk-text-muted-light);
    --mk-head-bg: var(--mk-head-bg-light);
    --mk-head-text: var(--mk-head-text-light);
    --mk-head-border: var(--mk-head-border-light);
    --mk-head-top-accent: var(--mk-head-top-accent-light);
    --mk-head-btn-hover: var(--mk-head-btn-hover-light);
    --mk-head-icon-bg: var(--mk-head-icon-bg-light);
    --mk-head-icon-color: var(--mk-head-icon-color-light);
    --mk-msg-bg: var(--mk-msg-bg-light);
    --mk-msg-text: var(--mk-msg-text-light);
    --mk-msg-border: var(--mk-msg-border-light);
    --mk-msg-accent-color: var(--mk-msg-accent-color-light);
    --mk-msg-shadow: var(--mk-msg-shadow-light);
    --mk-user-bg: var(--mk-user-bg-light);
    --mk-user-text: var(--mk-user-text-light);
    --mk-user-border: var(--mk-user-border-light);
    --mk-user-shadow: var(--mk-user-shadow-light);
    --mk-dot-color: var(--mk-dot-color-light);
    --mk-inline-code-bg: var(--mk-inline-code-bg-light);
    --mk-inline-code-text: var(--mk-inline-code-text-light);
    --mk-code-bg: var(--mk-code-bg-light);
    --mk-code-head: var(--mk-code-head-light);
    --mk-code-border: var(--mk-code-border-light);
    --mk-sources-border: var(--mk-sources-border-light);
    --mk-link: var(--mk-link-light);
    --mk-link-bg: var(--mk-link-bg-light);
    --mk-link-border: var(--mk-link-border-light);
    --mk-link-hover-bg: var(--mk-link-hover-bg-light);
    --mk-link-hover-border: var(--mk-link-hover-border-light);
    --mk-footer-bg: var(--mk-footer-bg-light);
    --mk-footer-border: var(--mk-footer-border-light);
    --mk-input-bg: var(--mk-input-bg-light);
    --mk-input-text: var(--mk-input-text-light);
    --mk-input-border: var(--mk-input-border-light);
    --mk-shadow: var(--mk-shadow-light);
    --mk-toggle-shadow: var(--mk-toggle-shadow-light);
    --mk-toggle-ring: var(--mk-toggle-ring-light);
    --mk-focus-ring: var(--mk-focus-ring-light);
}

:where([data-theme="dark"]) {{ $scopeSelector }},
{{ $scopeSelector }}[data-theme="dark"] {
    --mk-scheme: only dark;
    --mk-panel-bg: var(--mk-panel-bg-dark);
    --mk-panel-border: var(--mk-panel-border-dark);
    --mk-canvas-bg: var(--mk-canvas-bg-dark);
    --mk-text: var(--mk-text-dark);
    --mk-text-muted: var(--mk-text-muted-dark);
    --mk-head-bg: var(--mk-head-bg-dark);
    --mk-head-text: var(--mk-head-text-dark);
    --mk-head-border: var(--mk-head-border-dark);
    --mk-head-top-accent: var(--mk-head-top-accent-dark);
    --mk-head-btn-hover: var(--mk-head-btn-hover-dark);
    --mk-head-icon-bg: var(--mk-head-icon-bg-dark);
    --mk-head-icon-color: var(--mk-head-icon-color-dark);
    --mk-msg-bg: var(--mk-msg-bg-dark);
    --mk-msg-text: var(--mk-msg-text-dark);
    --mk-msg-border: var(--mk-msg-border-dark);
    --mk-msg-accent-color: var(--mk-msg-accent-color-dark);
    --mk-msg-shadow: var(--mk-msg-shadow-dark);
    --mk-user-bg: var(--mk-user-bg-dark);
    --mk-user-text: var(--mk-user-text-dark);
    --mk-user-border: var(--mk-user-border-dark);
    --mk-user-shadow: var(--mk-user-shadow-dark);
    --mk-dot-color: var(--mk-dot-color-dark);
    --mk-inline-code-bg: var(--mk-inline-code-bg-dark);
    --mk-inline-code-text: var(--mk-inline-code-text-dark);
    --mk-code-bg: var(--mk-code-bg-dark);
    --mk-code-head: var(--mk-code-head-dark);
    --mk-code-border: var(--mk-code-border-dark);
    --mk-sources-border: var(--mk-sources-border-dark);
    --mk-link: var(--mk-link-dark);
    --mk-link-bg: var(--mk-link-bg-dark);
    --mk-link-border: var(--mk-link-border-dark);
    --mk-link-hover-bg: var(--mk-link-hover-bg-dark);
    --mk-link-hover-border: var(--mk-link-hover-border-dark);
    --mk-footer-bg: var(--mk-footer-bg-dark);
    --mk-footer-border: var(--mk-footer-border-dark);
    --mk-input-bg: var(--mk-input-bg-dark);
    --mk-input-text: var(--mk-input-text-dark);
    --mk-input-border: var(--mk-input-border-dark);
    --mk-shadow: var(--mk-shadow-dark);
    --mk-toggle-shadow: var(--mk-toggle-shadow-dark);
    --mk-toggle-ring: var(--mk-toggle-ring-dark);
    --mk-focus-ring: var(--mk-focus-ring-dark);
}
