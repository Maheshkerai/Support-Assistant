<?php

namespace MaheshKerai\SupportAssistant\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use MaheshKerai\SupportAssistant\Exceptions\ChatSecurityException;
use MaheshKerai\SupportAssistant\Http\Concerns\VerifiesWidgetToken;
use MaheshKerai\SupportAssistant\Services\AiChatService;
use MaheshKerai\SupportAssistant\Services\ChatRateLimiter;
use MaheshKerai\SupportAssistant\Services\OriginValidator;
use MaheshKerai\SupportAssistant\Services\RecaptchaService;
use MaheshKerai\SupportAssistant\Services\SecurityLogger;
use MaheshKerai\SupportAssistant\Services\SecuritySettings;
use MaheshKerai\SupportAssistant\Services\Settings;
use MaheshKerai\SupportAssistant\Services\TenantResolver;
use MaheshKerai\SupportAssistant\Services\WidgetSessionService;
use Throwable;

class ChatController extends Controller
{
    use VerifiesWidgetToken;

    public function __invoke(
        Request $request,
        AiChatService $chat,
        Settings $settings,
        SecuritySettings $security,
        OriginValidator $origins,
        WidgetSessionService $sessions,
        RecaptchaService $recaptcha,
        ChatRateLimiter $rateLimiter,
        SecurityLogger $logger
    ): JsonResponse {
        return $this->handleChatRequest(
            $request,
            false,
            $chat,
            $settings,
            $security,
            $origins,
            $sessions,
            $recaptcha,
            $rateLimiter,
            $logger
        );
    }

    public function widgetChat(
        Request $request,
        AiChatService $chat,
        Settings $settings,
        SecuritySettings $security,
        OriginValidator $origins,
        WidgetSessionService $sessions,
        RecaptchaService $recaptcha,
        ChatRateLimiter $rateLimiter,
        SecurityLogger $logger
    ): JsonResponse {
        return $this->handleChatRequest(
            $request,
            true,
            $chat,
            $settings,
            $security,
            $origins,
            $sessions,
            $recaptcha,
            $rateLimiter,
            $logger
        );
    }

    private function handleChatRequest(
        Request $request,
        bool $isWidgetRoute,
        AiChatService $chat,
        Settings $settings,
        SecuritySettings $security,
        OriginValidator $origins,
        WidgetSessionService $sessions,
        RecaptchaService $recaptcha,
        ChatRateLimiter $rateLimiter,
        SecurityLogger $logger
    ): JsonResponse {
        $maxMessageLen = max(100, (int) config('ai-support.chat.max_message_length', 2000));

        $data = $request->validate([
            'product' => ['required', 'alpha_dash', 'max:100'],
            'message' => ['required', 'string', 'max:' . $maxMessageLen],
            // Accepted for compatibility; every chat is stored in the product's shared conversation.
            'conversation_id' => ['nullable', 'uuid'],
            'previous_message_id' => ['nullable', 'integer', 'min:1'],
            'previous_message_token' => ['nullable', 'string', 'max:64'],
            'recaptcha_token' => ['nullable', 'string', 'max:4096'],
        ]);

        if (!(bool) $settings->get('enabled', config('ai-support.enabled', true))) {
            return response()->json(['message' => 'AI support is currently disabled.', 'code' => 'support_disabled'], 403);
        }

        $cleanMessage = $this->sanitizeMessage($data['message']);
        if ($cleanMessage === '' || preg_match('/[\pL\pN]/u', $cleanMessage) !== 1) {
            return response()->json([
                'message' => 'Please enter a valid question.',
                'code' => 'invalid_message',
            ], 422);
        }

        $sessionId = null;
        $sessionHash = null;
        $fromWidget = $isWidgetRoute;
        $authenticated = $request->user() !== null;
        $hasValidApiKey = $this->hasValidApiAccessToken($request, $security);

        if ($isWidgetRoute) {
            if (!(bool) $settings->get('widget_enabled', config('ai-support.widget.enabled', true))) {
                return response()->json(['message' => 'AI support widget is currently disabled.', 'code' => 'widget_disabled'], 403);
            }

            if (!$origins->isAllowedWidgetRequest($request)) {
                $logger->recordSuspicious('widget_origin_rejected', $request, 4, ['product' => $data['product']]);

                return response()->json(['message' => 'Requests from this origin are not authorized.', 'code' => 'invalid_origin'], 403);
            }

            if (!$this->hasValidWidgetToken($request, $data['product'])) {
                $logger->recordSuspicious('widget_hmac_rejected', $request, 4, ['product' => $data['product']]);

                return response()->json(['message' => 'Invalid widget authorization token.', 'code' => 'invalid_widget_token'], 403);
            }

            $validatedSession = $sessions->validate($request, $data['product']);
            if ($validatedSession !== null) {
                $sessionId = $validatedSession['session_id'];
                $sessionHash = $validatedSession['session_hash'];
            } elseif (!$authenticated) {
                $logger->recordSuspicious('invalid_widget_session', $request, 2, ['product' => $data['product']]);

                return response()->json([
                    'message' => 'Your chat session expired. Refreshing your session, please try again.',
                    'code' => 'invalid_session',
                ], 403);
            }
        } else {
            $apiEnabled = (bool) $settings->get('api_enabled', config('ai-support.api_enabled', true));
            $isWidgetCaller = $this->hasValidWidgetToken($request, $data['product']);

            if (!$apiEnabled && !$isWidgetCaller) {
                return response()->json(['message' => 'AI support API is currently disabled.', 'code' => 'api_disabled'], 403);
            }

            if ($isWidgetCaller) {
                $fromWidget = true;

                if (!(bool) $settings->get('widget_enabled', config('ai-support.widget.enabled', true))) {
                    return response()->json(['message' => 'AI support widget is currently disabled.', 'code' => 'widget_disabled'], 403);
                }

                if (!$origins->isAllowedWidgetRequest($request)) {
                    $logger->recordSuspicious('legacy_widget_origin_rejected', $request, 4, ['product' => $data['product']]);

                    return response()->json(['message' => 'Requests from this origin are not authorized.', 'code' => 'invalid_origin'], 403);
                }

                $validatedSession = $sessions->validate($request, $data['product']);
                if ($validatedSession !== null) {
                    $sessionId = $validatedSession['session_id'];
                    $sessionHash = $validatedSession['session_hash'];
                }
            } elseif ($security->hasApiAccessToken() && !$hasValidApiKey && !$authenticated) {
                $logger->recordSuspicious('api_key_rejected', $request, 3, ['product' => $data['product']]);

                return response()->json(['message' => 'A valid API access key is required.', 'code' => 'unauthorized_api'], 401);
            }
        }

        // Check temporary IP/session auto-blocklist.
        $blockedSeconds = $logger->isBlocked($request, $sessionId);
        if ($blockedSeconds !== null) {
            return response()->json([
                'message' => 'Too many repeated or suspicious requests. Please try again later.',
                'code' => 'temporarily_blocked',
                'retry_after' => $blockedSeconds,
            ], 429)->header('Retry-After', (string) $blockedSeconds);
        }

        // Enforce multi-tier IP and actor rate limits.
        $rateResult = $rateLimiter->attemptRequest($request, $sessionId);
        if (!$rateResult['ok']) {
            $retryAfter = (int) ($rateResult['retry_after'] ?? 60);

            return response()->json([
                'message' => $rateResult['message'] ?? 'Too many requests. Please wait before sending another message.',
                'code' => 'rate_limit_exceeded',
                'retry_after' => $retryAfter,
            ], 429)
                ->header('Retry-After', (string) $retryAfter)
                ->header('X-RateLimit-Limit', (string) ($rateResult['limit'] ?? 10))
                ->header('X-RateLimit-Remaining', '0');
        }

        // Enforce Google reCAPTCHA on widget requests and unauthenticated non-API-key callers when enabled.
        $requiresRecaptcha = $recaptcha->shouldEnforce($request) && ($isWidgetRoute || (!$hasValidApiKey));
        if ($requiresRecaptcha) {
            $rcResult = $recaptcha->verify($request, $data['recaptcha_token'] ?? null, $sessionId);
            if (!$rcResult['ok']) {
                $logger->recordSuspicious(
                    'recaptcha_verification_failed',
                    $request,
                    (int) ($rcResult['risk_points'] ?? 2),
                    ['code' => $rcResult['code'], 'product' => $data['product']],
                    $sessionId
                );

                return response()->json([
                    'message' => $rcResult['message'],
                    'code' => $rcResult['code'],
                    'recaptcha_version' => $security->recaptchaVersion(),
                ], $rcResult['status']);
            }
        }

        // Prevent identical rapid duplicate questions.
        $dupWait = $rateLimiter->isDuplicateMessage($request, $data['product'], $cleanMessage, $sessionId);
        if ($dupWait !== false) {
            return response()->json([
                'message' => 'You just asked that question. Please wait a moment or try rephrasing it.',
                'code' => 'duplicate_message',
                'retry_after' => $dupWait,
            ], 429)->header('Retry-After', (string) $dupWait);
        }

        // Prevent parallel in-flight requests from the same actor.
        $lockResult = $rateLimiter->acquireConcurrencyLock($request, $sessionId);
        if ($lockResult['busy']) {
            $logger->recordSuspicious('concurrent_request_blocked', $request, 1, ['product' => $data['product']], $sessionId);

            return response()->json([
                'message' => 'Please wait for the previous response to finish.',
                'code' => 'concurrent_request',
                'retry_after' => 3,
            ], 429)->header('Retry-After', '3');
        }

        try {
            $reply = $chat->reply(
                $data['product'],
                $cleanMessage,
                $data['conversation_id'] ?? null,
                $request->user()?->getAuthIdentifier(),
                $sessionHash,
                $this->tenantKey($request, $data['product'], $fromWidget),
                isset($data['previous_message_id']) ? (int) $data['previous_message_id'] : null,
                $data['previous_message_token'] ?? null
            );

            return response()->json($reply)
                ->header('X-RateLimit-Limit', (string) ($rateResult['limit'] ?? 10))
                ->header('X-RateLimit-Remaining', (string) ($rateResult['remaining'] ?? 0));
        } catch (ChatSecurityException $e) {
            if ($e->errorCode === 'product_not_found') {
                $logger->recordSuspicious($e->errorCode, $request, 3, ['product' => $data['product']], $sessionId);
            }

            $response = response()->json([
                'message' => $e->getMessage(),
                'code' => $e->errorCode,
            ], $e->statusCode);

            if ($e->retryAfter !== null) {
                $response->header('Retry-After', (string) $e->retryAfter);
            }

            return $response;
        } catch (Throwable $e) {
            Log::error('AI Support chat failed', ['exception' => $e]);

            return response()->json(['message' => 'AI support is temporarily unavailable.'], 503);
        } finally {
            optional($lockResult['lock'])->release();
        }
    }

    private function sanitizeMessage(string $raw): string
    {
        $stripped = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $raw) ?? $raw;

        return trim($stripped);
    }

    /**
     * Isolation key for stored answers. Widget requests must present the claim signed at page
     * render; other API callers only take part when explicitly enabled. Null disables reuse.
     */
    private function tenantKey(Request $request, string $product, bool $fromWidget): ?string
    {
        $tenants = app(TenantResolver::class);

        if ($fromWidget) {
            return $tenants->verifyClaim($product, $request->header(TenantResolver::HEADER_NAME));
        }

        return config('ai-support.answer_reuse.include_api', false) ? $tenants->current($request) : null;
    }

    private function hasValidApiAccessToken(Request $request, SecuritySettings $security): bool
    {
        $expected = $security->apiAccessToken();
        if ($expected === null) {
            return false;
        }

        $bearer = $request->bearerToken();
        if (is_string($bearer) && $bearer !== '' && hash_equals($expected, trim($bearer))) {
            return true;
        }

        $headerKey = $request->header('X-AI-Support-Key');

        return is_string($headerKey) && $headerKey !== '' && hash_equals($expected, trim($headerKey));
    }
}
