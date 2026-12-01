<?php

use Illuminate\Support\Facades\Route;
use MaheshKerai\SupportAssistant\Http\Controllers\ChatController;

Route::prefix(trim(config('ai-support.api_prefix', 'api/ai-support'), '/'))
    ->middleware(config('ai-support.api_middleware', ['api', 'throttle:ai-support-chat']))
    ->group(function () {
        Route::post('/chat', ChatController::class)->name('ai-support.chat');
    });
