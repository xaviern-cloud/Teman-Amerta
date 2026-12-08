<?php

return [
    'minutes' => max(1, (int) env('PAYMENT_RESERVATION_MINUTES', 30)),
    'bank' => env('PAYMENT_BANK'),
    'account' => env('PAYMENT_ACCOUNT'),
    'recipient' => env('PAYMENT_RECIPIENT'),
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
    ],
];
