<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Http\Request;

class OriginValidator
{
    public function __construct(private ?SecuritySettings $security = null) {}

    public function isAllowedWidgetRequest(Request $request): bool
    {
        $secFetchSite = strtolower(trim((string) $request->headers->get('Sec-Fetch-Site', '')));
        $candidate = $this->extractCandidateOrigin($request);

        if ($candidate === null) {
            return false;
        }

        $parsedCandidate = $this->parseOrigin($candidate);
        if ($parsedCandidate === null) {
            return false;
        }

        // Reject cross-site fetches unless explicitly listed in allowed_origins.
        $configured = $this->settings()->allowedOrigins();
        if ($configured === []) {
            if ($secFetchSite === 'cross-site') {
                return false;
            }

            return $this->matchesDefaultOrigins($request, $parsedCandidate);
        }

        foreach ($configured as $rule) {
            if ($this->matchesRule($parsedCandidate, $rule)) {
                return true;
            }
        }

        return false;
    }

    public function resolveCorsOrigin(Request $request): ?string
    {
        $origin = trim((string) $request->headers->get('Origin', ''));
        if ($origin === '' || $origin === 'null') {
            return null;
        }

        $parsed = $this->parseOrigin($origin);
        if ($parsed === null) {
            return null;
        }

        $configured = $this->settings()->allowedOrigins();
        if ($configured === []) {
            return $this->matchesDefaultOrigins($request, $parsed) ? $this->formatOrigin($parsed) : null;
        }

        foreach ($configured as $rule) {
            if ($this->matchesRule($parsed, $rule)) {
                return $this->formatOrigin($parsed);
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function allowedHostnamesForRecaptcha(Request $request): array
    {
        $hosts = [];
        $reqHost = strtolower(trim((string) $request->getHost()));
        if ($reqHost !== '') {
            $hosts[] = $reqHost;
        }

        $appHost = strtolower((string) (parse_url((string) config('app.url', ''), PHP_URL_HOST) ?: ''));
        if ($appHost !== '') {
            $hosts[] = $appHost;
        }

        foreach ($this->settings()->allowedOrigins() as $rule) {
            $clean = preg_replace('#^https?://#i', '', trim($rule)) ?? '';
            $clean = explode('/', $clean)[0];
            $clean = explode(':', $clean)[0];
            $clean = ltrim(strtolower($clean), '*.');
            if ($clean !== '') {
                $hosts[] = $clean;
            }
        }

        return array_values(array_unique($hosts));
    }

    private function extractCandidateOrigin(Request $request): ?string
    {
        $origin = trim((string) $request->headers->get('Origin', ''));
        if ($origin !== '') {
            return $origin === 'null' ? null : $origin;
        }

        $referer = trim((string) $request->headers->get('Referer', ''));

        return $referer !== '' ? $referer : null;
    }

    /**
     * @return array{scheme: string, host: string, port: int|null}|null
     */
    private function parseOrigin(string $url): ?array
    {
        $parts = parse_url(trim($url));
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower((string) $parts['host']);
        $port = isset($parts['port']) ? (int) $parts['port'] : null;

        return [
            'scheme' => $scheme,
            'host' => $host,
            'port' => $this->normalizePort($scheme, $port),
        ];
    }

    /**
     * @param array{scheme: string, host: string, port: int|null} $candidate
     */
    private function matchesDefaultOrigins(Request $request, array $candidate): bool
    {
        $reqHost = strtolower(trim((string) $request->getHost()));
        $reqScheme = strtolower((string) $request->getScheme());
        $reqPort = $this->normalizePort($reqScheme, (int) $request->getPort());

        if ($reqHost !== '' && $candidate['host'] === $reqHost && $candidate['port'] === $reqPort) {
            // Allow matching host when behind TLS-terminating proxy where scheme may be https externally.
            if ($candidate['scheme'] === $reqScheme || $candidate['scheme'] === 'https') {
                return true;
            }
        }

        $appOrigin = $this->parseOrigin((string) config('app.url', ''));
        if ($appOrigin !== null) {
            return $candidate['host'] === $appOrigin['host']
                && $candidate['scheme'] === $appOrigin['scheme']
                && $candidate['port'] === $appOrigin['port'];
        }

        return false;
    }

    /**
     * @param array{scheme: string, host: string, port: int|null} $candidate
     */
    private function matchesRule(array $candidate, string $rule): bool
    {
        $rule = strtolower(trim($rule));
        if ($rule === '') {
            return false;
        }

        $schemeRequired = null;
        if (preg_match('#^(https?)://(.+)$#i', $rule, $matches) === 1) {
            $schemeRequired = strtolower($matches[1]);
            $rule = $matches[2];
        }

        $rule = explode('/', $rule, 2)[0];
        $portRequired = null;
        if (preg_match('/^(.+):(\d+)$/', $rule, $portMatch) === 1) {
            $rule = $portMatch[1];
            $portRequired = $this->normalizePort($schemeRequired ?? $candidate['scheme'], (int) $portMatch[2]);
        }

        if ($schemeRequired !== null && $candidate['scheme'] !== $schemeRequired) {
            return false;
        }

        if ($portRequired !== null && $candidate['port'] !== $portRequired) {
            return false;
        }

        if (str_starts_with($rule, '*.')) {
            $base = substr($rule, 2);

            return $base !== '' && $candidate['host'] !== $base && str_ends_with($candidate['host'], '.' . $base);
        }

        return $candidate['host'] === $rule;
    }

    /**
     * @param array{scheme: string, host: string, port: int|null} $origin
     */
    private function formatOrigin(array $origin): string
    {
        return $origin['scheme'] . '://' . $origin['host'] . ($origin['port'] !== null ? ':' . $origin['port'] : '');
    }

    private function normalizePort(string $scheme, ?int $port): ?int
    {
        if ($port === null || $port <= 0) {
            return null;
        }

        if (($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443)) {
            return null;
        }

        return $port;
    }

    private function settings(): SecuritySettings
    {
        return $this->security ?? app(SecuritySettings::class);
    }
}
