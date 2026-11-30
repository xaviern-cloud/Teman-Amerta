<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('pesanan:expire', function () {
    \App\Services\PaymentReservation::expireDue();
})->purpose('Lepaskan stok pesanan yang melewati batas pembayaran');

\Illuminate\Support\Facades\Schedule::command('pesanan:expire')->everyMinute()->withoutOverlapping();
