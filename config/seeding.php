<?php

return [
    'admin_email' => env('ADMIN_EMAIL') ?: env('SEED_ADMIN_EMAIL'),
    'admin_password' => env('SEED_ADMIN_PASSWORD'),
    'demo_data' => env('SEED_DEMO_DATA', false),
    'demo_password' => env('SEED_DEMO_PASSWORD'),
];
