<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class WidgetSessionService
{
    public const COOKIE_NAME = 'ai_support_sid';
    public const HEADER_NAME = 'X-AI-Support-Session';

    public function __construct(private ?SecuritySettings $security = null) {}

    /**
     * Issue or refresh an anonymous signed widget session bound to browser + product.
     *
     * @return array{session_id: string, session_token: string, cookie: Cookie, expires_in: int}
     */
    public function issueOrRefresh(Request $request, string $product): array
    {
        $ttlMinutes = $this->settings()->sessionTtlMinutes();
        $ttlSeconds = $ttlMinutes * 60;
        $existing = $this->readCookiePayload($request);

        $sessionId = null;
        if ($existing !== null) {
            $cached = $this->cache()->get($this->cacheKey($existing['sid']));
            if (is_array($cached) && hash_equals((string) ($cached['ua_hash'] ?? ''), $this->userAgentHash($request))) {
                $sessionId = $existing['sid'];
            }
        }

        if ($sessionId === null) {
            $sessionId = (string) Str::uuid();
        }

        $expiresAt = time() + $ttlSeconds;
        $this->cache()->put($this->cacheKey($sessionId), [
            'ua_hash' => $this->userAgentHash($request),
            'ip_hash' => $this->hashValue((string) $request->ip()),
            'created_at' => time(),
            'expires_at' => $expiresAt,
        ], $ttlSeconds);

        $cookiePayload = $this->signCookie($sessionId, $expiresAt);
        $token = $this->signSessionToken($sessionId, $product, $expiresAt);

        $origin = trim((string) $request->headers->get('Origin', ''));
        $originHost = $origin !== '' ? strtolower((string) (parse_url($origin, PHP_URL_HOST) ?: '')) : '';
        $isCrossOrigin = $originHost !== '' && $originHost !== strtolower((string) $request->getHost());
        $isSecure = $request->isSecure();

        $cookie = cookie(
            name: self::COOKIE_NAME,
            value: $cookiePayload,
            minutes: $ttlMinutes,
            path: '/',
            domain: null,
            secure: $isSecure,
            httpOnly: true,
            raw: false,
            sameSite: ($isCrossOrigin && $isSecure) ? 'none' : 'lax'
        );

        return [
            'session_id' => $sessionId,
            'session_token' => $token,
            'cookie' => $cookie,
            'expires_in' => $ttlSeconds,
        ];
    }

    /**
     * Validate the anonymous cookie + signed header pair for a widget chat request.
     *
     * @return array{session_id: string, session_hash: string}|null
     */
    public function validate(Request $request, string $product): ?array
    {
        $cookiePayload = $this->readCookiePayload($request);
        if ($cookiePayload === null) {
            return null;
        }

        $headerToken = trim((string) $request->headers->get(self::HEADER_NAME, ''));
        if ($headerToken === '') {
            return null;
        }

        $tokenPayload = $this->verifySessionToken($headerToken, $product);
        if ($tokenPayload === null || !hash_equals($cookiePayload['sid'], $tokenPayload['sid'])) {
            return null;
        }

        $cached = $this->cache()->get($this->cacheKey($cookiePayload['sid']));
        if (!is_array($cached)) {
            return null;
        }

        if (!hash_equals((string) ($cached['ua_hash'] ?? ''), $this->userAgentHash($request))) {
            return null;
        }

        return [
            'session_id' => $cookiePayload['sid'],
            'session_hash' => $this->hashValue($cookiePayload['sid']),
        ];
    }

    public function sessionHash(string $sessionId): string
    {
        return $this->hashValue($sessionId);
    }

    private function signCookie(string $sessionId, int $expiresAt): string
    {
        $data = $sessionId . '|' . $expiresAt;
        $sig = hash_hmac('sha256', 'cookie:' . $data, $this->signingKey());

        return base64_encode($data . '|' . $sig);
    }

    /**
     * @return array{sid: string, exp: int}|null
     */
    private function readCookiePayload(Request $request): ?array
    {
        $raw = $request->cookies->get(self::COOKIE_NAME);
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $decoded = base64_decode($raw, true);
        if (!is_string($decoded)) {
            return null;
        }

        $parts = explode('|', $decoded);
        if (count($parts) !== 3) {
            return null;
        }

        [$sid, $expRaw, $sig] = $parts;
        if (!Str::isUuid($sid) || !ctype_digit($expRaw)) {
            return null;
        }

        $exp = (int) $expRaw;
        if ($exp < time()) {
            return null;
        }

        $expected = hash_hmac('sha256', 'cookie:' . $sid . '|' . $expRaw, $this->signingKey());

        return hash_equals($expected, $sig) ? ['sid' => $sid, 'exp' => $exp] : null;
    }

    private function signSessionToken(string $sessionId, string $product, int $expiresAt): string
    {
        $data = $sessionId . '|' . $product . '|' . $expiresAt;
        $sig = hash_hmac('sha256', 'token:' . $data, $this->signingKey());

        return base64_encode($data . '|' . $sig);
    }

    /**
     * @return array{sid: string, product: string, exp: int}|null
     */
    private function verifySessionToken(string $token, string $expectedProduct): ?array
    {
        $decoded = base64_decode($token, true);
        if (!is_string($decoded)) {
            return null;
        }

        $parts = explode('|', $decoded);
        if (count($parts) !== 4) {
            return null;
        }

        [$sid, $product, $expRaw, $sig] = $parts;
        if (!Str::isUuid($sid) || $product !== $expectedProduct || !ctype_digit($expRaw)) {
            return null;
        }

        $exp = (int) $expRaw;
        if ($exp < time()) {
            return null;
        }

        $expected = hash_hmac('sha256', 'token:' . $sid . '|' . $product . '|' . $expRaw, $this->signingKey());

        return hash_equals($expected, $sig) ? ['sid' => $sid, 'product' => $product, 'exp' => $exp] : null;
    }

    private function cacheKey(string $sessionId): string
    {
        return 'ai_support:sec:sid:' . $sessionId;
    }

    private function userAgentHash(Request $request): string
    {
        return $this->hashValue(mb_substr((string) $request->userAgent(), 0, 255));
    }

    private function hashValue(string $value): string
    {
        return substr(hash_hmac('sha256', $value, $this->signingKey()), 0, 32);
    }

    private function signingKey(): string
    {
        $key = (string) config('app.key', '');

        return $key !== '' ? $key : __FILE__;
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
