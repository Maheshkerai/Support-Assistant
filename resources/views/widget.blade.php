@if ($visible)
    @php
        $launcherShowLabel = (bool) ($showLabel ?? true);
        $launcherAriaLabel = trim((string) ($title ?? '')) !== '' ? (string) $title : 'Open support chat';
    @endphp
    <div id="mk-ai-support" data-product="{{ $product }}" data-position="{{ $position ?? 'bottom-right' }}"
        data-launcher="{{ $launcherShowLabel ? 'icon-text' : 'icon' }}" data-widget-token="{{ $widgetToken ?? '' }}"
        data-endpoint="{{ url('/' . trim(config('ai-support.api_prefix', 'api/ai-support'), '/') . '/chat') }}"
        style="--mk-ai-color:{{ $color }}" {{ $attributes }}>
        <style>
            #mk-ai-support {
                --mk-panel-bg: #fff;
                --mk-panel-border: #dde2e8;
                --mk-text: #1e293b;
                --mk-text-muted: #64748b;
                --mk-msg-bg: #f1f5f9;
                --mk-msg-text: #1e293b;
                --mk-user-bg: #e3efff;
                --mk-user-text: #0f172a;
                --mk-inline-code-bg: #e2e8f0;
                --mk-inline-code-text: #0f172a;
                --mk-code-bg: #0f172a;
                --mk-code-head: #1e293b;
                --mk-code-border: #1e293b;
                --mk-sources-border: #e2e8f0;
                --mk-link: #1557bd;
                --mk-footer-bg: #fff;
                --mk-footer-border: #e2e8f0;
                --mk-input-bg: #fff;
                --mk-input-text: #1e293b;
                --mk-input-border: #cbd5e1;
                --mk-shadow: 0 10px 35px rgba(0, 0, 0, .2);
                --mk-toggle-shadow: 0 6px 20px rgba(15, 23, 42, .22);
                --mk-toggle-ring: rgba(15, 23, 42, .08);
                --mk-focus-ring: #1d4ed8;
                --mk-scheme: light;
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

            @media(prefers-color-scheme:dark) {
                #mk-ai-support:not([data-theme="light"]):not([data-theme="light"] *) {
                    --mk-panel-bg: #111827;
                    --mk-panel-border: #263244;
                    --mk-text: #e2e8f0;
                    --mk-text-muted: #94a3b8;
                    --mk-msg-bg: #1e293b;
                    --mk-msg-text: #e2e8f0;
                    --mk-user-bg: #1d3a5f;
                    --mk-user-text: #f1f5f9;
                    --mk-inline-code-bg: #334155;
                    --mk-inline-code-text: #f1f5f9;
                    --mk-code-bg: #090e1a;
                    --mk-code-head: #162032;
                    --mk-code-border: #334155;
                    --mk-sources-border: #334155;
                    --mk-link: #60a5fa;
                    --mk-footer-bg: #111827;
                    --mk-footer-border: #263244;
                    --mk-input-bg: #0b1220;
                    --mk-input-text: #f1f5f9;
                    --mk-input-border: #334155;
                    --mk-shadow: 0 12px 38px rgba(0, 0, 0, .55);
                    --mk-toggle-shadow: 0 8px 24px rgba(0, 0, 0, .62);
                    --mk-toggle-ring: rgba(255, 255, 255, .22);
                    --mk-focus-ring: #93c5fd;
                    --mk-scheme: dark
                }
            }

            :where([data-theme="light"]) #mk-ai-support,#mk-ai-support[data-theme="light"] {
                --mk-panel-bg: #fff;
                --mk-panel-border: #dde2e8;
                --mk-text: #1e293b;
                --mk-text-muted: #64748b;
                --mk-msg-bg: #f1f5f9;
                --mk-msg-text: #1e293b;
                --mk-user-bg: #e3efff;
                --mk-user-text: #0f172a;
                --mk-inline-code-bg: #e2e8f0;
                --mk-inline-code-text: #0f172a;
                --mk-code-bg: #0f172a;
                --mk-code-head: #1e293b;
                --mk-code-border: #1e293b;
                --mk-sources-border: #e2e8f0;
                --mk-link: #1557bd;
                --mk-footer-bg: #fff;
                --mk-footer-border: #e2e8f0;
                --mk-input-bg: #fff;
                --mk-input-text: #1e293b;
                --mk-input-border: #cbd5e1;
                --mk-shadow: 0 10px 35px rgba(0, 0, 0, .2);
                --mk-toggle-shadow: 0 6px 20px rgba(15, 23, 42, .22);
                --mk-toggle-ring: rgba(15, 23, 42, .08);
                --mk-focus-ring: #1d4ed8;
                --mk-scheme: only light
            }

            :where([data-theme="dark"]) #mk-ai-support,#mk-ai-support[data-theme="dark"] {
                --mk-panel-bg: #111827;
                --mk-panel-border: #263244;
                --mk-text: #e2e8f0;
                --mk-text-muted: #94a3b8;
                --mk-msg-bg: #1e293b;
                --mk-msg-text: #e2e8f0;
                --mk-user-bg: #1d3a5f;
                --mk-user-text: #f1f5f9;
                --mk-inline-code-bg: #334155;
                --mk-inline-code-text: #f1f5f9;
                --mk-code-bg: #090e1a;
                --mk-code-head: #162032;
                --mk-code-border: #334155;
                --mk-sources-border: #334155;
                --mk-link: #60a5fa;
                --mk-footer-bg: #111827;
                --mk-footer-border: #263244;
                --mk-input-bg: #0b1220;
                --mk-input-text: #f1f5f9;
                --mk-input-border: #334155;
                --mk-shadow: 0 12px 38px rgba(0, 0, 0, .55);
                --mk-toggle-shadow: 0 8px 24px rgba(0, 0, 0, .62);
                --mk-toggle-ring: rgba(255, 255, 255, .22);
                --mk-focus-ring: #93c5fd;
                --mk-scheme: only dark
            }

            #mk-ai-support[data-position="bottom-left"]:not([data-resolved-side="right"]),
            #mk-ai-support[data-resolved-side="left"] {
                right: auto;
                left: calc(var(--mk-pos-inline) + env(safe-area-inset-left, 0px));
                align-items: flex-start
            }

            #mk-ai-support .mk-toggle {
                background: var(--mk-ai-color);
                color: #fff;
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
                color-scheme: var(--mk-scheme);
                width: 360px;
                height: 480px;
                max-width: var(--mk-panel-max-w);
                max-height: var(--mk-panel-max-h);
                background: var(--mk-panel-bg);
                color: var(--mk-text);
                border: 1px solid var(--mk-panel-border);
                border-radius: 14px;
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
                background: var(--mk-ai-color);
                color: #fff;
                padding: 10px 12px 10px 14px;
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
                gap: 4px
            }

            #mk-ai-support .mk-head-btn {
                background: transparent;
                color: #fff;
                border: 0;
                border-radius: 8px;
                min-inline-size: 32px;
                min-block-size: 32px;
                padding: 4px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                opacity: .9
            }

            #mk-ai-support .mk-head-btn:hover {
                background: #ffffff24;
                opacity: 1
            }

            #mk-ai-support .mk-head-btn:focus-visible {
                outline: 2px solid #fff;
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
                padding: 12px;
                overflow: auto;
                flex: 1;
                background: var(--mk-panel-bg)
            }

            #mk-ai-support .mk-msg {
                padding: 10px 12px;
                margin: 8px 0;
                border-radius: 10px;
                overflow-wrap: anywhere;
                line-height: 1.55;
                background: var(--mk-msg-bg);
                color: var(--mk-msg-text)
            }

            #mk-ai-support .mk-msg.user {
                background: var(--mk-user-bg);
                color: var(--mk-user-text);
                text-align: right;
                white-space: pre-wrap;
                margin-inline-start: 28px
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
                align-items: center;
                gap: 6px
            }

            #mk-ai-support .mk-copy-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 4px;
                min-inline-size: 28px;
                min-block-size: 28px;
                padding: 3px 8px;
                border: 1px solid #475569;
                border-radius: 6px;
                background: var(--mk-code-bg);
                color: #e2e8f0;
                font-size: 12px;
                cursor: pointer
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
                display: block
            }

            #mk-ai-support .mk-copy-btn .mk-check-icon {
                display: none;
                color: #4ade80
            }

            #mk-ai-support .mk-copy-btn[data-copied] .mk-copy-icon {
                display: none
            }

            #mk-ai-support .mk-copy-btn[data-copied] .mk-check-icon {
                display: block
            }

            #mk-ai-support .mk-copy-tip {
                font-size: 11px;
                color: #86efac;
                opacity: 0;
                transition: opacity .15s ease;
                white-space: nowrap
            }

            #mk-ai-support .mk-copy-btn[data-copied]+.mk-copy-tip {
                opacity: 1
            }

            #mk-ai-support .mk-copy-btn[data-failed]+.mk-copy-tip {
                opacity: 1;
                color: #fca5a5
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

            #mk-ai-support .mk-sources {
                font-size: 12px;
                display: block;
                margin-top: 8px;
                padding-top: 6px;
                border-top: 1px solid var(--mk-sources-border)
            }

            #mk-ai-support .mk-sources a {
                display: block;
                color: var(--mk-link);
                margin: 4px 0;
                text-decoration: underline
            }

            #mk-ai-support form {
                display: flex;
                gap: 6px;
                padding: 10px;
                border-top: 1px solid var(--mk-footer-border);
                background: var(--mk-footer-bg)
            }

            #mk-ai-support input {
                min-width: 0;
                flex: 1;
                padding: 10px;
                border: 1px solid var(--mk-input-border);
                border-radius: 8px;
                font: inherit;
                background: var(--mk-input-bg);
                color: var(--mk-input-text)
            }

            #mk-ai-support input::placeholder {
                color: var(--mk-text-muted);
                opacity: 1
            }

            #mk-ai-support form button {
                background: var(--mk-ai-color);
                color: #fff;
                border: 0;
                border-radius: 8px;
                min-inline-size: 44px;
                min-block-size: 40px;
                padding: 0 14px;
                cursor: pointer;
                font: inherit;
                font-weight: 600
            }

            #mk-ai-support button:disabled {
                opacity: .5;
                cursor: wait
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

                #mk-ai-support .mk-head-btn {
                    border: 1px solid ButtonText
                }
            }

            @media(prefers-reduced-motion:reduce) {

                #mk-ai-support,
                #mk-ai-support .mk-panel,
                #mk-ai-support .mk-copy-tip {
                    transition: none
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
                <span class="mk-head-brand"><svg class="mk-head-icon" aria-hidden="true">
                        <use href="#mk-ai-support-icon" />
                    </svg><strong>{{ $title }}</strong></span>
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
            <div class="mk-messages" aria-live="polite">
                <div class="mk-msg assistant">
                    <p>{{ $welcome }}</p>
                </div>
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
                messages = root.querySelector('.mk-messages');
            let conversation = null;
            let codeSeq = 0;
            let lastAnnouncement = '';
            const copyTimers = new WeakMap();

            function setOpen(open) {
                root.classList.toggle('open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    updatePanelBounds();
                    input.focus();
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
                }, 2000));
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
                        a.textContent = m[1];
                        a.target = '_blank';
                        a.rel = 'noopener noreferrer';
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
            btn.appendChild(createSvgIcon('mk-copy-icon', [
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
            btn.appendChild(createSvgIcon('mk-check-icon', [
                ['polyline', {
                    points: '20 6 9 17 4 12'
                }],
            ]));
            const btnLabel = document.createElement('span');
            btnLabel.textContent = 'Copy';
            btn.appendChild(btnLabel);

            const tip = document.createElement('span');
            tip.className = 'mk-copy-tip';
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

            function add(text, role, sources = []) {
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
                        a.textContent = s.title;
                        a.target = '_blank';
                        a.rel = 'noopener noreferrer';
                        box.appendChild(a)
                    });
                    if (box.childNodes.length) el.appendChild(box)
                }
                messages.appendChild(el);
                messages.scrollTop = messages.scrollHeight;
            }
            form.addEventListener('submit', async e => {
                e.preventDefault();
                const question = input.value.trim();
                if (!question) return;
                add(question, 'user');
                input.value = '';
                input.disabled = true;
                form.querySelector('button').disabled = true;
                const pending = document.createElement('div');
                pending.className = 'mk-msg assistant';
                pending.textContent = 'Searching...';
                messages.appendChild(pending);
                try {
                    const headers = {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    };
                    if (root.dataset.widgetToken) headers['X-AI-Support-Widget'] = root.dataset.widgetToken;
                    const response = await fetch(root.dataset.endpoint, {
                        method: 'POST',
                        headers,
                        body: JSON.stringify({
                            product: root.dataset.product,
                            message: question,
                            conversation_id: conversation
                        })
                    });
                    const data = await response.json();
                    if (!response.ok) throw new Error(data.message || 'Request failed');
                    conversation = data.conversation_id;
                    pending.remove();
                    add(data.answer, 'assistant', data.sources || []);
                } catch (err) {
                    pending.remove();
                    add('Sorry, support is temporarily unavailable. Please try again.', 'assistant')
                } finally {
                    input.disabled = false;
                    form.querySelector('button').disabled = false;
                    input.focus()
                }
            });
        })();
    </script>
@endif
