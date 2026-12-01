<?php

use Illuminate\Support\Facades\Route;
use MaheshKerai\SupportAssistant\Http\Controllers\AdminController;

Route::prefix(config('ai-support.admin_path', 'ai-support'))
    ->middleware(config('ai-support.admin_middleware', ['web', 'auth']))
    ->name('ai-support.admin.')
    ->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::get('/settings', [AdminController::class, 'settingsPage'])->name('settings.index');
        Route::post('/products', [AdminController::class, 'saveProduct'])->name('products.save');
        Route::delete('/products/{product}', [AdminController::class, 'deleteProduct'])->name('products.delete');
        Route::post('/sync', [AdminController::class, 'runSync'])->name('sync.run');
        Route::post('/sync/execute', [AdminController::class, 'executeSyncFallback'])->name('sync.execute');
        Route::get('/sync/status', [AdminController::class, 'syncStatus'])->name('sync.status');
        Route::post('/settings', [AdminController::class, 'settings'])->name('settings');
        Route::post('/models', [AdminController::class, 'models'])->name('models');
        Route::delete('/documents/{document}', [AdminController::class, 'deleteDocument'])->name('documents.delete');
    });
