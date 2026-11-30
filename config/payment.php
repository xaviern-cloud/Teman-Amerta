<?php

return [
    'minutes' => max(1, (int) env('PAYMENT_RESERVATION_MINUTES', 30)),
    'bank' => env('PAYMENT_BANK'),
    'account' => env('PAYMENT_ACCOUNT'),
    'recipient' => env('PAYMENT_RECIPIENT'),
];
