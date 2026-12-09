<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('pesanan:expire', function () {
    \App\Services\PaymentReservation::expireDue();
})->purpose('Lepaskan stok pesanan yang melewati batas pembayaran');

Artisan::command('pesanan:reconcile', function () {
    $count = \App\Services\PaymentReservation::reconcilePendingMidtrans();
    $this->info("Rekonsiliasi Midtrans selesai: {$count} transaksi disinkronkan.");
})->purpose('Sinkronkan status pembayaran Midtrans yang tertunda atau butuh rekonsiliasi');

\Illuminate\Support\Facades\Schedule::command('pesanan:expire')->everyMinute()->withoutOverlapping();
\Illuminate\Support\Facades\Schedule::command('pesanan:reconcile')->everyFiveMinutes()->withoutOverlapping();
\Illuminate\Support\Facades\Schedule::command('media:cleanup')->daily()->withoutOverlapping();
