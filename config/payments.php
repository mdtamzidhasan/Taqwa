<?php

return [
    'driver' => env('PAYMENT_DRIVER', 'texon'),
    'max_amount' => env('DONATION_MAX_AMOUNT', '1000000.00'),
    'texon' => [
        'base_url' => 'https://pay.texonltd.com/api/v1',
        'api_key' => env('TEXONPAY_API_KEY'),
        'webhook_secret' => env('TEXONPAY_WEBHOOK_SECRET'),
        'mode' => env('TEXONPAY_MODE', 'sandbox'),
        'expires_in_minutes' => 60,
    ],
];
