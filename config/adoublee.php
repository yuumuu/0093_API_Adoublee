<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Adoublee application limits
    |--------------------------------------------------------------------------
    */

    'max_upload_size_kb' => (int) env('MAX_UPLOAD_SIZE_KB', 10240),
    'max_rows' => (int) env('MAX_ROWS', 10000),
    'max_columns' => (int) env('MAX_COLUMNS', 50),
    'ai_sample_rows' => (int) env('AI_SAMPLE_ROWS', 20),
    'max_share_groups' => (int) env('MAX_SHARE_GROUPS', 500),
    'ai_requests_per_user_per_day' => (int) env('AI_REQUESTS_PER_USER_PER_DAY', 20),
    'login_failure_limit' => (int) env('LOGIN_FAILURE_LIMIT', 5),
    'login_failure_decay_minutes' => (int) env('LOGIN_FAILURE_DECAY_MINUTES', 15),

];
