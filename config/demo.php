<?php

declare(strict_types=1);

return [
    'enabled' => (bool) env('DEMO_ENABLED', true),

    'slug' => (string) env('DEMO_SLUG', 'demo'),

    'owner_email' => (string) env('DEMO_OWNER_EMAIL', 'demo@aurobarber.com.br'),

    'owner_password' => (string) env('DEMO_OWNER_PASSWORD', 'Demo@1234'),

    'barber_email' => (string) env('DEMO_BARBER_EMAIL', 'barbeiro@aurobarber.com.br'),

    'barber_password' => (string) env('DEMO_BARBER_PASSWORD', 'Demo@1234'),

    'reset_interval_hours' => max(1, (int) env('DEMO_RESET_INTERVAL_HOURS', 3)),

    'show_login_hints' => (bool) env('DEMO_SHOW_LOGIN_HINTS', true),

    'limits' => [
        'professionals' => 6,
        'services' => 20,
        'products' => 30,
        'users' => 5,
    ],
];
