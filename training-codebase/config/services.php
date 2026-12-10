<?php

declare(strict_types=1);

return [
    'payment_gateway' => [
        'url' => env('PAYMENT_GATEWAY_URL', 'https://gateway.example.test'),
        'key' => env('PAYMENT_GATEWAY_KEY'),
        'webhook_secret' => env('PAYMENT_GATEWAY_WEBHOOK_SECRET'),
        'timeout_seconds' => (int) env('PAYMENT_GATEWAY_TIMEOUT', 10),
    ],
];
