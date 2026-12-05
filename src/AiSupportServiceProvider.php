<?php

namespace MaheshKerai\SupportAssistant;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use MaheshKerai\SupportAssistant\Console\IndexAnswersCommand;
use MaheshKerai\SupportAssistant\Console\SyncDocumentationCommand;
use Throwable;

class AiSupportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ai-support.php', 'ai-support');

        $this->app->singleton(Services\Settings::class);
        $this->app->singleton(Services\SecuritySettings::class);
        $this->app->singleton(Services\SecurityLogger::class);
        $this->app->singleton(Services\OriginValidator::class);
        $this->app->singleton(Services\WidgetSessionService::class);
        $this->app->singleton(Services\RecaptchaService::class);
        $this->app->singleton(Services\ChatRateLimiter::class);
        $this->app->singleton(Services\DocumentationSearchService::class);
        $this->app->singleton(Services\DocumentationSyncService::class);
        $this->app->singleton(Services\GeminiProvider::class);
        $this->app->singleton(Services\TenantResolver::class);
        $this->app->singleton(Services\QuestionMatcher::class, fn() => new Services\QuestionMatcher((array) config('ai-support.answer_reuse.synonyms', [])));
        $this->app->singleton(Services\AnswerReuseService::class);
        $this->app->singleton(Services\FeedbackService::class);
        $this->app->singleton(Services\AiChatService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'ai-support');
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');

        RateLimiter::for('ai-support-chat', function (Request $request) {
            $security = app(Services\SecuritySettings::class);
            $key = $request->user()?->getAuthIdentifier() ?: $request->ip();

            // Outer route-level safety burst limiter; fine-grained session/IP limits run inside ChatController.
            $limit = $request->user() !== null
                ? max(1, $security->rateLimitPerMinute())
                : max(1, $security->ipRateLimitPerMinute());

            return Limit::perMinute($limit)
                ->by('route:' . $key)
                ->response(function (Request $req, array $headers) {
                    $retryAfter = (int) ($headers['Retry-After'] ?? 60);

                    return response()->json([
                        'message' => 'Too many chat requests. Please wait a moment before trying again.',
                        'code' => 'rate_limit_exceeded',
                        'retry_after' => $retryAfter,
                    ], 429, $headers);
                });
        });

        RateLimiter::for('ai-support-widget-session', function (Request $request) {
            return Limit::perMinute(30)
                ->by('session-init:' . ($request->ip() ?: 'unknown'))
                ->response(function (Request $req, array $headers) {
                    return response()->json([
                        'message' => 'Too many session initialization requests. Please wait a moment.',
                        'code' => 'rate_limit_exceeded',
                        'retry_after' => (int) ($headers['Retry-After'] ?? 60),
                    ], 429, $headers);
                });
        });

        RateLimiter::for('ai-support-feedback', function (Request $request) {
            return Limit::perMinute(30)
                ->by('feedback:' . ($request->ip() ?: 'unknown'))
                ->response(function (Request $req, array $headers) {
                    return response()->json([
                        'message' => 'Too many feedback requests. Please wait a moment.',
                        'code' => 'rate_limit_exceeded',
                        'retry_after' => (int) ($headers['Retry-After'] ?? 60),
                    ], 429, $headers);
                });
        });

        Blade::component('ai-support::widget', \MaheshKerai\SupportAssistant\View\Components\Widget::class);

        $this->commands([SyncDocumentationCommand::class, IndexAnswersCommand::class]);

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__ . '/../config/ai-support.php' => config_path('ai-support.php')], 'ai-support-config');
            $this->publishes([__DIR__ . '/../resources/views' => resource_path('views/vendor/ai-support')], 'ai-support-views');
        }
    }
}
