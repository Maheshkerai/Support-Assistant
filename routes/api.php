<?php

use Illuminate\Support\Facades\Route;
use MaheshKerai\SupportAssistant\Http\Controllers\ChatController;
use MaheshKerai\SupportAssistant\Http\Controllers\FeedbackController;
use MaheshKerai\SupportAssistant\Http\Controllers\WidgetSessionController;
use MaheshKerai\SupportAssistant\Http\Middleware\ProtectChatPayload;

Route::prefix(trim(config('ai-support.api_prefix', 'api/ai-support'), '/'))
    ->middleware(array_values(array_unique([
        ...config('ai-support.api_middleware', ['api', 'throttle:ai-support-chat']),
        ProtectChatPayload::class,
    ])))
    ->group(function () {
        Route::match(['POST', 'OPTIONS'], '/chat', ChatController::class)->name('ai-support.chat');
        Route::match(['POST', 'OPTIONS'], '/widget/chat', [ChatController::class, 'widgetChat'])->name('ai-support.widget.chat');
    });

// Same host middleware as chat (so authentication matches), with its own rate limit.
Route::prefix(trim(config('ai-support.api_prefix', 'api/ai-support'), '/'))
    ->middleware(array_values(array_unique([
        ...array_diff(config('ai-support.api_middleware', ['api', 'throttle:ai-support-chat']), ['throttle:ai-support-chat']),
        'throttle:ai-support-feedback',
        ProtectChatPayload::class,
    ])))
    ->group(function () {
        Route::match(['POST', 'OPTIONS'], '/widget/feedback', FeedbackController::class)->name('ai-support.widget.feedback');
    });

Route::prefix(trim(config('ai-support.api_prefix', 'api/ai-support'), '/'))
    ->middleware(['api', 'throttle:ai-support-widget-session', ProtectChatPayload::class])
    ->group(function () {
        Route::match(['POST', 'OPTIONS'], '/widget/session', WidgetSessionController::class)->name('ai-support.widget.session');
    });
