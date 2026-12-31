<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Adoublee application limits
    |--------------------------------------------------------------------------
    */

    'max_upload_size_kb' => (int) env('MAX_UPLOAD_SIZE_KB', 5120),
    'max_rows' => (int) env('MAX_ROWS', 5000),
    'max_columns' => (int) env('MAX_COLUMNS', 30),
    'max_xlsx_uncompressed_mb' => (int) env('MAX_XLSX_UNCOMPRESSED_MB', 100),
    'source_fetch_timeout_seconds' => (int) env('SOURCE_FETCH_TIMEOUT_SECONDS', 10),
    'ai_sample_rows' => (int) env('AI_SAMPLE_ROWS', 20),
    'max_share_groups' => (int) env('MAX_SHARE_GROUPS', 500),
    'ai_requests_per_user_per_day' => (int) env('AI_REQUESTS_PER_USER_PER_DAY', 10),
    'ai_requests_global_per_day' => (int) env('AI_REQUESTS_GLOBAL_PER_DAY', 200),
    'ai_requests_per_minute' => (int) env('AI_REQUESTS_PER_MINUTE', 8),
    'ai_quota_timezone' => (string) env('AI_QUOTA_TIMEZONE', 'Asia/Jakarta'),
    'login_failure_limit' => (int) env('LOGIN_FAILURE_LIMIT', 5),
    'login_failure_decay_minutes' => (int) env('LOGIN_FAILURE_DECAY_MINUTES', 15),
    'public_share_rate_limit' => (int) env('PUBLIC_SHARE_RATE_LIMIT', 60),

    'ai_provider' => env('AI_PROVIDER', 'openai'),
    'ai_base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1'),
    'ai_api_key' => env('AI_API_KEY', ''),
    'ai_model' => env('AI_MODEL', 'gpt-4o-mini'),
    'ai_timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 30),
    'ai_max_retries' => (int) env('AI_MAX_RETRIES', 1),

    'admin_name' => env('ADMIN_NAME', 'Administrator'),
    'admin_email' => env('ADMIN_EMAIL', 'admin@example.com'),
    'admin_password' => env('ADMIN_PASSWORD', 'password'),

];
