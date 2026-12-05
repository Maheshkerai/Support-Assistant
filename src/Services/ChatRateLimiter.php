<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

class ChatRateLimiter
{
    public function __construct(
        private ?SecuritySettings $security = null,
        private ?SecurityLogger $logger = null
    ) {}

    /**
     * Check per-actor and per-IP rate limits without incrementing duplicate spam counters yet.
     *
     * @return array{ok: bool, retry_after?: int, limit?: int, remaining?: int, scope?: string, message?: string}
     */
    public function attemptRequest(Request $request, ?string $sessionId = null): array
    {
        $settings = $this->settings();
        $actorId = $this->resolveActorKey($request, $sessionId);

        $checks = [
            [
                'key' => "ai-support:actor-min:{$actorId}",
                'max' => $settings->rateLimitPerMinute(),
                'decay' => 60,
                'scope' => 'actor_minute',
                'message' => 'You are sending messages too quickly. Please wait a moment before trying again.',
            ],
            [
                'key' => "ai-support:actor-hr:{$actorId}",
                'max' => $settings->rateLimitPerHour(),
                'decay' => 3600,
                'scope' => 'actor_hour',
                'message' => 'Hourly chat message limit reached. Please try again later.',
            ],
        ];

        $ip = trim((string) $request->ip());
        if ($ip !== '') {
            $ipKey = substr(hash_hmac('sha256', $ip, (string) config('app.key', 'ai-support')), 0, 24);
            $checks[] = [
                'key' => "ai-support:ip-min:{$ipKey}",
                'max' => $settings->ipRateLimitPerMinute(),
                'decay' => 60,
                'scope' => 'ip_minute',
                'message' => 'Too many chat requests from your network. Please wait a moment before trying again.',
            ];
            $checks[] = [
                'key' => "ai-support:ip-hr:{$ipKey}",
                'max' => $settings->ipRateLimitPerHour(),
                'decay' => 3600,
                'scope' => 'ip_hour',
                'message' => 'Hourly network request limit reached. Please try again later.',
            ];
        }

        $minRemaining = PHP_INT_MAX;
        $primaryLimit = $settings->rateLimitPerMinute();

        foreach ($checks as $idx => $check) {
            if (RateLimiter::tooManyAttempts($check['key'], $check['max'])) {
                $retryAfter = max(1, RateLimiter::availableIn($check['key']));
                $this->logger()->recordSuspicious('rate_limit_exceeded', $request, 2, [
                    'scope' => $check['scope'],
                    'limit' => $check['max'],
                    'retry_after' => $retryAfter,
                ], $sessionId);

                return [
                    'ok' => false,
                    'retry_after' => $retryAfter,
                    'limit' => $check['max'],
                    'remaining' => 0,
                    'scope' => $check['scope'],
                    'message' => $check['message'],
                ];
            }

            RateLimiter::hit($check['key'], $check['decay']);
            $rem = RateLimiter::remaining($check['key'], $check['max']);
            if ($idx === 0) {
                $primaryLimit = $check['max'];
                $minRemaining = $rem;
            }
        }

        return [
            'ok' => true,
            'limit' => $primaryLimit,
            'remaining' => $minRemaining === PHP_INT_MAX ? 0 : max(0, $minRemaining),
        ];
    }

    /**
     * Check if the exact same message is being repeated within the configured cooldown window.
     */
    public function isDuplicateMessage(Request $request, string $product, string $message, ?string $sessionId = null): int|false
    {
        $window = $this->settings()->duplicateWindowSeconds();
        if ($window <= 0) {
            return false;
        }

        $actorId = $this->resolveActorKey($request, $sessionId);
        $normalized = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $message) ?? $message));
        $hash = hash('sha256', $product . '|' . $normalized);
        $key = "ai_support:sec:dup:{$actorId}:{$hash}";

        $expiresAt = (int) Cache::store()->get($key, 0);
        if ($expiresAt > time()) {
            $this->logger()->recordSuspicious('duplicate_message_spam', $request, 2, [
                'product' => $product,
            ], $sessionId);

            return max(1, $expiresAt - time());
        }

        Cache::store()->put($key, time() + $window, $window);

        return false;
    }

    /**
     * @return array{busy: bool, lock: ?Lock}
     */
    public function acquireConcurrencyLock(Request $request, ?string $sessionId = null): array
    {
        $actorId = $this->resolveActorKey($request, $sessionId);

        try {
            $lock = Cache::store()->lock("ai_support:sec:lock:{$actorId}", 30);
            if ($lock->get()) {
                return ['busy' => false, 'lock' => $lock];
            }

            return ['busy' => true, 'lock' => null];
        } catch (\Throwable) {
            return ['busy' => false, 'lock' => null];
        }
    }

    public function resolveActorKey(Request $request, ?string $sessionId = null): string
    {
        $userId = $request->user()?->getAuthIdentifier();
        if ($userId !== null) {
            return 'u:' . $userId;
        }

        if (is_string($sessionId) && $sessionId !== '') {
            return 's:' . substr(hash_hmac('sha256', $sessionId, (string) config('app.key', 'ai-support')), 0, 24);
        }

        return 'ip:' . substr(hash_hmac('sha256', (string) $request->ip(), (string) config('app.key', 'ai-support')), 0, 24);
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
