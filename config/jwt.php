<?php

return [

    /*
    |--------------------------------------------------------------------------
    | JWT signing secret
    |--------------------------------------------------------------------------
    |
    | Used to sign HS256 access tokens. Defaults to the APP_KEY when not set.
    | Generate a strong secret with: php -r "echo base64_encode(random_bytes(32));"
    |
    */

    'secret' => env('JWT_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | Access token TTL (minutes)
    |--------------------------------------------------------------------------
    */

    'access_ttl_minutes' => (int) env('JWT_ACCESS_TTL_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Refresh token TTL (days)
    |--------------------------------------------------------------------------
    */

    'refresh_ttl_days' => (int) env('JWT_REFRESH_TTL_DAYS', 30),

];
