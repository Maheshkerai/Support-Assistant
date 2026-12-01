<?php

namespace MaheshKerai\SupportAssistant;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use MaheshKerai\SupportAssistant\Console\SyncDocumentationCommand;
use Throwable;

class AiSupportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ai-support.php', 'ai-support');

        $this->app->singleton(Services\DocumentationSearchService::class);
        $this->app->singleton(Services\DocumentationSyncService::class);
        $this->app->singleton(Services\GeminiProvider::class);
        $this->app->singleton(Services\AiChatService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'ai-support');
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');

        RateLimiter::for('ai-support-chat', function (Request $request) {
            $limit = (int) config('ai-support.chat.rate_limit_per_minute', 10);
            try {
                $configured = app(Services\Settings::class)->get('rate_limit_per_minute');
                if ($configured !== null && (int) $configured > 0) {
                    $limit = (int) $configured;
                }
            } catch (Throwable) {
                // Fall back to config if settings storage is unavailable.
            }

            return Limit::perMinute(max(1, $limit))->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        Blade::component('ai-support::widget', \MaheshKerai\SupportAssistant\View\Components\Widget::class);

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__ . '/../config/ai-support.php' => config_path('ai-support.php')], 'ai-support-config');
            $this->publishes([__DIR__ . '/../resources/views' => resource_path('views/vendor/ai-support')], 'ai-support-views');
            $this->commands([SyncDocumentationCommand::class]);
        }
    }
}
