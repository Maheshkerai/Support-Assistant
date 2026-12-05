<?php

namespace MaheshKerai\SupportAssistant\Http\Concerns;

use Illuminate\Http\Request;

trait VerifiesWidgetToken
{
    private function hasValidWidgetToken(Request $request, string $product): bool
    {
        $appKey = (string) config('app.key');
        $token = $request->header('X-AI-Support-Widget');
        if ($appKey === '' || !is_string($token) || $token === '') {
            return false;
        }

        $expected = hash_hmac('sha256', 'widget:' . $product, $appKey);

        return hash_equals($expected, $token);
    }
}
