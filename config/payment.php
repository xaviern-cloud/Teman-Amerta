<?php

return [
    'minutes' => max(1, (int) env('PAYMENT_RESERVATION_MINUTES', 30)),
    'bank' => env('PAYMENT_BANK'),
    'account' => env('PAYMENT_ACCOUNT'),
    'recipient' => env('PAYMENT_RECIPIENT'),
    'midtrans' => [
        'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'signature_secret_key' => env('MIDTRANS_SIGNATURE_SECRET_KEY'),
        'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
        'is_sanitized' => filter_var(env('MIDTRANS_IS_SANITIZED', true), FILTER_VALIDATE_BOOLEAN),
        'is_3ds' => filter_var(env('MIDTRANS_IS_3DS', true), FILTER_VALIDATE_BOOLEAN),
        'enabled_payments' => ['qris', 'other_qris', 'bca_va', 'bni_va', 'bri_va', 'permata_va', 'echannel', 'gopay', 'shopeepay'],
    ],
];
