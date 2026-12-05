<?php

namespace MaheshKerai\SupportAssistant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use MaheshKerai\SupportAssistant\Http\Concerns\VerifiesWidgetToken;
use MaheshKerai\SupportAssistant\Models\Product;
use MaheshKerai\SupportAssistant\Services\OriginValidator;
use MaheshKerai\SupportAssistant\Services\SecurityLogger;
use MaheshKerai\SupportAssistant\Services\Settings;
use MaheshKerai\SupportAssistant\Services\WidgetSessionService;

class WidgetSessionController extends Controller
{
    use VerifiesWidgetToken;

    public function __invoke(
        Request $request,
        Settings $settings,
        OriginValidator $origins,
        WidgetSessionService $sessions,
        SecurityLogger $logger
    ) {
        $data = $request->validate([
            'product' => ['required', 'alpha_dash', 'max:100'],
        ]);

        if (
            !(bool) $settings->get('enabled', config('ai-support.enabled', true))
            || !(bool) $settings->get('widget_enabled', config('ai-support.widget.enabled', true))
        ) {
            return response()->json(['message' => 'AI support widget is currently disabled.', 'code' => 'widget_disabled'], 403);
        }

        $blockedSeconds = $logger->isBlocked($request);
        if ($blockedSeconds !== null) {
            return response()->json([
                'message' => 'Too many suspicious requests. Please try again later.',
                'code' => 'temporarily_blocked',
                'retry_after' => $blockedSeconds,
            ], 429)->header('Retry-After', (string) $blockedSeconds);
        }

        if (!$origins->isAllowedWidgetRequest($request)) {
            $logger->recordSuspicious('session_origin_rejected', $request, 3, ['product' => $data['product']]);

            return response()->json(['message' => 'Requests from this origin are not authorized.', 'code' => 'invalid_origin'], 403);
        }

        if (!$this->hasValidWidgetToken($request, $data['product'])) {
            $logger->recordSuspicious('session_hmac_rejected', $request, 4, ['product' => $data['product']]);

            return response()->json(['message' => 'Invalid widget authorization token.', 'code' => 'invalid_widget_token'], 403);
        }

        $productExists = Product::where('slug', $data['product'])
            ->where('is_active', true)
            ->exists();

        if (!$productExists) {
            $logger->recordSuspicious('session_unknown_product', $request, 2, ['product' => $data['product']]);

            return response()->json(['message' => 'The requested support product is unavailable.', 'code' => 'product_not_found'], 404);
        }

        $issued = $sessions->issueOrRefresh($request, $data['product']);

        return response()->json([
            'ok' => true,
            'session_token' => $issued['session_token'],
            'expires_in' => $issued['expires_in'],
        ])->withCookie($issued['cookie']);
    }
}
