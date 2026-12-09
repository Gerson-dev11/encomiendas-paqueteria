<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | PIN / Password Pepper
    |--------------------------------------------------------------------------
    |
    | Server-side secret combined with user credentials via HMAC-SHA256 before
    | hashing with Argon2id. Keep this value strictly in .env / secret manager.
    |
    */
    'pepper' => env('AUTH_PIN_PEPPER', ''),

    /*
    |--------------------------------------------------------------------------
    | Signed & Encrypted Auth Cookie
    |--------------------------------------------------------------------------
    */
    'cookie' => [
        'name' => env('AUTH_COOKIE_NAME', 'enc_auth_token'),
        'ttl_minutes' => (int) env('AUTH_COOKIE_TTL', 10080),
        'path' => '/',
        'domain' => env('SESSION_DOMAIN'),
        'secure' => (bool) env('AUTH_COOKIE_SECURE', env('APP_ENV') === 'production'),
        'same_site' => env('AUTH_COOKIE_SAME_SITE', 'lax'),
    ],

    /*
    |--------------------------------------------------------------------------
    | RBAC Configuration
    |--------------------------------------------------------------------------
    */
    'rbac' => [
        'default_role' => 'repartidor',
        'admin_role' => 'admin',
        'secretary_role' => 'secretaria',
        'driver_role' => 'repartidor',
        'cache_ttl_seconds' => (int) env('RBAC_CACHE_TTL', 3600),
        'cache_prefix' => 'rbac:user:',
    ],
];
