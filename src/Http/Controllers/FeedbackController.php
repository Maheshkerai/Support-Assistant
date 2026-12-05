<?php

namespace MaheshKerai\SupportAssistant\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use MaheshKerai\SupportAssistant\Http\Concerns\VerifiesWidgetToken;
use MaheshKerai\SupportAssistant\Models\Feedback;
use MaheshKerai\SupportAssistant\Models\Message;
use MaheshKerai\SupportAssistant\Services\AiChatService;
use MaheshKerai\SupportAssistant\Services\FeedbackService;
use MaheshKerai\SupportAssistant\Services\OriginValidator;
use MaheshKerai\SupportAssistant\Services\SecurityLogger;
use MaheshKerai\SupportAssistant\Services\Settings;
use MaheshKerai\SupportAssistant\Services\TenantResolver;
use MaheshKerai\SupportAssistant\Services\WidgetSessionService;
use Throwable;

class FeedbackController extends Controller
{
    use VerifiesWidgetToken;

    public function __invoke(
        Request $request,
        Settings $settings,
        OriginValidator $origins,
        WidgetSessionService $sessions,
        SecurityLogger $logger,
        TenantResolver $tenants,
        AiChatService $chat,
        FeedbackService $feedback
    ): JsonResponse {
        $data = $request->validate([
            'product' => ['required', 'alpha_dash', 'max:100'],
            'message_id' => ['required', 'integer', 'min:1'],
            'message_token' => ['required', 'string', 'max:64'],
            // null withdraws an earlier rating.
            'rating' => ['present', 'nullable', Rule::in(['like', 'dislike'])],
        ]);

        if (
            !config('ai-support.feedback.enabled', true)
            || !(bool) $settings->get('enabled', config('ai-support.enabled', true))
            || !(bool) $settings->get('widget_enabled', config('ai-support.widget.enabled', true))
        ) {
            return response()->json(['message' => 'Feedback is currently disabled.', 'code' => 'feedback_disabled'], 403);
        }

        if (!$origins->isAllowedWidgetRequest($request)) {
            $logger->recordSuspicious('feedback_origin_rejected', $request, 4, ['product' => $data['product']]);

            return response()->json(['message' => 'Requests from this origin are not authorized.', 'code' => 'invalid_origin'], 403);
        }

        if (!$this->hasValidWidgetToken($request, $data['product'])) {
            $logger->recordSuspicious('feedback_hmac_rejected', $request, 4, ['product' => $data['product']]);

            return response()->json(['message' => 'Invalid widget authorization token.', 'code' => 'invalid_widget_token'], 403);
        }

        $session = $sessions->validate($request, $data['product']);
        $userId = $request->user()?->getAuthIdentifier();
        if ($session === null && $userId === null) {
            return response()->json(['message' => 'Your chat session expired. Please try again.', 'code' => 'invalid_session'], 403);
        }

        $blockedSeconds = $logger->isBlocked($request, $session['session_id'] ?? null);
        if ($blockedSeconds !== null) {
            return response()->json([
                'message' => 'Too many repeated or suspicious requests. Please try again later.',
                'code' => 'temporarily_blocked',
                'retry_after' => $blockedSeconds,
            ], 429)->header('Retry-After', (string) $blockedSeconds);
        }

        try {
            $tenantKey = $tenants->verifyClaim($data['product'], $request->header(TenantResolver::HEADER_NAME));

            // The shared conversation has no owner: only whoever received a response holds its token.
            if (!$chat->verifyMessageToken($data['product'], (int) $data['message_id'], $tenantKey, $data['message_token'])) {
                $logger->recordSuspicious('feedback_token_rejected', $request, 3, ['product' => $data['product']], $session['session_id'] ?? null);

                return response()->json(['message' => 'You cannot rate this response.', 'code' => 'feedback_not_allowed'], 403);
            }

            $message = Message::where('role', 'assistant')->find($data['message_id']);
            if (!$message) {
                return response()->json(['message' => 'Response not found.', 'code' => 'message_not_found'], 404);
            }

            $rating = match ($data['rating']) {
                'like' => Feedback::LIKE,
                'dislike' => Feedback::DISLIKE,
                default => null,
            };

            $feedback->record($message, $rating, $feedback->actorHash($tenantKey, $userId, $session['session_hash'] ?? null));
        } catch (Throwable $e) {
            Log::error('AI Support feedback failed', ['exception' => $e]);

            return response()->json(['message' => 'Feedback could not be saved.'], 503);
        }

        return response()->json(['ok' => true, 'rating' => $data['rating']]);
    }
}
