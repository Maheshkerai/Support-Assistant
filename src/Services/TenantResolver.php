<?php

namespace MaheshKerai\SupportAssistant\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MaheshKerai\SupportAssistant\Contracts\ResolvesTenant;
use Throwable;

/**
 * Produces the isolation key under which stored answers are shared.
 *
 * Chat API routes usually run without the session or tenant database switch of the
 * host application, so the widget resolves the key while the page renders and sends
 * it back as a signed claim that visitors cannot alter.
 */
class TenantResolver
{
    public const HEADER_NAME = 'X-AI-Support-Tenant';

    /**
     * Opaque tenant key for the current request, or null when it cannot be determined.
     */
    public function current(Request $request): ?string
    {
        try {
            $identity = $this->identify($request);
        } catch (Throwable $e) {
            Log::warning('AI Support tenant resolution failed', ['exception' => $e]);

            return null;
        }

        if ($identity === null || trim($identity) === '') {
            return null;
        }

        return substr(hash_hmac('sha256', 'tenant-key:' . $identity, $this->signingKey()), 0, 32);
    }

    public function claim(string $product, Request $request): string
    {
        $key = $this->current($request);

        return $key === null ? '' : $key . '.' . $this->sign($product, $key);
    }

    public function verifyClaim(string $product, ?string $claim): ?string
    {
        if (!is_string($claim) || preg_match('/^([a-f0-9]{32})\.([a-f0-9]{64})$/', trim($claim), $parts) !== 1) {
            return null;
        }

        return hash_equals($this->sign($product, $parts[1]), $parts[2]) ? $parts[1] : null;
    }

    private function identify(Request $request): ?string
    {
        $custom = config('ai-support.answer_reuse.tenant_resolver');
        if (is_string($custom) && $custom !== '') {
            $resolver = app($custom);
            if (!$resolver instanceof ResolvesTenant) {
                throw new \RuntimeException($custom . ' must implement ' . ResolvesTenant::class . '.');
            }

            return $resolver->resolve($request);
        }

        // Built-in: covers database-per-tenant (default connection is switched) and
        // shared-database apps that put a tenant column on the user.
        $identity = 'db:' . DB::connection()->getDatabaseName();
        $attribute = (string) config('ai-support.answer_reuse.tenant_user_attribute', 'school_id');
        $user = $request->user();
        if ($attribute !== '' && $user !== null) {
            $value = data_get($user, $attribute);
            if (is_scalar($value) && (string) $value !== '') {
                $identity .= '|' . $attribute . ':' . $value;
            }
        }

        return $identity;
    }

    private function sign(string $product, string $key): string
    {
        return hash_hmac('sha256', 'tenant:' . $product . ':' . $key, $this->signingKey());
    }

    private function signingKey(): string
    {
        $key = (string) config('app.key', '');

        return $key !== '' ? $key : __FILE__;
    }
}
