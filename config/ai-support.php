<?php

return [
    'enabled' => env('AI_SUPPORT_ENABLED', true),
    'api_enabled' => env('AI_SUPPORT_API_ENABLED', true),
    'database' => [
        'connection' => env('AI_SUPPORT_DB_CONNECTION', 'mysql'),
    ],
    'product_id' => env('AI_SUPPORT_PRODUCT_ID', 'your-product'),
    'admin_middleware' => ['web', 'auth'],
    'api_middleware' => ['api', 'throttle:ai-support-chat'],
    'admin_path' => env('AI_SUPPORT_ADMIN_PATH', 'ai-support'),
    'api_prefix' => env('AI_SUPPORT_API_PREFIX', 'api/ai-support'),
    'provider' => env('AI_SUPPORT_PROVIDER', 'gemini'),
    'model' => env('AI_SUPPORT_MODEL', 'gemini-3.5-flash-lite'),
    'fallback_models' => array_values(array_filter(array_map('trim', explode(',', (string) env('AI_SUPPORT_FALLBACK_MODELS', 'gemini-3.6-flash,gemini-3.5-flash'))))),
    'api_key' => env('AI_SUPPORT_API_KEY'),
    'gemini_endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models',
    'widget' => [
        'enabled' => true,
        'position' => 'bottom-right',
        'title' => 'AI Support Assistant',
        'welcome_message' => 'Hello! How can we help you today?',
        'primary_color' => '#2563eb',
        'show_label' => true,
    ],
    'retrieval' => [
        'max_documents' => 5,
        'max_context_characters' => 24000,
    ],
    'chat' => [
        'max_message_length' => 2000,
        'max_output_tokens' => 1500,
        'rate_limit_per_minute' => 10,
        'fallback_message' => "I couldn't find an answer in the documentation. Please contact our support team.",
        'temperature' => 0.2,
    ],
    'documentation' => [
        'user_agent' => 'MaheshKerai-SupportAssistant/1.0',
        'timeout' => 25,
    ],
];
