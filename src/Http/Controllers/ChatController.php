<?php

namespace MaheshKerai\SupportAssistant\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use MaheshKerai\SupportAssistant\Services\AiChatService;
use MaheshKerai\SupportAssistant\Services\Settings;
use Throwable;

class ChatController extends Controller
{
    public function __invoke(Request $request, AiChatService $chat, Settings $settings)
    {
        $data = $request->validate([
            'product' => ['required', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:' . (int) config('ai-support.chat.max_message_length', 2000)],
            'conversation_id' => ['nullable', 'uuid'],
        ]);

        if (!(bool) $settings->get('enabled', config('ai-support.enabled', true))) {
            return response()->json(['message' => 'AI support is currently disabled.'], 403);
        }

        $apiEnabled = (bool) $settings->get('api_enabled', config('ai-support.api_enabled', true));
        if (!$apiEnabled && !$this->isAuthorizedWidgetRequest($request, $data['product'], $settings)) {
            return response()->json(['message' => 'AI support API is currently disabled.'], 403);
        }

        try {
            return response()->json($chat->reply(
                $data['product'],
                $data['message'],
                $data['conversation_id'] ?? null,
                $request->user()?->getAuthIdentifier()
            ));
        } catch (Throwable $e) {
            Log::error('AI Support chat failed', ['exception' => $e]);
            return response()->json(['message' => 'AI support is temporarily unavailable.'], 503);
        }
    }

    private function isAuthorizedWidgetRequest(Request $request, string $product, Settings $settings): bool
    {
        if (!(bool) $settings->get('widget_enabled', config('ai-support.widget.enabled', true))) {
            return false;
        }

        $appKey = (string) config('app.key');
        $token = $request->header('X-AI-Support-Widget');
        if ($appKey === '' || !is_string($token) || $token === '') {
            return false;
        }

        $expected = hash_hmac('sha256', 'widget:' . $product, $appKey);

        return hash_equals($expected, $token);
    }
}
