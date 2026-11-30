<?php

namespace App\Http\Middleware;

use App\Services\PaymentReservation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ExpireLocalReservations
{
    public function handle(Request $request, Closure $next)
    {
        // Laragon can serve the shop without a running scheduler.
        if (app()->environment('local', 'testing')
            && $request->is('/', 'katalog*', 'cart*', 'checkout*', 'pesanan*', 'akun/pesanan*', 'lacak_pesanan', 'admin/*')
            && Schema::hasColumn('pesanan', 'batas_pembayaran')) {
            PaymentReservation::expireDue();
        }

        return $next($request);
    }
}
