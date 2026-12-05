<?php

namespace MaheshKerai\SupportAssistant\View\Components;

use Illuminate\View\Component;
use MaheshKerai\SupportAssistant\Services\RecaptchaService;
use MaheshKerai\SupportAssistant\Services\SecuritySettings;
use MaheshKerai\SupportAssistant\Services\Settings;
use MaheshKerai\SupportAssistant\Services\TenantResolver;
use MaheshKerai\SupportAssistant\Services\WidgetTemplates;

class Widget extends Component
{
    protected ?string $templateOverride = null;

    public function __construct(
        public string $product,
        ?string $template = null,
    ) {
        $this->templateOverride = $template;
    }

    public function render()
    {
        $settings = app(Settings::class);
        $security = app(SecuritySettings::class);
        $recaptcha = app(RecaptchaService::class);
        $enabled = (bool) $settings->get('enabled', config('ai-support.enabled'));
        $widgetEnabled = (bool) $settings->get('widget_enabled', config('ai-support.widget.enabled'));
        $appKey = (string) config('app.key');
        $color = (string) $settings->get('primary_color', config('ai-support.widget.primary_color', '#2563eb'));
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#2563eb';
        }

        $rawTemplate = (is_string($this->templateOverride) && trim($this->templateOverride) !== '')
            ? $this->templateOverride
            : $settings->get('widget_template', config('ai-support.widget.template', WidgetTemplates::DEFAULT));
        $resolvedTemplate = WidgetTemplates::resolve($rawTemplate);
        $recaptchaActive = $recaptcha->shouldEnforce(request());

        return view('ai-support::widget', [
            'visible' => $enabled && $widgetEnabled,
            'title' => $settings->get('widget_title', config('ai-support.widget.title')),
            'welcome' => $settings->get('welcome_message', config('ai-support.widget.welcome_message')),
            'color' => $color,
            'onBrandColor' => WidgetTemplates::contrastTextColor($color),
            'position' => $settings->get('widget_position', config('ai-support.widget.position', 'bottom-right')),
            'showLabel' => (bool) $settings->get('widget_show_label', config('ai-support.widget.show_label', true)),
            'template' => $resolvedTemplate,
            'widgetTemplate' => $resolvedTemplate,
            'widgetToken' => $appKey !== '' ? hash_hmac('sha256', 'widget:' . $this->product, $appKey) : '',
            'product' => $this->product,
            // Resolved here, where the host application's session and tenant database are active.
            'tenantClaim' => $enabled && $widgetEnabled ? app(TenantResolver::class)->claim($this->product, request()) : '',
            'feedbackEnabled' => (bool) config('ai-support.feedback.enabled', true),
            'recaptchaEnabled' => $recaptchaActive,
            'recaptchaVersion' => $security->recaptchaVersion(),
            'recaptchaSiteKey' => $recaptchaActive ? $security->recaptchaSiteKey() : '',
        ]);
    }
}
