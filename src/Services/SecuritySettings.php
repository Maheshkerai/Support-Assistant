<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class SecuritySettings
{
    public function __construct(private ?Settings $settings = null) {}

    public function recaptchaEnabled(): bool
    {
        return (bool) $this->get('recaptcha_enabled', config('ai-support.security.recaptcha.enabled', false));
    }

    public function recaptchaVersion(): string
    {
        $version = strtolower(trim((string) $this->get('recaptcha_version', config('ai-support.security.recaptcha.version', 'v3'))));

        return in_array($version, ['v2', 'v3'], true) ? $version : 'v3';
    }

    public function recaptchaSiteKey(): string
    {
        return trim((string) $this->get('recaptcha_site_key', config('ai-support.security.recaptcha.site_key', '')));
    }

    public function recaptchaSecretKey(): ?string
    {
        return $this->decryptSecret('recaptcha_secret_key', (string) config('ai-support.security.recaptcha.secret_key', ''));
    }

    public function hasRecaptchaSecretKey(): bool
    {
        return $this->recaptchaSecretKey() !== null;
    }

    public function recaptchaMinScore(): float
    {
        $raw = (float) $this->get('recaptcha_min_score', config('ai-support.security.recaptcha.min_score', 0.5));

        return max(0.1, min(0.9, $raw));
    }

    public function recaptchaSkipAuthenticated(): bool
    {
        return (bool) $this->get('recaptcha_skip_authenticated', config('ai-support.security.recaptcha.skip_authenticated', true));
    }

    public function rateLimitPerMinute(): int
    {
        $configured = $this->get('rate_limit_per_minute');
        if ($configured !== null && (int) $configured > 0) {
            return max(1, min(300, (int) $configured));
        }

        return max(1, (int) config('ai-support.security.rate_limit_per_minute', config('ai-support.chat.rate_limit_per_minute', 10)));
    }

    public function rateLimitPerHour(): int
    {
        $configured = $this->get('rate_limit_per_hour');
        if ($configured !== null && (int) $configured > 0) {
            return max(1, min(5000, (int) $configured));
        }

        return max($this->rateLimitPerMinute(), (int) config('ai-support.security.rate_limit_per_hour', 60));
    }

    public function ipRateLimitPerMinute(): int
    {
        $configured = $this->get('ip_rate_limit_per_minute');
        if ($configured !== null && (int) $configured > 0) {
            return max(1, min(1000, (int) $configured));
        }

        return max($this->rateLimitPerMinute(), (int) config('ai-support.security.ip_rate_limit_per_minute', 25));
    }

    public function ipRateLimitPerHour(): int
    {
        $configured = $this->get('ip_rate_limit_per_hour');
        if ($configured !== null && (int) $configured > 0) {
            return max(1, min(10000, (int) $configured));
        }

        return max($this->ipRateLimitPerMinute(), (int) config('ai-support.security.ip_rate_limit_per_hour', 150));
    }

    public function maxMessagesPerConversation(): int
    {
        $configured = $this->get('max_messages_per_conversation');
        if ($configured !== null) {
            return max(0, min(500, (int) $configured));
        }

        return max(0, (int) config('ai-support.security.max_messages_per_conversation', 40));
    }

    public function maxPayloadBytes(): int
    {
        return max(2048, (int) config('ai-support.security.max_payload_bytes', 16384));
    }

    public function duplicateWindowSeconds(): int
    {
        $configured = $this->get('duplicate_window_seconds');
        if ($configured !== null) {
            return max(0, min(300, (int) $configured));
        }

        return max(0, (int) config('ai-support.security.duplicate_window_seconds', 20));
    }

    public function sessionTtlMinutes(): int
    {
        return max(15, (int) config('ai-support.security.session_ttl_minutes', 1440));
    }

    public function blockThreshold(): int
    {
        return max(3, (int) config('ai-support.security.block_threshold', 8));
    }

    public function blockDurationMinutes(): int
    {
        return max(1, (int) config('ai-support.security.block_duration_minutes', 15));
    }

    public function allowedOriginsRaw(): string
    {
        $value = $this->get('allowed_origins', config('ai-support.security.allowed_origins', ''));

        return is_string($value) ? trim($value) : '';
    }

    /**
     * @return list<string>
     */
    public function allowedOrigins(): array
    {
        $raw = $this->allowedOriginsRaw();
        if ($raw === '') {
            return [];
        }

        $entries = preg_split('/[\r\n,]+/', $raw) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $entries))));
    }

    public function apiAccessToken(): ?string
    {
        return $this->decryptSecret('api_access_token', '');
    }

    public function hasApiAccessToken(): bool
    {
        return $this->apiAccessToken() !== null;
    }

    private function decryptSecret(string $key, string $fallback): ?string
    {
        try {
            $stored = $this->store()->get($key);
            if (is_string($stored) && trim($stored) !== '') {
                try {
                    $decrypted = trim(Crypt::decryptString($stored));

                    return $decrypted !== '' ? $decrypted : null;
                } catch (DecryptException) {
                    $plain = trim($stored);

                    return $plain !== '' ? $plain : null;
                }
            }
        } catch (Throwable) {
            // Fall back to config when settings storage is unavailable.
        }

        $trimmed = trim($fallback);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function get(string $key, mixed $default = null): mixed
    {
        try {
            return $this->store()->get($key, $default);
        } catch (Throwable) {
            return $default;
        }
    }

    private function store(): Settings
    {
        return $this->settings ?? app(Settings::class);
    }
}
