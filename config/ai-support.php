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
        'template' => 'classic',
    ],
    'retrieval' => [
        'max_documents' => 5,
        // Documentation sent to the model per question. Long pages are cut to the part about the question.
        'max_context_characters' => 16000,
        'max_primary_document_characters' => 8000,
        'max_related_document_characters' => 2000,
    ],
    'answer_reuse' => [
        // Serve a stored answer when a new question reliably matches one already answered.
        'enabled' => (bool) env('AI_SUPPORT_ANSWER_REUSE', true),
        // 0.5 - 1.0. Lower values reuse more often and risk looser matches.
        'similarity_threshold' => (float) env('AI_SUPPORT_ANSWER_SIMILARITY', 0.92),
        // Stored answers older than this are regenerated. 0 = no age limit (documentation changes still expire them).
        'max_age_days' => (int) env('AI_SUPPORT_ANSWER_MAX_AGE_DAYS', 30),
        'max_candidates' => 50,
        'max_question_length' => 300,
        // When wording differs too much to match locally but the questions are closely related, ask the
        // model whether they mean the same. Sends questions only, a fraction of the cost of an answer.
        'ai_matching' => (bool) env('AI_SUPPORT_ANSWER_AI_MATCHING', true),
        // How far a Like lifts an answer that already passed the similarity threshold. Disliked answers are not served.
        'feedback_weight' => 0.05,
        // Extra word => canonical word pairs for your domain, e.g. ['ward' => 'student'].
        'synonyms' => [],
        // Also reuse answers for external POST /chat callers. Multi-tenant apps need a tenant_resolver first.
        'include_api' => (bool) env('AI_SUPPORT_ANSWER_REUSE_API', false),
        // Class implementing MaheshKerai\SupportAssistant\Contracts\ResolvesTenant. When null, answers are
        // isolated by default database name plus the user attribute below.
        'tenant_resolver' => null,
        'tenant_user_attribute' => 'school_id',
    ],
    'feedback' => [
        // Like / Dislike buttons on widget answers.
        'enabled' => (bool) env('AI_SUPPORT_FEEDBACK', true),
    ],
    'chat' => [
        'max_message_length' => (int) env('AI_SUPPORT_MAX_MESSAGE_LENGTH', 2000),
        'max_output_tokens' => (int) env('AI_SUPPORT_MAX_OUTPUT_TOKENS', 1500),
        'rate_limit_per_minute' => (int) env('AI_SUPPORT_RATE_LIMIT_PER_MINUTE', 10),
        'fallback_message' => "I couldn't find an answer in the documentation. Please contact our support team.",
        'temperature' => 0.2,
    ],
    'security' => [
        'max_payload_bytes' => (int) env('AI_SUPPORT_MAX_PAYLOAD_BYTES', 16384),
        'max_messages_per_conversation' => (int) env('AI_SUPPORT_MAX_MESSAGES_PER_CONVERSATION', 40),
        'duplicate_window_seconds' => (int) env('AI_SUPPORT_DUPLICATE_WINDOW_SECONDS', 20),
        'session_ttl_minutes' => (int) env('AI_SUPPORT_SESSION_TTL_MINUTES', 1440),
        'allowed_origins' => env('AI_SUPPORT_ALLOWED_ORIGINS', ''),
        'rate_limit_per_minute' => (int) env('AI_SUPPORT_RATE_LIMIT_PER_MINUTE', 10),
        'rate_limit_per_hour' => (int) env('AI_SUPPORT_RATE_LIMIT_PER_HOUR', 60),
        'ip_rate_limit_per_minute' => (int) env('AI_SUPPORT_IP_RATE_LIMIT_PER_MINUTE', 25),
        'ip_rate_limit_per_hour' => (int) env('AI_SUPPORT_IP_RATE_LIMIT_PER_HOUR', 150),
        'block_threshold' => (int) env('AI_SUPPORT_BLOCK_THRESHOLD', 8),
        'block_duration_minutes' => (int) env('AI_SUPPORT_BLOCK_DURATION_MINUTES', 15),
        'log_channel' => env('AI_SUPPORT_SECURITY_LOG_CHANNEL'),
        'recaptcha' => [
            'enabled' => (bool) env('AI_SUPPORT_RECAPTCHA_ENABLED', false),
            'version' => env('AI_SUPPORT_RECAPTCHA_VERSION', 'v3'),
            'site_key' => env('AI_SUPPORT_RECAPTCHA_SITE_KEY', ''),
            'secret_key' => env('AI_SUPPORT_RECAPTCHA_SECRET_KEY', ''),
            'min_score' => (float) env('AI_SUPPORT_RECAPTCHA_MIN_SCORE', 0.5),
            'skip_authenticated' => (bool) env('AI_SUPPORT_RECAPTCHA_SKIP_AUTH', true),
            'verify_endpoint' => 'https://www.google.com/recaptcha/api/siteverify',
            'timeout' => 8,
        ],
    ],
    'documentation' => [
        'user_agent' => 'MaheshKerai-SupportAssistant/1.0',
        'timeout' => 25,
    ],
];
