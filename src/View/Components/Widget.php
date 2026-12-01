<?php

namespace MaheshKerai\SupportAssistant\View\Components;

use Illuminate\View\Component;
use MaheshKerai\SupportAssistant\Services\Settings;

class Widget extends Component
{
    public function __construct(public string $product) {}

    public function render()
    {
        $settings = app(Settings::class);
        $enabled = (bool) $settings->get('enabled', config('ai-support.enabled'));
        $widgetEnabled = (bool) $settings->get('widget_enabled', config('ai-support.widget.enabled'));
        $appKey = (string) config('app.key');

        return view('ai-support::widget', [
            'visible' => $enabled && $widgetEnabled,
            'title' => $settings->get('widget_title', config('ai-support.widget.title')),
            'welcome' => $settings->get('welcome_message', config('ai-support.widget.welcome_message')),
            'color' => $settings->get('primary_color', config('ai-support.widget.primary_color')),
            'position' => $settings->get('widget_position', config('ai-support.widget.position', 'bottom-right')),
            'showLabel' => (bool) $settings->get('widget_show_label', config('ai-support.widget.show_label', true)),
            'widgetToken' => $appKey !== '' ? hash_hmac('sha256', 'widget:' . $this->product, $appKey) : '',
            'product' => $this->product,
        ]);
    }
}
