@if ($visible)
    @php
        $launcherShowLabel = (bool) ($showLabel ?? true);
        $launcherAriaLabel = trim((string) ($title ?? '')) !== '' ? (string) $title : 'Open support chat';
        $resolvedTemplate = \MaheshKerai\SupportAssistant\Services\WidgetTemplates::resolve($widgetTemplate ?? $template ?? null);
        $resolvedOnBrand = $onBrandColor ?? \MaheshKerai\SupportAssistant\Services\WidgetTemplates::contrastTextColor((string) ($color ?? '#2563eb'));
        $apiPrefix = trim((string) config('ai-support.api_prefix', 'api/ai-support'), '/');
    @endphp
    <div id="mk-ai-support" data-product="{{ $product }}" data-position="{{ $position ?? 'bottom-right' }}"
        data-launcher="{{ $launcherShowLabel ? 'icon-text' : 'icon' }}" data-template="{{ $resolvedTemplate }}"
        data-widget-token="{{ $widgetToken ?? '' }}"
        data-session-endpoint="{{ url('/' . $apiPrefix . '/widget/session') }}"
        data-endpoint="{{ url('/' . $apiPrefix . '/widget/chat') }}"
        data-feedback-endpoint="{{ ($feedbackEnabled ?? false) ? url('/' . $apiPrefix . '/widget/feedback') : '' }}"
        data-tenant-claim="{{ $tenantClaim ?? '' }}"
        data-recaptcha-enabled="{{ !empty($recaptchaEnabled) ? '1' : '0' }}"
        data-recaptcha-version="{{ ($recaptchaVersion ?? 'v3') === 'v2' ? 'v2' : 'v3' }}"
        data-recaptcha-site-key="{{ $recaptchaSiteKey ?? '' }}"
        style="--mk-ai-color:{{ $color }};--mk-on-brand:{{ $resolvedOnBrand }}" {{ $attributes }}>
        <style>
            @include('ai-support::partials.widget-theme-tokens', ['scope' => '#mk-ai-support'])

            #mk-ai-support {
                --mk-pos-bottom: 22px;
                --mk-pos-inline: 22px;
                --mk-panel-max-h: calc(100dvh - 100px);
                --mk-panel-max-w: calc(100vw - 44px);
                position: fixed;
                right: calc(var(--mk-pos-inline) + env(safe-area-inset-right, 0px));
                bottom: calc(var(--mk-pos-bottom) + env(safe-area-inset-bottom, 0px));
                left: auto;
                z-index: 99999;
                font: 14px system-ui, -apple-system, sans-serif;
                color: var(--mk-text);
                display: flex;
                flex-direction: column;
                align-items: flex-end
            }

            #mk-ai-support[data-pos-ready="1"] {
                transition: bottom .2s ease, left .2s ease, right .2s ease
            }

            #mk-ai-support[data-position="bottom-left"]:not([data-resolved-side="right"]),
            #mk-ai-support[data-resolved-side="left"] {
                right: auto;
                left: calc(var(--mk-pos-inline) + env(safe-area-inset-left, 0px));
                align-items: flex-start
            }

            #mk-ai-support .mk-toggle {
                background: var(--mk-ai-color);
                color: var(--mk-on-brand, #fff);
                border: 1px solid var(--mk-toggle-ring);
                border-radius: 28px;
                min-inline-size: 44px;
                min-block-size: 44px;
                padding: 10px 18px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                cursor: pointer;
                box-shadow: var(--mk-toggle-shadow);
                font: inherit;
                font-weight: 600
            }

            #mk-ai-support .mk-toggle-icon {
                width: 22px;
                height: 22px;
                flex: none;
                display: block;
                pointer-events: none
            }

            #mk-ai-support[data-launcher="icon"] .mk-toggle {
                inline-size: 52px;
                block-size: 52px;
                min-inline-size: 52px;
                min-block-size: 52px;
                padding: 0;
                border-radius: 50%
            }

            #mk-ai-support[data-launcher="icon"] .mk-toggle-icon {
                width: 26px;
                height: 26px
            }

            #mk-ai-support .mk-panel {
                box-sizing: border-box;
                color-scheme: var(--mk-scheme);
                width: var(--mk-panel-w, 360px);
                height: var(--mk-panel-h, 480px);
                max-width: var(--mk-panel-max-w);
                max-height: var(--mk-panel-max-h);
                background: var(--mk-panel-bg);
                color: var(--mk-text);
                border: 1px solid var(--mk-panel-border);
                border-radius: var(--mk-panel-radius, 14px);
                box-shadow: var(--mk-shadow);
                display: none;
                flex-direction: column;
                overflow: hidden;
                margin-bottom: 10px;
                transition: width .18s ease, height .18s ease
            }

            #mk-ai-support.open .mk-panel {
                display: flex
            }

            #mk-ai-support.expanded .mk-panel {
                width: min(760px, var(--mk-panel-max-w));
                height: min(82dvh, var(--mk-panel-max-h))
            }

            #mk-ai-support .mk-head {
                box-sizing: border-box;
                background: var(--mk-head-bg);
                color: var(--mk-head-text);
                border-bottom: var(--mk-head-border-w, 1px) solid var(--mk-head-border);
                box-shadow: var(--mk-head-top-accent);
                padding: var(--mk-head-pad, 10px 12px 10px 14px);
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px
            }

            #mk-ai-support .mk-head-brand {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                min-width: 0
            }

            #mk-ai-support .mk-head-brand strong {
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap
            }

            #mk-ai-support .mk-head-icon-wrap {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex: none;
                padding: var(--mk-head-icon-pad, 0);
                border-radius: var(--mk-head-icon-radius, 0);
                background: var(--mk-head-icon-bg, transparent);
                color: var(--mk-head-icon-color, currentColor)
            }

            #mk-ai-support .mk-head-icon {
                width: 20px;
                height: 20px;
                flex: none;
                display: block;
                pointer-events: none
            }

            #mk-ai-support .mk-head-actions {
                display: flex;
                align-items: center;
                gap: 4px;
                flex-shrink: 0
            }

            #mk-ai-support .mk-head-btn {
                background: transparent;
                color: var(--mk-head-text);
                border: 0;
                border-radius: 8px;
                min-inline-size: 32px;
                min-block-size: 32px;
                padding: 4px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                opacity: .88
            }

            #mk-ai-support .mk-head-btn:hover {
                background: var(--mk-head-btn-hover);
                opacity: 1
            }

            #mk-ai-support .mk-head-btn:focus-visible {
                outline: 2px solid currentColor;
                outline-offset: 2px
            }

            #mk-ai-support :where(.mk-head-btn svg) {
                width: 17px;
                height: 17px;
                display: block
            }

            #mk-ai-support:not(.expanded) .mk-icon-shrink,
            #mk-ai-support.expanded .mk-icon-expand {
                display: none
            }

            #mk-ai-support .mk-messages {
                box-sizing: border-box;
                padding: var(--mk-messages-pad, 12px);
                overflow: auto;
                flex: 1;
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                gap: var(--mk-messages-gap, 8px);
                scroll-padding-bottom: 12px;
                background: var(--mk-canvas-bg)
            }

            #mk-ai-support .mk-msg {
                box-sizing: border-box;
                width: fit-content;
                max-width: var(--mk-msg-max-w, 85%);
                min-width: 0;
                margin: 0;
                padding: var(--mk-msg-pad, 9px 13px);
                border-radius: var(--mk-msg-radius, 12px);
                border: 1px solid var(--mk-msg-border, transparent);
                box-shadow: var(--mk-msg-shadow, none);
                overflow-wrap: break-word;
                line-height: 1.55;
                background: var(--mk-msg-bg);
                color: var(--mk-msg-text)
            }

            #mk-ai-support .mk-msg.assistant {
                align-self: flex-start;
                border-inline-start: var(--mk-assistant-accent-w, 1px) solid var(--mk-msg-accent-color, var(--mk-msg-border, transparent));
                border-end-start-radius: var(--mk-assistant-tail-radius, var(--mk-msg-radius, 12px))
            }

            #mk-ai-support .mk-msg.user {
                align-self: flex-end;
                background: var(--mk-user-bg);
                color: var(--mk-user-text);
                border-color: var(--mk-user-border, transparent);
                box-shadow: var(--mk-user-shadow, none);
                border-end-end-radius: var(--mk-user-tail-radius, var(--mk-msg-radius, 12px));
                text-align: start;
                white-space: pre-wrap
            }

            #mk-ai-support .mk-msg a,
            #mk-ai-support .mk-inline-code {
                overflow-wrap: anywhere
            }

            #mk-ai-support .mk-msg.mk-loading {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-block-size: 38px;
                padding: var(--mk-loading-pad, 10px 14px)
            }

            #mk-ai-support .mk-dots {
                display: inline-flex;
                align-items: center;
                gap: 5px
            }

            #mk-ai-support .mk-dots span {
                display: block;
                inline-size: 7px;
                block-size: 7px;
                border-radius: 50%;
                background: var(--mk-dot-color);
                opacity: .42
            }

            @media (prefers-reduced-motion: no-preference) {
                #mk-ai-support .mk-dots span {
                    animation: mk-dot-wave 1.15s cubic-bezier(.4, 0, .2, 1) infinite
                }

                #mk-ai-support .mk-dots span:nth-child(2) {
                    animation-delay: .16s
                }

                #mk-ai-support .mk-dots span:nth-child(3) {
                    animation-delay: .32s
                }

                #mk-ai-support .mk-msg:not(:first-child) {
                    animation: mk-msg-in .18s cubic-bezier(.2, .8, .2, 1) both
                }
            }

            @media (prefers-reduced-motion: reduce) {
                #mk-ai-support .mk-dots span {
                    animation: mk-dot-pulse 2.4s ease-in-out infinite
                }

                #mk-ai-support .mk-dots span:nth-child(2) {
                    animation-delay: .4s
                }

                #mk-ai-support .mk-dots span:nth-child(3) {
                    animation-delay: .8s
                }
            }

            @keyframes mk-dot-wave {
                0%,
                60%,
                100% {
                    opacity: .35;
                    transform: translateY(0) scale(.9)
                }

                30% {
                    opacity: 1;
                    transform: translateY(-4px) scale(1.12)
                }
            }

            @keyframes mk-dot-pulse {
                0%,
                100% {
                    opacity: .35
                }

                50% {
                    opacity: .95
                }
            }

            @keyframes mk-msg-in {
                from {
                    opacity: 0;
                    transform: translateY(6px)
                }

                to {
                    opacity: 1;
                    transform: none
                }
            }

            #mk-ai-support .mk-msg.assistant p {
                margin: 0 0 8px
            }

            #mk-ai-support .mk-msg.assistant p:last-child {
                margin-bottom: 0
            }

            #mk-ai-support .mk-heading {
                font-weight: 700;
                margin: 10px 0 6px
            }

            #mk-ai-support .mk-heading:first-child {
                margin-top: 0
            }

            #mk-ai-support .mk-msg.assistant ul,
            #mk-ai-support .mk-msg.assistant ol {
                margin: 4px 0 8px;
                padding-inline-start: 20px
            }

            #mk-ai-support .mk-msg.assistant li {
                margin: 3px 0
            }

            #mk-ai-support .mk-inline-code {
                font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
                font-size: .88em;
                background: var(--mk-inline-code-bg);
                color: var(--mk-inline-code-text);
                padding: 1px 5px;
                border-radius: 4px
            }

            #mk-ai-support .mk-code-block {
                margin: 8px 0;
                max-width: 100%;
                border-radius: 8px;
                overflow: hidden;
                background: var(--mk-code-bg);
                color: #e2e8f0;
                border: 1px solid var(--mk-code-border);
                color-scheme: only dark
            }

            #mk-ai-support .mk-code-head {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 6px 10px;
                background: var(--mk-code-head);
                color: #cbd5e1;
                font-size: 12px
            }

            #mk-ai-support .mk-code-lang {
                text-transform: lowercase;
                font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
                font-weight: 600
            }

            #mk-ai-support .mk-copy {
                position: relative;
                display: inline-flex;
                align-items: center
            }

            #mk-ai-support .mk-copy-btn {
                display: inline-grid;
                place-items: center;
                min-inline-size: 28px;
                min-block-size: 28px;
                padding: 3px 9px;
                border: 1px solid #475569;
                border-radius: 6px;
                background: var(--mk-code-bg);
                color: #e2e8f0;
                font: inherit;
                font-size: 12px;
                font-weight: 500;
                cursor: pointer;
                transition: background-color .15s ease, border-color .15s ease
            }

            #mk-ai-support .mk-copy-btn:hover {
                background: #334155;
                border-color: #64748b
            }

            #mk-ai-support .mk-copy-btn:focus-visible {
                outline: 2px solid #93c5fd;
                outline-offset: 2px
            }

            #mk-ai-support :where(.mk-copy-btn svg) {
                width: 14px;
                height: 14px;
                display: block;
                flex: none
            }

            #mk-ai-support .mk-copy-state {
                grid-area: 1 / 1;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 4px;
                white-space: nowrap;
                transition: opacity .15s ease, transform .15s ease
            }

            #mk-ai-support .mk-copy-done,
            #mk-ai-support .mk-copy-err {
                opacity: 0;
                pointer-events: none;
                transform: scale(.92)
            }

            #mk-ai-support .mk-copy-done {
                color: #86efac
            }

            #mk-ai-support .mk-copy-err {
                color: #fca5a5
            }

            #mk-ai-support .mk-copy-btn[data-copied] {
                border-color: #22c55e;
                background: rgba(34, 197, 94, .12)
            }

            #mk-ai-support .mk-copy-btn[data-copied] .mk-copy-idle {
                opacity: 0;
                pointer-events: none;
                transform: scale(.92)
            }

            #mk-ai-support .mk-copy-btn[data-copied] .mk-copy-done {
                opacity: 1;
                transform: none
            }

            #mk-ai-support .mk-copy-btn[data-failed] {
                border-color: #ef4444;
                background: rgba(239, 68, 68, .12)
            }

            #mk-ai-support .mk-copy-btn[data-failed] .mk-copy-idle {
                opacity: 0;
                pointer-events: none;
                transform: scale(.92)
            }

            #mk-ai-support .mk-copy-btn[data-failed] .mk-copy-err {
                opacity: 1;
                transform: none
            }

            #mk-ai-support .mk-sr-only:where(:not(:focus-within, :active)) {
                position: absolute !important;
                clip-path: inset(50%) !important;
                overflow: hidden !important;
                width: 1px !important;
                height: 1px !important;
                margin: -1px !important;
                padding: 0 !important;
                border: 0 !important;
                white-space: nowrap !important
            }

            #mk-ai-support .mk-code-block pre {
                margin: 0;
                padding: 10px 12px;
                overflow-x: auto;
                font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
                font-size: 12.5px;
                line-height: 1.45;
                white-space: pre;
                color: #e2e8f0;
                background: transparent
            }

            #mk-ai-support .mk-code-block code {
                color: inherit;
                background: transparent;
                padding: 0;
                font-size: inherit;
                font-family: inherit
            }

            #mk-ai-support .mk-code-block pre:focus-visible {
                outline: 2px solid #93c5fd;
                outline-offset: -2px
            }

            #mk-ai-support .mk-msg a.mk-link-btn {
                box-sizing: border-box;
                border-radius: var(--mk-link-radius, 8px);
                border: 1px solid var(--mk-link-border);
                background: var(--mk-link-bg);
                color: var(--mk-link);
                font-weight: 600;
                text-decoration: none;
                overflow-wrap: anywhere;
                transition: background-color .15s ease, border-color .15s ease, color .15s ease
            }

            #mk-ai-support .mk-msg a.mk-link-btn:hover {
                background: var(--mk-link-hover-bg);
                border-color: var(--mk-link-hover-border)
            }

            #mk-ai-support .mk-msg a.mk-link-btn:focus-visible {
                outline: 2px solid var(--mk-focus-ring);
                outline-offset: 2px
            }

            #mk-ai-support .mk-msg a.mk-link-inline {
                display: inline;
                padding: 0 6px;
                margin-inline: 2px;
                font-size: .9em;
                line-height: 1.35;
                box-decoration-break: clone;
                -webkit-box-decoration-break: clone
            }

            #mk-ai-support .mk-msg a.mk-link-inline .mk-link-icon {
                display: inline-block;
                width: 11px;
                height: 11px;
                vertical-align: -0.1em;
                margin-inline-start: 3px;
                opacity: .8
            }

            #mk-ai-support .mk-msg a.mk-link-standalone {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                max-width: 100%;
                min-width: 0;
                padding: 5px 10px;
                font-size: 12px;
                line-height: 1.35;
                text-align: start
            }

            #mk-ai-support .mk-msg a.mk-link-standalone .mk-link-icon {
                width: 12px;
                height: 12px;
                display: block;
                flex: none;
                opacity: .8
            }

            #mk-ai-support .mk-sources {
                font-size: 12px;
                display: flex;
                flex-wrap: wrap;
                gap: 6px;
                margin-top: 10px;
                padding-top: 8px;
                border-top: 1px solid var(--mk-sources-border)
            }

            #mk-ai-support .mk-sources a {
                margin: 0
            }

            #mk-ai-support .mk-feedback {
                display: flex;
                align-items: center;
                gap: 4px;
                margin-top: 8px
            }

            #mk-ai-support .mk-feedback-btn {
                box-sizing: border-box;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                inline-size: 30px;
                block-size: 30px;
                padding: 0;
                border: 1px solid transparent;
                border-radius: 8px;
                background: transparent;
                color: inherit;
                opacity: .65;
                cursor: pointer
            }

            #mk-ai-support .mk-feedback-btn:hover {
                border-color: var(--mk-link-border);
                opacity: 1
            }

            #mk-ai-support .mk-feedback-btn[aria-pressed="true"] {
                background: var(--mk-link-bg);
                border-color: var(--mk-link-border);
                color: var(--mk-link);
                opacity: 1
            }

            #mk-ai-support .mk-feedback-btn[aria-pressed="true"] svg {
                fill: currentColor;
                fill-opacity: .22
            }

            #mk-ai-support .mk-feedback-btn:focus-visible {
                outline: 2px solid var(--mk-focus-ring);
                outline-offset: 2px;
                opacity: 1
            }

            #mk-ai-support .mk-feedback-btn svg {
                width: 16px;
                height: 16px;
                display: block;
                pointer-events: none
            }

            @media(pointer:coarse) {
                #mk-ai-support .mk-feedback-btn {
                    inline-size: 44px;
                    block-size: 44px
                }
            }

            @media(forced-colors:active) {
                #mk-ai-support .mk-feedback-btn[aria-pressed="true"] {
                    border: 2px solid Highlight
                }
            }

            #mk-ai-support form {
                box-sizing: border-box;
                display: flex;
                gap: var(--mk-footer-gap, 6px);
                padding: var(--mk-footer-pad, 10px);
                border-top: 1px solid var(--mk-footer-border);
                background: var(--mk-footer-bg)
            }

            #mk-ai-support input {
                box-sizing: border-box;
                min-width: 0;
                flex: 1;
                padding: var(--mk-input-pad, 10px);
                border: 1px solid var(--mk-input-border);
                border-radius: var(--mk-input-radius, 8px);
                font: inherit;
                background: var(--mk-input-bg);
                color: var(--mk-input-text)
            }

            #mk-ai-support input::placeholder {
                color: var(--mk-text-muted);
                opacity: 1
            }

            #mk-ai-support form button {
                box-sizing: border-box;
                background: var(--mk-ai-color);
                color: var(--mk-on-brand, #fff);
                border: 0;
                border-radius: var(--mk-send-radius, 8px);
                min-inline-size: 44px;
                min-block-size: 40px;
                padding: var(--mk-send-pad, 0 14px);
                cursor: pointer;
                font: inherit;
                font-weight: 600
            }

            #mk-ai-support button:disabled {
                opacity: .5;
                cursor: wait
            }

            #mk-ai-support .mk-notice {
                box-sizing: border-box;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                padding: 8px 12px;
                font-size: 12.5px;
                line-height: 1.4;
                border-top: 1px solid var(--mk-footer-border);
                background: var(--mk-assistant-bg);
                color: var(--mk-text)
            }

            #mk-ai-support .mk-notice[hidden],
            #mk-ai-support .mk-captcha-wrap[hidden] {
                display: none
            }

            #mk-ai-support .mk-notice[data-kind="error"] {
                color: #b91c1c;
                background: #fef2f2
            }

            #mk-ai-support .mk-notice[data-kind="warn"] {
                color: #92400e;
                background: #fffbeb
            }

            @media(prefers-color-scheme:dark) {
                #mk-ai-support:not([data-theme="light"]) .mk-notice[data-kind="error"] {
                    color: #fca5a5;
                    background: #2b1418
                }

                #mk-ai-support:not([data-theme="light"]) .mk-notice[data-kind="warn"] {
                    color: #fcd34d;
                    background: #292010
                }
            }

            #mk-ai-support[data-theme="dark"] .mk-notice[data-kind="error"] {
                color: #fca5a5;
                background: #2b1418
            }

            #mk-ai-support[data-theme="dark"] .mk-notice[data-kind="warn"] {
                color: #fcd34d;
                background: #292010
            }

            #mk-ai-support .mk-captcha-wrap {
                box-sizing: border-box;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 8px 10px 4px;
                border-top: 1px solid var(--mk-footer-border);
                background: var(--mk-footer-bg);
                min-height: 82px;
                overflow-x: auto
            }

            #mk-ai-support .mk-toggle:focus-visible,
            #mk-ai-support input:focus-visible,
            #mk-ai-support form button:focus-visible {
                outline: 2px solid var(--mk-focus-ring);
                outline-offset: 2px
            }

            @media(forced-colors:active) {
                #mk-ai-support .mk-toggle {
                    background: ButtonFace;
                    color: ButtonText;
                    border: 2px solid ButtonText;
                    box-shadow: none
                }

                #mk-ai-support .mk-head {
                    border-bottom: 1px solid CanvasText
                }

                #mk-ai-support .mk-head-btn {
                    border: 1px solid ButtonText
                }

                #mk-ai-support .mk-msg,
                #mk-ai-support .mk-msg.assistant,
                #mk-ai-support .mk-msg.user {
                    border: 1px solid CanvasText
                }

                #mk-ai-support .mk-dots span {
                    forced-color-adjust: none;
                    background: CanvasText
                }

                #mk-ai-support .mk-msg a.mk-link-btn {
                    border: 1px solid LinkText;
                    color: LinkText;
                    background: Canvas
                }
            }

            @media(prefers-reduced-motion:reduce) {

                #mk-ai-support,
                #mk-ai-support .mk-panel,
                #mk-ai-support .mk-copy-btn,
                #mk-ai-support .mk-copy-state,
                #mk-ai-support .mk-msg a.mk-link-btn {
                    transition: none;
                    transform: none
                }
            }

            @media(max-width:480px) {
                #mk-ai-support {
                    --mk-pos-bottom: 10px;
                    --mk-pos-inline: 10px;
                    --mk-panel-max-w: calc(100vw - 20px)
                }

                #mk-ai-support .mk-panel,
                #mk-ai-support.expanded .mk-panel {
                    width: calc(100vw - 20px);
                    height: min(75dvh, var(--mk-panel-max-h))
                }

                #mk-ai-support input {
                    font-size: 16px
                }
            }
        </style>
        <svg aria-hidden="true" width="0" height="0"
            style="position:absolute;width:0;height:0;overflow:hidden">
            <symbol id="mk-ai-support-icon" viewBox="0 0 48 48">
                <path d="M8 21.5A16 16 0 0 1 40 21.5" fill="none" stroke="currentColor" stroke-width="3.6"
                    stroke-linecap="round" />
                <path fill="currentColor"
                    d="M10 18H11.2C11.8 18 12.2 18.4 12.2 19V29C12.2 29.6 11.8 30 11.2 30H10C6.2 30 4 27.6 4 24C4 20.4 6.2 18 10 18ZM38 18H36.8C36.2 18 35.8 18.4 35.8 19V29C35.8 29.6 36.2 30 36.8 30H38C41.8 30 44 27.6 44 24C44 20.4 41.8 18 38 18Z" />
                <path d="M40.2 29C40.2 36.6 36.8 40.5 31.5 40.5" fill="none" stroke="currentColor" stroke-width="3.2"
                    stroke-linecap="round" />
                <rect x="26" y="38" width="8.5" height="5" rx="2.5" fill="currentColor" />
                <path fill="currentColor" fill-rule="evenodd"
                    d="M20 13.5H28A5.8 5.8 0 0 1 33.8 19.3V24.5A5.8 5.8 0 0 1 28 30.3H26.8L24 34.1L21.2 30.3H20A5.8 5.8 0 0 1 14.2 24.5V19.3A5.8 5.8 0 0 1 20 13.5ZM17.35 21.9A1.65 1.65 0 1 0 20.65 21.9A1.65 1.65 0 1 0 17.35 21.9ZM22.35 21.9A1.65 1.65 0 1 0 25.65 21.9A1.65 1.65 0 1 0 22.35 21.9ZM27.35 21.9A1.65 1.65 0 1 0 30.65 21.9A1.65 1.65 0 1 0 27.35 21.9Z" />
            </symbol>
        </svg>
        <div class="mk-panel" role="dialog" aria-label="AI support chat">
            <div class="mk-head">
                <span class="mk-head-brand"><span class="mk-head-icon-wrap" aria-hidden="true"><svg class="mk-head-icon" aria-hidden="true">
                        <use href="#mk-ai-support-icon" />
                    </svg></span><strong>{{ $title }}</strong></span>
                <div class="mk-head-actions">
                    <button type="button" class="mk-head-btn mk-resize" aria-label="Increase chat size"
                        aria-pressed="false">
                        <svg class="mk-icon-expand" aria-hidden="true" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 3 21 3 21 9" />
                            <polyline points="9 21 3 21 3 15" />
                            <line x1="21" y1="3" x2="14" y2="10" />
                            <line x1="3" y1="21" x2="10" y2="14" />
                        </svg>
                        <svg class="mk-icon-shrink" aria-hidden="true" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="4 14 10 14 10 20" />
                            <polyline points="20 10 14 10 14 4" />
                            <line x1="14" y1="10" x2="21" y2="3" />
                            <line x1="3" y1="21" x2="10" y2="14" />
                        </svg>
                    </button>
                    <button type="button" class="mk-head-btn mk-close" aria-label="Close chat">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18" />
                            <line x1="6" y1="6" x2="18" y2="18" />
                        </svg>
                    </button>
                </div>
            </div>
            <div class="mk-messages" aria-live="polite" aria-busy="false">
                <div class="mk-msg assistant">
                    <p>{{ $welcome }}</p>
                </div>
            </div>
            <div class="mk-notice" role="alert" aria-live="assertive" hidden>
                <span class="mk-notice-text"></span>
            </div>
            <div class="mk-captcha-wrap" hidden>
                <div class="mk-captcha-slot"></div>
            </div>
            <form><input maxlength="{{ (int) config('ai-support.chat.max_message_length', 2000) }}"
                    placeholder="Type your question..." aria-label="Type your question" required><button
                    type="submit">Send</button></form>
        </div><button type="button" class="mk-toggle"
            aria-expanded="false"@if (!$launcherShowLabel) aria-label="{{ $launcherAriaLabel }}" @endif>
            <svg class="mk-toggle-icon" aria-hidden="true">
                <use href="#mk-ai-support-icon" />
            </svg>
            @if ($launcherShowLabel)
                <span class="mk-toggle-label">{{ $title }}</span>
            @endif
        </button>
    </div>
    <script>
        (function() {
            const root = document.getElementById('mk-ai-support');
            if (!root || root.dataset.initialized) return;
            root.dataset.initialized = '1';
            const toggle = root.querySelector('.mk-toggle'),
                resize = root.querySelector('.mk-resize'),
                close = root.querySelector('.mk-close'),
                form = root.querySelector('form'),
                input = form.querySelector('input'),
                messages = root.querySelector('.mk-messages'),
                noticeEl = root.querySelector('.mk-notice'),
                noticeTextEl = root.querySelector('.mk-notice-text'),
                captchaWrap = root.querySelector('.mk-captcha-wrap'),
                captchaSlot = root.querySelector('.mk-captcha-slot');
            const initialWelcomeNode = messages.querySelector('.mk-msg.assistant');
            // The response a follow-up question may refer to. Held in memory only, for this open chat.
            let previousExchange = null;
            const ratings = new Map();
            let chatRun = 0;
            let activeRequest = null;
            let codeSeq = 0;
            let lastAnnouncement = '';
            const copyTimers = new WeakMap();

            const sessionEndpoint = (root.dataset.sessionEndpoint || '').trim();
            const chatEndpoint = (root.dataset.endpoint || '').trim();
            const widgetToken = (root.dataset.widgetToken || '').trim();
            const feedbackEndpoint = (root.dataset.feedbackEndpoint || '').trim();
            const tenantClaim = (root.dataset.tenantClaim || '').trim();
            const recaptchaEnabled = root.dataset.recaptchaEnabled === '1';
            const recaptchaVersion = root.dataset.recaptchaVersion === 'v2' ? 'v2' : 'v3';
            const recaptchaSiteKey = (root.dataset.recaptchaSiteKey || '').trim();

            let sessionToken = '';
            let sessionExpiresAt = 0;
            let sessionPromise = null;
            let recaptchaScriptPromise = null;
            let recaptchaWidgetId = null;
            let noticeTimer = null;

            function resolveCredentialsMode(targetUrl) {
                try {
                    const parsed = new URL(targetUrl, window.location.href);
                    return parsed.origin === window.location.origin ? 'same-origin' : 'include';
                } catch {
                    return 'same-origin';
                }
            }

            function parseJsonSafe(rawText) {
                try {
                    return rawText ? JSON.parse(rawText) : null;
                } catch {
                    return null;
                }
            }

            function clearNotice() {
                if (noticeTimer) {
                    clearInterval(noticeTimer);
                    noticeTimer = null;
                }
                if (!noticeEl || !noticeTextEl) return;
                noticeEl.hidden = true;
                noticeEl.removeAttribute('data-kind');
                noticeTextEl.textContent = '';
            }

            function showNotice(message, kind = 'error', options = {}) {
                if (!noticeEl || !noticeTextEl) return;
                clearNotice();
                const baseMessage = String(message || 'Something went wrong. Please try again.');
                noticeEl.dataset.kind = kind;
                noticeEl.hidden = false;

                const retrySeconds = Number(options.retryAfter || 0);
                if (retrySeconds > 0 && Number.isFinite(retrySeconds)) {
                    let remaining = Math.ceil(retrySeconds);
                    const updateText = () => {
                        noticeTextEl.textContent = baseMessage + ' (' + remaining + 's)';
                    };
                    updateText();
                    noticeTimer = setInterval(() => {
                        remaining -= 1;
                        if (remaining <= 0) {
                            clearNotice();
                        } else {
                            updateText();
                        }
                    }, 1000);
                } else {
                    noticeTextEl.textContent = baseMessage;
                }
            }

            function buildRequestError(response, data, fallbackMessage) {
                const retryHeader = response ? Number(response.headers.get('Retry-After') || 0) : 0;
                const retryAfter = Number((data && data.retry_after) || retryHeader || 0);
                return {
                    status: response ? response.status : 0,
                    code: (data && data.code) || 'request_failed',
                    message: (data && data.message) || fallbackMessage || 'Request failed.',
                    retryAfter: Number.isFinite(retryAfter) ? retryAfter : 0,
                };
            }

            async function ensureWidgetSession(forceRefresh = false) {
                if (!sessionEndpoint) return '';
                if (!forceRefresh && sessionToken && Date.now() < (sessionExpiresAt - 60000)) {
                    return sessionToken;
                }
                if (sessionPromise && !forceRefresh) {
                    return sessionPromise;
                }

                sessionPromise = (async () => {
                    const headers = {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    };
                    if (widgetToken) headers['X-AI-Support-Widget'] = widgetToken;

                    const response = await fetch(sessionEndpoint, {
                        method: 'POST',
                        credentials: resolveCredentialsMode(sessionEndpoint),
                        headers,
                        body: JSON.stringify({
                            product: root.dataset.product || '',
                        }),
                    });
                    const rawText = await response.text();
                    const data = parseJsonSafe(rawText);
                    if (!response.ok || !data || !data.ok || !data.session_token) {
                        sessionToken = '';
                        sessionExpiresAt = 0;
                        throw buildRequestError(response, data, 'Unable to initialize secure chat session.');
                    }

                    sessionToken = String(data.session_token);
                    const ttlSeconds = Number(data.expires_in || 3600);
                    sessionExpiresAt = Date.now() + (Math.max(60, ttlSeconds) * 1000);
                    return sessionToken;
                })().finally(() => {
                    sessionPromise = null;
                });

                return sessionPromise;
            }

            function resolveRecaptchaTheme() {
                const explicit = root.getAttribute('data-theme');
                if (explicit === 'dark' || explicit === 'light') return explicit;
                if (typeof window.matchMedia === 'function' && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    return 'dark';
                }
                return 'light';
            }

            function loadRecaptchaScript() {
                if (!recaptchaEnabled) return Promise.resolve(null);
                if (!recaptchaSiteKey) {
                    return Promise.reject({
                        status: 503,
                        code: 'recaptcha_not_configured',
                        message: 'Security verification is not configured. Please contact support.',
                        retryAfter: 0,
                    });
                }

                const hasExpectedApi = recaptchaVersion === 'v2'
                    ? Boolean(window.grecaptcha && typeof window.grecaptcha.render === 'function')
                    : Boolean(window.grecaptcha && typeof window.grecaptcha.execute === 'function');
                if (hasExpectedApi) {
                    return Promise.resolve(window.grecaptcha);
                }

                if (recaptchaScriptPromise) {
                    return recaptchaScriptPromise;
                }

                recaptchaScriptPromise = new Promise((resolve, reject) => {
                    let settled = false;
                    const finish = (err) => {
                        if (settled) return;
                        settled = true;
                        clearTimeout(timer);
                        if (err) {
                            recaptchaScriptPromise = null;
                            reject(err);
                            return;
                        }
                        if (window.grecaptcha && typeof window.grecaptcha.ready === 'function') {
                            window.grecaptcha.ready(() => resolve(window.grecaptcha));
                        } else if (window.grecaptcha) {
                            resolve(window.grecaptcha);
                        } else {
                            recaptchaScriptPromise = null;
                            reject({
                                status: 503,
                                code: 'recaptcha_load_failed',
                                message: 'Google reCAPTCHA could not load. Please allow Google reCAPTCHA and try again.',
                                retryAfter: 0,
                            });
                        }
                    };

                    const timer = setTimeout(() => {
                        finish({
                            status: 503,
                            code: 'recaptcha_load_timeout',
                            message: 'Security verification timed out while loading. Please try again.',
                            retryAfter: 0,
                        });
                    }, 12000);

                    const renderParam = recaptchaVersion === 'v2'
                        ? 'explicit'
                        : encodeURIComponent(recaptchaSiteKey);
                    const script = document.createElement('script');
                    script.src = 'https://www.google.com/recaptcha/api.js?render=' + renderParam;
                    script.async = true;
                    script.defer = true;
                    script.dataset.mkRecaptcha = recaptchaVersion;
                    script.onload = () => finish(null);
                    script.onerror = () => finish({
                        status: 503,
                        code: 'recaptcha_load_failed',
                        message: 'Google reCAPTCHA could not load. Check your connection or script blockers.',
                        retryAfter: 0,
                    });
                    document.head.appendChild(script);
                });

                return recaptchaScriptPromise;
            }

            async function ensureV2CheckboxRendered() {
                if (!recaptchaEnabled || recaptchaVersion !== 'v2' || !captchaWrap || !captchaSlot) return;
                const grecaptcha = await loadRecaptchaScript();
                captchaWrap.hidden = false;
                if (recaptchaWidgetId === null && grecaptcha && typeof grecaptcha.render === 'function') {
                    recaptchaWidgetId = grecaptcha.render(captchaSlot, {
                        sitekey: recaptchaSiteKey,
                        theme: resolveRecaptchaTheme(),
                        callback: () => clearNotice(),
                        'expired-callback': () => {
                            showNotice('Verification expired. Please verify again before sending.', 'warn');
                        },
                    });
                }
            }

            async function acquireRecaptchaToken() {
                if (!recaptchaEnabled) return null;
                if (recaptchaVersion === 'v2') {
                    await ensureV2CheckboxRendered();
                    const token = (window.grecaptcha && typeof window.grecaptcha.getResponse === 'function' && recaptchaWidgetId !== null)
                        ? window.grecaptcha.getResponse(recaptchaWidgetId)
                        : '';
                    if (!token) {
                        throw {
                            status: 422,
                            code: 'recaptcha_required',
                            message: 'Please complete the "I\'m not a robot" verification before sending.',
                            retryAfter: 0,
                        };
                    }
                    return token;
                }

                const grecaptcha = await loadRecaptchaScript();
                if (!grecaptcha || typeof grecaptcha.execute !== 'function') {
                    throw {
                        status: 503,
                        code: 'recaptcha_load_failed',
                        message: 'Security verification is not ready yet. Please try again.',
                        retryAfter: 0,
                    };
                }

                return new Promise((resolve, reject) => {
                    grecaptcha.ready(() => {
                        Promise.resolve(grecaptcha.execute(recaptchaSiteKey, { action: 'ai_support_chat' }))
                            .then((token) => {
                                if (!token) {
                                    reject({
                                        status: 403,
                                        code: 'recaptcha_missing',
                                        message: 'Could not obtain security verification token. Please try again.',
                                        retryAfter: 0,
                                    });
                                } else {
                                    resolve(String(token));
                                }
                            })
                            .catch(() => {
                                reject({
                                    status: 503,
                                    code: 'recaptcha_failed',
                                    message: 'Security verification failed to run. Please try again.',
                                    retryAfter: 0,
                                });
                            });
                    });
                });
            }

            function resetRecaptchaV2() {
                if (recaptchaEnabled && recaptchaVersion === 'v2' && recaptchaWidgetId !== null && window.grecaptcha && typeof window.grecaptcha.reset === 'function') {
                    try {
                        window.grecaptcha.reset(recaptchaWidgetId);
                    } catch {}
                }
            }

            // Closing the chat empties it. Questions and answers stay stored on the server.
            function resetChat() {
                chatRun += 1;
                if (activeRequest) {
                    activeRequest.abort();
                    activeRequest = null;
                }
                previousExchange = null;
                ratings.clear();
                clearNotice();
                Array.from(messages.children).forEach((child) => {
                    if (child !== initialWelcomeNode) {
                        child.remove();
                    }
                });
                messages.setAttribute('aria-busy', 'false');
                input.value = '';
                setSending(false);
            }

            function setOpen(open) {
                if (!open && root.classList.contains('open')) {
                    resetChat();
                }
                root.classList.toggle('open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    updatePanelBounds();
                    input.focus();
                    ensureWidgetSession(false).catch(() => {});
                    if (recaptchaEnabled) {
                        if (recaptchaVersion === 'v2') {
                            ensureV2CheckboxRendered().catch((err) => {
                                showNotice((err && err.message) || 'Verification could not load.', 'warn');
                            });
                        } else {
                            loadRecaptchaScript().catch(() => {});
                        }
                    }
                }
            }
            toggle.addEventListener('click', () => setOpen(!root.classList.contains('open')));
            close.addEventListener('click', () => setOpen(false));
            resize.addEventListener('click', () => {
                const expanded = root.classList.toggle('expanded');
                resize.setAttribute('aria-pressed', expanded ? 'true' : 'false');
                resize.setAttribute('aria-label', expanded ? 'Decrease chat size' : 'Increase chat size');
                updatePanelBounds();
            });

            let currentBottom = 22,
                currentEdge = 22,
                currentTopSafe = 16,
                repositionRaf = 0,
                repositionTimer = 0;

            function getFixedOrStickyContainer(el, rect, vh) {
                let node = el;
                while (node && node !== document.body && node !== document.documentElement) {
                    const pos = getComputedStyle(node).position;
                    if (pos === 'fixed') return node;
                    if (pos === 'sticky' && (rect.bottom > vh * 0.55 || rect.top < 140)) return node;
                    node = node.parentElement;
                }
                return null;
            }

            function isVisibleElement(el) {
                let node = el;
                while (node && node !== document.documentElement) {
                    const st = getComputedStyle(node);
                    if (st.display === 'none' || st.visibility === 'hidden' || parseFloat(st.opacity) === 0)
                    return false;
                    node = node.parentElement;
                }
                return true;
            }

            function collectObstacles(vw, vh) {
                const seen = new Set();
                const obstacles = [];
                let topSafe = 16;
                const nodes = new Set();

                if (document.body) {
                    Array.from(document.body.children).forEach((el) => {
                        if (!/^(SCRIPT|STYLE|LINK|META|NOSCRIPT|TEMPLATE)$/i.test(el.tagName)) nodes.add(el);
                    });
                }
                document.querySelectorAll(
                    'a,button,[role="button"],[role="dialog"],[class*="float" i],[class*="fab" i],[class*="buy" i],[class*="chat" i],[class*="support" i],[class*="whatsapp" i],[class*="cookie" i],[class*="banner" i],[class*="sticky" i],[class*="fixed" i]'
                    ).forEach((el) => nodes.add(el));

                const baseEdge = vw <= 480 ? 10 : 22;
                const baseBottom = vw <= 480 ? 10 : 22;
                if (typeof document.elementsFromPoint === 'function') {
                    [
                        [vw - baseEdge - 24, vh - baseBottom - 20],
                        [baseEdge + 24, vh - baseBottom - 20],
                        [vw - baseEdge - 90, vh - baseBottom - 20],
                        [baseEdge + 90, vh - baseBottom - 20],
                    ].forEach(([px, py]) => {
                        if (px >= 0 && px <= vw && py >= 0 && py <= vh) {
                            document.elementsFromPoint(px, py).forEach((el) => {
                                if (el && el !== document.body && el !== document.documentElement) nodes
                                    .add(el);
                            });
                        }
                    });
                }

                nodes.forEach((el) => {
                    if (!el || el === root || root.contains(el) || el.contains(root) || seen.has(el)) return;
                    seen.add(el);
                    const rect = el.getBoundingClientRect();
                    if (rect.width < 8 || rect.height < 8) return;
                    if (rect.right <= 0 || rect.left >= vw || rect.bottom <= 0 || rect.top >= vh) return;
                    if (rect.width >= vw * 0.9 && rect.height >= vh * 0.9) return;
                    if (getComputedStyle(el).pointerEvents === 'none') return;
                    const anchor = getFixedOrStickyContainer(el, rect, vh);
                    if (!anchor || !isVisibleElement(el)) return;

                    if (rect.top <= 16 && rect.bottom <= 140 && rect.width >= vw * 0.45) {
                        topSafe = Math.max(topSafe, Math.ceil(rect.bottom) + 12);
                        return;
                    }
                    obstacles.push({
                        left: rect.left,
                        right: rect.right,
                        top: rect.top,
                        bottom: rect.bottom
                    });
                });

                return {
                    obstacles,
                    topSafe
                };
            }

            function updatePanelBounds() {
                const vh = window.innerHeight || document.documentElement.clientHeight || 800;
                const vw = window.innerWidth || document.documentElement.clientWidth || 1280;
                const tr = toggle.getBoundingClientRect();
                const th = Math.max(44, Math.ceil(tr.height) || 44);
                const maxH = Math.max(220, Math.floor(vh - currentBottom - th - 16 - currentTopSafe));
                const maxW = Math.max(260, Math.floor(vw - currentEdge - (vw <= 480 ? 20 : 22)));
                root.style.setProperty('--mk-panel-max-h', maxH + 'px');
                root.style.setProperty('--mk-panel-max-w', maxW + 'px');
            }

            function reposition() {
                if (root.dataset.autoPosition === '0') return;
                const vw = window.innerWidth || document.documentElement.clientWidth;
                const vh = window.innerHeight || document.documentElement.clientHeight;
                if (!vw || !vh) return;
                const tr = toggle.getBoundingClientRect();
                if (tr.width === 0 && tr.height === 0) return;

                const tw = Math.max(44, Math.ceil(tr.width) || 104);
                const th = Math.max(44, Math.ceil(tr.height) || 44);
                const baseEdge = vw <= 480 ? 10 : 22;
                const baseBottom = vw <= 480 ? 10 : 22;
                const gap = 12;
                const preferred = root.dataset.position === 'bottom-left' ? 'left' : 'right';
                const other = preferred === 'right' ? 'left' : 'right';
                const {
                    obstacles,
                    topSafe
                } = collectObstacles(vw, vh);
                currentTopSafe = topSafe;

                function buildSlot(side, edgeOffset, bottomOffset) {
                    const e = Math.round(edgeOffset);
                    const b = Math.round(bottomOffset);
                    const top = vh - b - th;
                    const bottom = vh - b;
                    const left = side === 'left' ? e : vw - e - tw;
                    const right = left + tw;
                    if (top < topSafe + 16 || left < 8 || right > vw - 8) return null;
                    return {
                        side,
                        edgeOffset: e,
                        bottomOffset: b,
                        left,
                        right,
                        top,
                        bottom
                    };
                }

                function evaluate(slot) {
                    const conflicts = [];
                    let overlapArea = 0;
                    obstacles.forEach((o) => {
                        const x1 = Math.max(slot.left, o.left - gap);
                        const x2 = Math.min(slot.right, o.right + gap);
                        const y1 = Math.max(slot.top, o.top - gap);
                        const y2 = Math.min(slot.bottom, o.bottom + gap);
                        if (x2 > x1 && y2 > y1) {
                            conflicts.push(o);
                            overlapArea += (x2 - x1) * (y2 - y1);
                        }
                    });
                    return {
                        slot,
                        conflicts,
                        overlapArea
                    };
                }

                const candidates = [];

                function addSideCandidates(side) {
                    const base = buildSlot(side, baseEdge, baseBottom);
                    if (!base) return;
                    candidates.push(base);

                    // 1) Stack vertically above obstacles along this edge
                    let curBottom = baseBottom;
                    for (let i = 0; i < 4; i++) {
                        const s = buildSlot(side, baseEdge, curBottom);
                        if (!s) break;
                        const {
                            conflicts
                        } = evaluate(s);
                        if (!conflicts.length) break;
                        const minTop = Math.min(...conflicts.map((o) => o.top));
                        const nextBottom = Math.ceil(vh - minTop + gap);
                        if (nextBottom <= curBottom || nextBottom > Math.min(260, vh * 0.36)) break;
                        const stepped = buildSlot(side, baseEdge, nextBottom);
                        if (stepped) candidates.push(stepped);
                        curBottom = nextBottom;
                    }

                    // 2) Shift horizontally inward along the bottom edge
                    let curEdge = baseEdge;
                    for (let i = 0; i < 3; i++) {
                        const s = buildSlot(side, curEdge, baseBottom);
                        if (!s) break;
                        const {
                            conflicts
                        } = evaluate(s);
                        if (!conflicts.length) break;
                        const nextEdge = side === 'right' ?
                            Math.ceil(vw - Math.min(...conflicts.map((o) => o.left)) + gap) :
                            Math.ceil(Math.max(...conflicts.map((o) => o.right)) + gap);
                        if (nextEdge <= curEdge || nextEdge > Math.min(320, vw * 0.45)) break;
                        const shifted = buildSlot(side, nextEdge, baseBottom);
                        if (shifted) candidates.push(shifted);
                        curEdge = nextEdge;
                    }
                }

                addSideCandidates(preferred);
                addSideCandidates(other);

                let best = null;
                let bestArea = Infinity;
                for (const slot of candidates) {
                    const {
                        overlapArea
                    } = evaluate(slot);
                    if (overlapArea === 0) {
                        best = slot;
                        bestArea = 0;
                        break;
                    }
                    if (overlapArea < bestArea) {
                        bestArea = overlapArea;
                        best = slot;
                    }
                }

                if (!best) best = {
                    side: preferred,
                    edgeOffset: baseEdge,
                    bottomOffset: baseBottom
                };
                currentBottom = best.bottomOffset;
                currentEdge = best.edgeOffset;
                root.style.setProperty('--mk-pos-bottom', best.bottomOffset + 'px');
                root.style.setProperty('--mk-pos-inline', best.edgeOffset + 'px');
                root.setAttribute('data-resolved-side', best.side);
                updatePanelBounds();
            }

            function scheduleReposition(delay = 0) {
                if (root.classList.contains('open')) return;
                if (delay > 0) {
                    clearTimeout(repositionTimer);
                    repositionTimer = setTimeout(() => scheduleReposition(0), delay);
                    return;
                }
                cancelAnimationFrame(repositionRaf);
                repositionRaf = requestAnimationFrame(reposition);
            }

            reposition();
            requestAnimationFrame(() => {
                reposition();
                root.setAttribute('data-pos-ready', '1');
            });
            window.addEventListener('load', () => scheduleReposition(0), {
                once: true
            });
            window.addEventListener('resize', () => {
                if (root.classList.contains('open')) updatePanelBounds();
                else scheduleReposition(0);
            });
            if (typeof MutationObserver !== 'undefined' && document.body) {
                const observer = new MutationObserver((mutations) => {
                    for (const m of mutations) {
                        if (m.target && m.target !== root && !root.contains(m.target)) {
                            scheduleReposition(120);
                            break;
                        }
                    }
                });
                observer.observe(document.body, {
                    childList: true,
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['class', 'style', 'hidden']
                });
            }

            function reportCopy(button, ok) {
                const tip = button.nextElementSibling;
                if (!tip) return;
                clearTimeout(copyTimers.get(button));
                button.removeAttribute('data-copied');
                button.removeAttribute('data-failed');
                let message = ok ? 'Copied' : 'Copy failed';
                if (message === lastAnnouncement) message += '\u00A0';
                lastAnnouncement = message;
                tip.textContent = '';
                void button.offsetWidth;
                button.setAttribute(ok ? 'data-copied' : 'data-failed', '');
                requestAnimationFrame(() => {
                    tip.textContent = message;
                });
                copyTimers.set(button, setTimeout(() => {
                    button.removeAttribute('data-copied');
                    button.removeAttribute('data-failed');
                    tip.textContent = '';
                }, 1800));
            }

            function legacyCopy(text) {
                const prev = document.activeElement;
                const field = Object.assign(document.createElement('textarea'), {
                    value: text
                });
                field.setAttribute('readonly', '');
                field.style.cssText = 'position:fixed;inset-block-start:0;opacity:0';
                document.body.append(field);
                field.select();
                try {
                    return typeof document.execCommand === 'function' && document.execCommand('copy');
                } catch {
                    return false;
                } finally {
                    field.remove();
                    prev?.focus({
                        preventScroll: true
                    });
                }
            }

            async function copyTarget(button, target) {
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
                if (event.command === '--copy' && event.source && root.contains(event.source) && event.target) {
                    copyTarget(event.source, event.target);
                }
            }, true);
            if (!('CommandEvent' in window)) {
                root.addEventListener('click', (event) => {
                    if (event.defaultPrevented) return;
                    const button = event.target.closest('button[command="--copy"]');
                    if (!button) return;
                    const target = document.getElementById(button.getAttribute('commandfor') || '');
                    if (target) copyTarget(button, target);
                });
            }

            function safeHref(href) {
                try {
                    const u = new URL(href, window.location.origin);
                    return (u.protocol === 'https:' || u.protocol === 'http:') ? u.href : null;
                } catch {
                    return null;
                }
            }

            function createExternalLinkIcon() {
                return createSvgIcon('mk-link-icon', [
                    ['path', {
                        d: 'M7 17 17 7'
                    }],
                    ['path', {
                        d: 'M8 7h9v9'
                    }],
                ]);
            }

            function appendInline(parent, text) {
                const parts = text.split(/(\*\*[^*]+\*\*|`[^`]+`|\[[^\]]+\]\([^)\s]+\))/g);
            parts.forEach(part => {
                if (!part) return;
                if (part.startsWith('**') && part.endsWith('**') && part.length > 4) {
                    const s = document.createElement('strong');
                    s.textContent = part.slice(2, -2);
                    parent.appendChild(s);
                } else if (part.startsWith('`') && part.endsWith('`') && part.length > 2) {
                    const c = document.createElement('code');
                    c.className = 'mk-inline-code';
                    c.textContent = part.slice(1, -1);
                    parent.appendChild(c);
                } else {
                    const m = part.match(/^\[([^\]]+)\]\(([^)\s]+)\)$/);
                    const url = m ? safeHref(m[2]) : null;
                    if (m && url) {
                        const a = document.createElement('a');
                        a.href = url;
                        a.className = 'mk-link-btn mk-link-inline';
                        a.target = '_blank';
                        a.rel = 'noopener noreferrer';
                        const label = document.createElement('span');
                        label.textContent = m[1];
                        a.append(label, createExternalLinkIcon());
                        parent.appendChild(a);
                    } else {
                        parent.appendChild(document.createTextNode(part));
                    }
                }
            });
        }

        function createSvgIcon(cls, paths) {
            const ns = 'http://www.w3.org/2000/svg';
            const svg = document.createElementNS(ns, 'svg');
            svg.setAttribute('aria-hidden', 'true');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('stroke-width', '2');
            svg.setAttribute('stroke-linecap', 'round');
            svg.setAttribute('stroke-linejoin', 'round');
            if (cls) svg.setAttribute('class', cls);
            paths.forEach(([tag, attrs]) => {
                const node = document.createElementNS(ns, tag);
                Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, v));
                svg.appendChild(node);
            });
            return svg;
        }

        function dedentCode(raw) {
            const trimmed = String(raw || '').replace(/^[ \t]*\n/, '').replace(/\n[ \t]*$/, '');
            const lines = trimmed.split('\n');
            const indents = lines.filter(l => l.trim().length > 0).map(l => l.match(/^[ \t]*/)[0].length);
            const minIndent = indents.length ? Math.min(...indents) : 0;
            return (minIndent > 0 ? lines.map(l => l.slice(minIndent)) : lines).join('\n').trimEnd();
        }

        function renderCodeBlock(container, lang, code) {
            const cleanLang = (lang || 'code').replace(/[^a-z0-9_-]/gi, '').toLowerCase() || 'code';
            const id = 'mk-code-' + (++codeSeq);
            const wrap = document.createElement('div');
            wrap.className = 'mk-code-block';

            const head = document.createElement('div');
            head.className = 'mk-code-head';
            const langEl = document.createElement('span');
            langEl.className = 'mk-code-lang';
            langEl.textContent = cleanLang;

            const copyBox = document.createElement('span');
            copyBox.className = 'mk-copy';

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mk-copy-btn';
            btn.setAttribute('command', '--copy');
            btn.setAttribute('commandfor', id);
            const isShell = /^(ba)?sh$|^shell$|^zsh$|^console$|^cmd$/.test(cleanLang);
            btn.setAttribute('aria-label', isShell ? 'Copy ' + cleanLang + ' command' : 'Copy ' + cleanLang +
                ' snippet');

            const idleState = document.createElement('span');
            idleState.className = 'mk-copy-state mk-copy-idle';
            idleState.appendChild(createSvgIcon('mk-copy-icon', [
                ['rect', {
                    x: '9',
                    y: '9',
                    width: '13',
                    height: '13',
                    rx: '2',
                    ry: '2'
                }],
                ['path', {
                    d: 'M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1'
                }],
            ]));
            const btnLabel = document.createElement('span');
            btnLabel.textContent = 'Copy';
            idleState.appendChild(btnLabel);

            const doneState = document.createElement('span');
            doneState.className = 'mk-copy-state mk-copy-done';
            doneState.setAttribute('aria-hidden', 'true');
            doneState.appendChild(createSvgIcon('mk-check-icon', [
                ['polyline', {
                    points: '20 6 9 17 4 12'
                }],
            ]));
            const doneLabel = document.createElement('span');
            doneLabel.textContent = 'Copied';
            doneState.appendChild(doneLabel);

            const errState = document.createElement('span');
            errState.className = 'mk-copy-state mk-copy-err';
            errState.setAttribute('aria-hidden', 'true');
            const errLabel = document.createElement('span');
            errLabel.textContent = 'Failed';
            errState.appendChild(errLabel);

            btn.append(idleState, doneState, errState);

            const tip = document.createElement('span');
            tip.className = 'mk-copy-tip mk-sr-only';
            tip.setAttribute('role', 'status');

            copyBox.append(btn, tip);
            head.append(langEl, copyBox);

            const pre = document.createElement('pre');
            pre.setAttribute('tabindex', '0');
            const codeEl = document.createElement('code');
            codeEl.id = id;
            codeEl.textContent = dedentCode(code);
            pre.appendChild(codeEl);

            wrap.append(head, pre);
            container.appendChild(wrap);
        }

        function renderTextSegment(container, segment) {
            const lines = segment.replace(/\r\n?/g, '\n').split('\n');
            let list = null,
                listType = null,
                para = [];

            function flushPara() {
                if (!para.length) return;
                const p = document.createElement('p');
                para.forEach((line, idx) => {
                    if (idx > 0) p.appendChild(document.createElement('br'));
                    appendInline(p, line);
                });
                if (p.childNodes.length === 1 && p.firstElementChild?.classList.contains('mk-link-btn')) {
                    p.firstElementChild.classList.remove('mk-link-inline');
                    p.firstElementChild.classList.add('mk-link-standalone');
                }
                container.appendChild(p);
                para = [];
            }

            function flushList() {
                list = null;
                listType = null;
            }

            lines.forEach(rawLine => {
                const line = rawLine.trimEnd();
                const trimmed = line.trim();
                if (!trimmed) {
                    flushPara();
                    flushList();
                    return;
                }
                if (/^---+$/.test(trimmed)) {
                    flushPara();
                    flushList();
                    return;
                }
                const heading = trimmed.match(/^#{1,6}\s+(.+)$/);
                if (heading) {
                    flushPara();
                    flushList();
                    const h = document.createElement('p');
                    h.className = 'mk-heading';
                    appendInline(h, heading[1]);
                    container.appendChild(h);
                    return;
                }
                const ol = trimmed.match(/^(\d+)\.\s+(.+)$/);
                const ul = trimmed.match(/^[-*]\s+(.+)$/);
                if (ol || ul) {
                    flushPara();
                    const type = ol ? 'ol' : 'ul';
                    if (!list || listType !== type) {
                        list = document.createElement(type);
                        if (ol && Number(ol[1]) > 1) list.start = Number(ol[1]);
                        listType = type;
                        container.appendChild(list);
                    }
                    const li = document.createElement('li');
                    appendInline(li, (ol ? ol[2] : ul[1]));
                    list.appendChild(li);
                    return;
                }
                flushList();
                para.push(trimmed);
            });
            flushPara();
        }

        function renderAssistantMarkdown(container, text) {
            const norm = String(text || '').replace(/\r\n?/g, '\n');
            const fence = /```([a-z0-9_-]*)[ \t]*\n([\s\S]*?)```/gi;
                let lastIndex = 0,
                    match;
                while ((match = fence.exec(norm)) !== null) {
                    if (match.index > lastIndex) {
                        renderTextSegment(container, norm.slice(lastIndex, match.index));
                    }
                    renderCodeBlock(container, match[1], match[2]);
                    lastIndex = fence.lastIndex;
                }
                if (lastIndex < norm.length) {
                    renderTextSegment(container, norm.slice(lastIndex));
                }
            }

            async function sendFeedback(messageId, token, rating) {
                const attempt = async (forceRefresh) => {
                    const activeSession = await ensureWidgetSession(forceRefresh);
                    const headers = {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    };
                    if (widgetToken) headers['X-AI-Support-Widget'] = widgetToken;
                    if (activeSession) headers['X-AI-Support-Session'] = activeSession;
                    if (tenantClaim) headers['X-AI-Support-Tenant'] = tenantClaim;
                    const response = await fetch(feedbackEndpoint, {
                        method: 'POST',
                        credentials: resolveCredentialsMode(feedbackEndpoint),
                        headers,
                        body: JSON.stringify({
                            product: root.dataset.product || '',
                            message_id: messageId,
                            message_token: token,
                            rating,
                        }),
                    });
                    return { response, data: parseJsonSafe(await response.text()) };
                };

                let { response, data } = await attempt(false);
                if (response.status === 403 && data && data.code === 'invalid_session') {
                    ({ response, data } = await attempt(true));
                }
                if (!response.ok || !data || !data.ok) {
                    throw buildRequestError(response, data, 'Your feedback could not be saved. Please try again.');
                }
            }

            function createFeedbackControls(messageId, token) {
                const box = document.createElement('div');
                box.className = 'mk-feedback';
                box.setAttribute('role', 'group');
                box.setAttribute('aria-label', 'Was this answer helpful?');
                box.dataset.messageId = String(messageId);

                const status = document.createElement('span');
                status.className = 'mk-sr-only';
                status.setAttribute('role', 'status');

                const thumb = 'M7 10v12M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z';
                let current = null;
                let busy = false;

                const buttons = [['like', 'Like'], ['dislike', 'Dislike']].map(([value, label]) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'mk-feedback-btn';
                    button.dataset.rating = value;
                    button.title = label;
                    button.setAttribute('aria-label', label);
                    button.setAttribute('aria-pressed', 'false');
                    const icon = createSvgIcon('', [['path', { d: thumb }]]);
                    if (value === 'dislike') icon.style.transform = 'rotate(180deg)';
                    button.appendChild(icon);
                    button.addEventListener('click', async () => {
                        if (busy) return;
                        busy = true;
                        const previous = current;
                        // Pressing the active choice again withdraws it.
                        show(current === value ? null : value);
                        status.textContent = '';
                        clearNotice();
                        try {
                            await sendFeedback(messageId, token, current);
                            ratings.set(messageId, current);
                            // The same stored answer can appear twice; it has one rating.
                            messages.querySelectorAll('.mk-feedback').forEach((other) => {
                                if (other !== box && other.dataset.messageId === box.dataset.messageId) {
                                    other.showRating(current);
                                }
                            });
                            status.textContent = current ? 'Thanks for your feedback.' : 'Feedback removed.';
                        } catch (err) {
                            show(previous);
                            showNotice((err && err.message) || 'Your feedback could not be saved. Please try again.', 'warn', {
                                retryAfter: err && err.retryAfter ? err.retryAfter : 0,
                            });
                        } finally {
                            busy = false;
                        }
                    });
                    return button;
                });

                function show(value) {
                    current = value;
                    buttons.forEach((b) => b.setAttribute('aria-pressed', b.dataset.rating === value ? 'true' : 'false'));
                }

                box.append(...buttons, status);
                box.showRating = show;
                show(ratings.get(messageId) || null);
                return box;
            }

            function add(text, role, sources = [], rateable = null) {
                const el = document.createElement('div');
                el.className = 'mk-msg ' + role;
                if (role === 'assistant') {
                    renderAssistantMarkdown(el, text);
                } else {
                    el.textContent = text;
                }
                if (sources.length) {
                    const box = document.createElement('span');
                    box.className = 'mk-sources';
                    sources.forEach(s => {
                        const url = safeHref(s.url);
                        if (!url) return;
                        const a = document.createElement('a');
                        a.href = url;
                        a.className = 'mk-link-btn mk-link-standalone';
                        a.target = '_blank';
                        a.rel = 'noopener noreferrer';
                        const label = document.createElement('span');
                        label.textContent = s.title;
                        a.append(label, createExternalLinkIcon());
                        box.appendChild(a)
                    });
                    if (box.childNodes.length) el.appendChild(box)
                }
                if (feedbackEndpoint && rateable && rateable.messageId && rateable.token) {
                    el.appendChild(createFeedbackControls(rateable.messageId, rateable.token));
                }
                messages.appendChild(el);
                messages.scrollTop = messages.scrollHeight;
                return el;
            }
            function createLoadingBubble() {
                const el = document.createElement('div');
                el.className = 'mk-msg assistant mk-loading';
                el.setAttribute('role', 'progressbar');
                el.setAttribute('aria-label', 'Preparing an answer');

                const dots = document.createElement('span');
                dots.className = 'mk-dots';
                dots.setAttribute('aria-hidden', 'true');
                for (let i = 0; i < 3; i++) {
                    dots.appendChild(document.createElement('span'));
                }
                el.appendChild(dots);

                return el;
            }

            let isSending = false;
            const submitBtn = form.querySelector('button[type="submit"]') || form.querySelector('button');

            function setSending(sending) {
                isSending = sending;
                input.disabled = sending;
                if (submitBtn) submitBtn.disabled = sending;
            }

            async function sendWidgetChatRequest(question, activeSessionToken, recaptchaToken, signal) {
                const headers = {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                };
                if (widgetToken) headers['X-AI-Support-Widget'] = widgetToken;
                if (activeSessionToken) headers['X-AI-Support-Session'] = activeSessionToken;
                if (tenantClaim) headers['X-AI-Support-Tenant'] = tenantClaim;

                const payload = {
                    product: root.dataset.product || '',
                    message: question,
                };
                if (previousExchange) {
                    payload.previous_message_id = previousExchange.messageId;
                    payload.previous_message_token = previousExchange.token;
                }
                if (recaptchaToken) {
                    payload.recaptcha_token = recaptchaToken;
                }

                const fetchOptions = {
                    method: 'POST',
                    credentials: resolveCredentialsMode(chatEndpoint),
                    headers,
                    body: JSON.stringify(payload),
                };
                if (signal) fetchOptions.signal = signal;

                const response = await fetch(chatEndpoint, fetchOptions);
                const rawText = await response.text();
                const data = parseJsonSafe(rawText);

                return { response, data };
            }

            form.addEventListener('submit', async e => {
                e.preventDefault();
                if (isSending) return;
                const question = input.value.trim();
                if (!question) return;

                clearNotice();
                setSending(true);
                const run = chatRun;

                let userBubble = null;
                let pending = null;
                const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
                const timeoutId = controller ? setTimeout(() => controller.abort(), 90000) : null;
                activeRequest = controller;

                try {
                    let activeSession = await ensureWidgetSession(false);
                    let recaptchaToken = await acquireRecaptchaToken();
                    // The chat was closed while waiting: send nothing.
                    if (run !== chatRun) return;

                    userBubble = add(question, 'user');
                    input.value = '';
                    messages.setAttribute('aria-busy', 'true');
                    pending = createLoadingBubble();
                    messages.appendChild(pending);
                    messages.scrollTop = messages.scrollHeight;

                    let { response, data } = await sendWidgetChatRequest(
                        question,
                        activeSession,
                        recaptchaToken,
                        controller ? controller.signal : null
                    );

                    // Transparently refresh expired anonymous session once without disturbing user
                    if (response.status === 403 && data && data.code === 'invalid_session') {
                        activeSession = await ensureWidgetSession(true);
                        if (recaptchaEnabled && recaptchaVersion === 'v3') {
                            recaptchaToken = await acquireRecaptchaToken();
                        }
                        ({ response, data } = await sendWidgetChatRequest(
                            question,
                            activeSession,
                            recaptchaToken,
                            controller ? controller.signal : null
                        ));
                    }

                    if (run !== chatRun) return;

                    if (!response.ok || !data || typeof data.answer !== 'string') {
                        throw buildRequestError(response, data, 'Sorry, support is temporarily unavailable. Please try again.');
                    }

                    const rateable = { messageId: data.message_id, token: data.message_token };
                    previousExchange = rateable.messageId && rateable.token ? rateable : null;
                    if (pending) pending.remove();
                    messages.setAttribute('aria-busy', 'false');
                    add(data.answer, 'assistant', Array.isArray(data.sources) ? data.sources : [], rateable);
                    resetRecaptchaV2();
                } catch (err) {
                    if (run !== chatRun) return;
                    if (pending) pending.remove();
                    if (userBubble && userBubble.isConnected) {
                        userBubble.remove();
                    }
                    messages.setAttribute('aria-busy', 'false');

                    const code = err && err.code ? String(err.code) : '';
                    const isTimeout = err && err.name === 'AbortError';
                    const message = isTimeout
                        ? 'Request timed out. Please try again.'
                        : ((err && err.message) || 'Sorry, support is temporarily unavailable. Please try again.');

                    if (!input.value.trim()) {
                        input.value = question;
                    }

                    const kind = (err && (err.status === 429 || code === 'recaptcha_required'))
                        ? 'warn'
                        : 'error';
                    showNotice(message, kind, {
                        retryAfter: err && err.retryAfter ? err.retryAfter : 0,
                    });

                    if (code.startsWith('recaptcha_') && code !== 'recaptcha_required') {
                        resetRecaptchaV2();
                    }
                } finally {
                    if (timeoutId) clearTimeout(timeoutId);
                    // A closed chat has already been reset; leave its successor alone.
                    if (run === chatRun) {
                        activeRequest = null;
                        if (pending && pending.isConnected) pending.remove();
                        messages.querySelectorAll('.mk-loading').forEach((node) => node.remove());
                        messages.setAttribute('aria-busy', 'false');
                        setSending(false);
                        if (root.classList.contains('open')) {
                            input.focus();
                        }
                    }
                }
            });
        })();
    </script>
@endif
