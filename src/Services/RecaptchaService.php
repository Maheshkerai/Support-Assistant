<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class RecaptchaService
{
    public const EXPECTED_ACTION = 'ai_support_chat';

    public function __construct(
        private ?SecuritySettings $security = null,
        private ?OriginValidator $origins = null,
        private ?SecurityLogger $logger = null
    ) {}

    public function shouldEnforce(Request $request): bool
    {
        if (!$this->settings()->recaptchaEnabled()) {
            return false;
        }

        if ($this->settings()->recaptchaSkipAuthenticated() && $request->user() !== null) {
            return false;
        }

        return true;
    }

    /**
     * Verify a Google reCAPTCHA v3/v2 token server-side with replay and hostname checks.
     *
     * @return array{ok: bool, status: int, code: string, message: string, risk_points?: int}
     */
    public function verify(Request $request, ?string $token, ?string $sessionId = null): array
    {
        $settings = $this->settings();
        $siteKey = $settings->recaptchaSiteKey();
        $secretKey = $settings->recaptchaSecretKey();

        if ($siteKey === '' || $secretKey === null) {
            $this->logger()->log('recaptcha_misconfigured', $request, [
                'has_site_key' => $siteKey !== '',
                'has_secret_key' => $secretKey !== null,
            ], $sessionId, 'error');

            return [
                'ok' => false,
                'status' => 503,
                'code' => 'recaptcha_not_configured',
                'message' => 'Security verification is temporarily unavailable. Please contact support.',
                'risk_points' => 0,
            ];
        }

        $cleanToken = is_string($token) ? trim($token) : '';
        if ($cleanToken === '') {
            return [
                'ok' => false,
                'status' => 422,
                'code' => 'recaptcha_missing',
                'message' => 'Please complete the security verification before sending your message.',
                'risk_points' => 2,
            ];
        }

        if (strlen($cleanToken) > 4096) {
            return [
                'ok' => false,
                'status' => 422,
                'code' => 'recaptcha_invalid',
                'message' => 'Security verification token is invalid. Please try again.',
                'risk_points' => 3,
            ];
        }

        // Prevent single-use token replay within Google's validity window.
        $tokenHash = hash('sha256', $cleanToken);
        if (!Cache::store()->add('ai_support:sec:rc_used:' . $tokenHash, 1, 300)) {
            return [
                'ok' => false,
                'status' => 403,
                'code' => 'recaptcha_reused',
                'message' => 'Security verification expired. Please try again.',
                'risk_points' => 4,
            ];
        }

        $endpoint = (string) config('ai-support.security.recaptcha.verify_endpoint', 'https://www.google.com/recaptcha/api/siteverify');
        $timeout = max(2, (int) config('ai-support.security.recaptcha.timeout', 8));

        try {
            $response = Http::asForm()
                ->connectTimeout(min(5, $timeout))
                ->timeout($timeout)
                ->acceptJson()
                ->post($endpoint, array_filter([
                    'secret' => $secretKey,
                    'response' => $cleanToken,
                    'remoteip' => $request->ip(),
                ]));
        } catch (ConnectionException $e) {
            $this->logger()->log('recaptcha_network_error', $request, [
                'error' => $e->getMessage(),
            ], $sessionId, 'error');

            return [
                'ok' => false,
                'status' => 503,
                'code' => 'recaptcha_unavailable',
                'message' => 'Unable to verify security check right now. Please try again.',
                'risk_points' => 0,
            ];
        } catch (Throwable $e) {
            $this->logger()->log('recaptcha_unexpected_error', $request, [
                'error' => $e->getMessage(),
            ], $sessionId, 'error');

            return [
                'ok' => false,
                'status' => 503,
                'code' => 'recaptcha_unavailable',
                'message' => 'Unable to verify security check right now. Please try again.',
                'risk_points' => 0,
            ];
        }

        if (!$response->successful()) {
            $this->logger()->log('recaptcha_http_error', $request, [
                'http_status' => $response->status(),
            ], $sessionId, 'error');

            return [
                'ok' => false,
                'status' => 503,
                'code' => 'recaptcha_unavailable',
                'message' => 'Unable to verify security check right now. Please try again.',
                'risk_points' => 0,
            ];
        }

        $payload = $response->json();
        if (!is_array($payload) || empty($payload['success'])) {
            $errorCodes = is_array($payload['error-codes'] ?? null) ? $payload['error-codes'] : [];
            $expired = in_array('timeout-or-duplicate', $errorCodes, true);

            return [
                'ok' => false,
                'status' => 403,
                'code' => $expired ? 'recaptcha_expired' : 'recaptcha_failed',
                'message' => $expired
                    ? 'Security verification expired. Please try sending your message again.'
                    : 'Security verification failed. Please try again.',
                'risk_points' => $expired ? 1 : 4,
            ];
        }

        $hostname = strtolower(trim((string) ($payload['hostname'] ?? '')));
        if ($hostname !== '' && !$this->isAllowedHostname($request, $hostname)) {
            $this->logger()->log('recaptcha_hostname_mismatch', $request, [
                'hostname' => $hostname,
            ], $sessionId);

            return [
                'ok' => false,
                'status' => 403,
                'code' => 'recaptcha_hostname_mismatch',
                'message' => 'Security verification failed for this domain.',
                'risk_points' => 5,
            ];
        }

        if ($settings->recaptchaVersion() === 'v3') {
            $action = trim((string) ($payload['action'] ?? ''));
            if ($action !== self::EXPECTED_ACTION) {
                return [
                    'ok' => false,
                    'status' => 403,
                    'code' => 'recaptcha_action_mismatch',
                    'message' => 'Security verification failed. Please try again.',
                    'risk_points' => 4,
                ];
            }

            $score = isset($payload['score']) ? (float) $payload['score'] : 0.0;
            if ($score < $settings->recaptchaMinScore()) {
                $this->logger()->log('recaptcha_low_score', $request, [
                    'score' => $score,
                    'min_score' => $settings->recaptchaMinScore(),
                ], $sessionId);

                return [
                    'ok' => false,
                    'status' => 403,
                    'code' => 'recaptcha_low_score',
                    'message' => 'Automated activity was detected. Please wait a moment and try again.',
                    'risk_points' => 3,
                ];
            }
        }

        return [
            'ok' => true,
            'status' => 200,
            'code' => 'ok',
            'message' => 'Verified.',
        ];
    }

    private function isAllowedHostname(Request $request, string $hostname): bool
    {
        // Google returns 'localhost' or 'testkey.google.com' when testing locally.
        if (in_array($hostname, ['localhost', '127.0.0.1'], true) && in_array($request->getHost(), ['localhost', '127.0.0.1'], true)) {
            return true;
        }

        $allowed = ($this->origins ?? app(OriginValidator::class))->allowedHostnamesForRecaptcha($request);
        if ($allowed === []) {
            return true;
        }

        return in_array($hostname, $allowed, true);
    }

    private function settings(): SecuritySettings
    {
        return $this->security ?? app(SecuritySettings::class);
    }

    private function logger(): SecurityLogger
    {
        return $this->logger ?? app(SecurityLogger::class);
    }
}
