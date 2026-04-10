<?php

return [
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),
    'bootstrap_user' => [
        'name' => env('ADMIN_NAME', 'Yonetici Kullanici'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],
    'api_tokens' => [
        'default_expiration_days' => (int) env('ADMIN_API_TOKEN_TTL_DAYS', 30),
    ],
];
