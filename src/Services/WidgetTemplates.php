<?php

namespace MaheshKerai\SupportAssistant\Services;

final class WidgetTemplates
{
    public const DEFAULT = 'classic';

    /**
     * Registry of predefined chat widget design templates.
     * Add a new entry here and define its CSS tokens in widget-theme-tokens.blade.php
     * to extend the available designs.
     *
     * @return array<string, array{
     *     key: string,
     *     name: string,
     *     description: string,
     *     badge: string,
     *     features: list<string>
     * }>
     */
    public static function all(): array
    {
        return [
            'classic' => [
                'key' => 'classic',
                'name' => 'Classic Clean',
                'description' => 'Solid brand header, soft tinted user bubbles, and balanced spacing.',
                'badge' => 'Default',
                'features' => ['360px panel', '12px bubbles', 'Balanced spacing'],
            ],
            'modern' => [
                'key' => 'modern',
                'name' => 'Modern Soft',
                'description' => 'Airy pill bubbles, elevated assistant cards, and a gradient header.',
                'badge' => 'Rounded',
                'features' => ['380px panel', '18px pill bubbles', 'Pill composer'],
            ],
            'minimal' => [
                'key' => 'minimal',
                'name' => 'Minimal Outline',
                'description' => 'Clean surface header with brand accent bar and crisp bordered bubbles.',
                'badge' => 'Editorial',
                'features' => ['370px panel', 'Outlined bubbles', 'Light header'],
            ],
            'compact' => [
                'key' => 'compact',
                'name' => 'Compact Crisp',
                'description' => 'High-contrast dark header, left-accented replies, and tighter spacing.',
                'badge' => 'Compact',
                'features' => ['336px panel', 'Tight spacing', 'Dark header'],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function resolve(mixed $value): string
    {
        if (is_string($value)) {
            $normalized = trim($value);
            if (array_key_exists($normalized, self::all())) {
                return $normalized;
            }
        }

        $configured = config('ai-support.widget.template', self::DEFAULT);
        if (is_string($configured) && array_key_exists($configured, self::all())) {
            return $configured;
        }

        return self::DEFAULT;
    }

    /**
     * Pick accessible foreground color (#ffffff or #0f172a) for solid brand backgrounds.
     */
    public static function contrastTextColor(string $hexColor): string
    {
        if (!preg_match('/^#([0-9A-Fa-f]{6})$/', trim($hexColor), $matches)) {
            return '#ffffff';
        }

        $hex = $matches[1];
        $channels = [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];

        $linear = array_map(
            static fn (float $c): float => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4,
            $channels
        );

        $luminance = 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];

        return $luminance > 0.38 ? '#0f172a' : '#ffffff';
    }
}
