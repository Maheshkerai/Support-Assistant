<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SecurityLogger
{
    public function __construct(private ?SecuritySettings $security = null) {}

    public function isBlocked(Request $request, ?string $sessionId = null): ?int
    {
        $keys = $this->blockKeys($request, $sessionId);
        $now = time();
        $maxRemaining = 0;

        foreach ($keys as $key) {
            $expiresAt = (int) $this->cache()->get($key, 0);
            if ($expiresAt > $now) {
                $maxRemaining = max($maxRemaining, $expiresAt - $now);
            }
        }

        return $maxRemaining > 0 ? $maxRemaining : null;
    }

    public function recordSuspicious(
        string $event,
        Request $request,
        int $riskPoints = 1,
        array $context = [],
        ?string $sessionId = null
    ): void {
        $this->log($event, $request, $context + ['risk_points' => $riskPoints], $sessionId);

        if ($riskPoints <= 0) {
            return;
        }

        $settings = $this->settings();
        $threshold = $settings->blockThreshold();
        $blockSeconds = $settings->blockDurationMinutes() * 60;
        $windowSeconds = max(300, $blockSeconds);

        foreach ($this->riskDescriptors($request, $sessionId) as [$riskKey, $blockKey, $scope]) {
            $score = $this->incrementWithTtl($riskKey, $riskPoints, $windowSeconds);
            if ($score >= $threshold) {
                $this->cache()->put($blockKey, time() + $blockSeconds, $blockSeconds);
                $this->log('temporary_block_triggered', $request, [
                    'scope' => $scope,
                    'score' => $score,
                    'block_seconds' => $blockSeconds,
                    'trigger_event' => $event,
                ], $sessionId, 'error');
            }
        }
    }

    public function log(
        string $event,
        Request $request,
        array $context = [],
        ?string $sessionId = null,
        string $level = 'warning'
    ): void {
        $payload = array_merge([
            'event' => $event,
            'ip_hash' => $this->hashIdentifier((string) $request->ip()),
            'ip_prefix' => $this->maskIp((string) $request->ip()),
            'session_hash' => $sessionId ? $this->hashIdentifier($sessionId) : null,
            'method' => $request->getMethod(),
            'path' => $request->path(),
            'origin' => $request->headers->get('Origin'),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 160),
        ], $context);

        try {
            $channel = config('ai-support.security.log_channel');
            $logger = is_string($channel) && trim($channel) !== '' ? Log::channel(trim($channel)) : Log::getFacadeRoot();
            if ($level === 'error') {
                $logger->error("AI Support security: {$event}", $payload);
            } else {
                $logger->warning("AI Support security: {$event}", $payload);
            }
        } catch (Throwable) {
            // Never break request lifecycle if logging target fails.
        }
    }

    private function incrementWithTtl(string $key, int $points, int $ttlSeconds): int
    {
        $cache = $this->cache();
        if (!$cache->has($key)) {
            $cache->add($key, 0, $ttlSeconds);
        }

        $value = $cache->increment($key, $points);
        if (is_int($value)) {
            return $value;
        }

        $next = ((int) $cache->get($key, 0)) + $points;
        $cache->put($key, $next, $ttlSeconds);

        return $next;
    }

    /**
     * @return list<string>
     */
    private function blockKeys(Request $request, ?string $sessionId): array
    {
        return array_map(static fn (array $d): string => $d[1], $this->riskDescriptors($request, $sessionId));
    }

    /**
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function riskDescriptors(Request $request, ?string $sessionId): array
    {
        $descriptors = [];
        $ip = trim((string) $request->ip());
        if ($ip !== '') {
            $ipHash = $this->hashIdentifier($ip);
            $descriptors[] = ["ai_support:sec:risk:ip:{$ipHash}", "ai_support:sec:block:ip:{$ipHash}", 'ip'];
        }

        if (is_string($sessionId) && $sessionId !== '') {
            $sidHash = $this->hashIdentifier($sessionId);
            $descriptors[] = ["ai_support:sec:risk:sid:{$sidHash}", "ai_support:sec:block:sid:{$sidHash}", 'session'];
        }

        return $descriptors;
    }

    private function hashIdentifier(string $value): string
    {
        return substr(hash_hmac('sha256', $value, (string) config('app.key', 'ai-support')), 0, 24);
    }

    private function maskIp(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $parts[3] = '0/24';

            return implode('.', $parts);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return substr($ip, 0, 12) . '::/48';
        }

        return 'unknown';
    }

    private function settings(): SecuritySettings
    {
        return $this->security ?? app(SecuritySettings::class);
    }

    private function cache(): CacheRepository
    {
        return Cache::store();
    }
}
