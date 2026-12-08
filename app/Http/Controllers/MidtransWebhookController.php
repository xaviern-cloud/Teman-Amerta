<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\MidtransService;
use App\Services\PaymentReservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    /** Proses notifikasi callback/webhook resmi dari Midtrans secara idempoten. */
    public function handle(Request $request, MidtransService $midtrans): JsonResponse
    {
        $payload = $request->all();

        if (! $midtrans->verifySignature($payload)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $gatewayOrderId = (string) ($payload['order_id'] ?? '');
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');
        $paymentType = (string) ($payload['payment_type'] ?? 'midtrans');

        $payment = Pembayaran::query()->where('gateway_order_id', $gatewayOrderId)->first();
        if (! $payment) {
            return response()->json(['message' => 'Transaksi tidak ditemukan.'], 404);
        }

        DB::transaction(function () use ($payment, $transactionStatus, $fraudStatus, $paymentType, $payload) {
            $lockedPayment = Pembayaran::query()->whereKey($payment->id_pembayaran)->lockForUpdate()->firstOrFail();
            $order = Pesanan::query()->whereKey($lockedPayment->id_pesanan)->lockForUpdate()->firstOrFail();

            $lockedPayment->gateway_status = $transactionStatus;
            $lockedPayment->gateway_payload = $payload;

            $isSuccess = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'));

            if ($isSuccess) {
                $lockedPayment->status = 'TERVERIFIKASI';
                $lockedPayment->diverifikasi_pada = $lockedPayment->diverifikasi_pada ?? now();
                $lockedPayment->catatan_verifikasi = 'Terverifikasi otomatis via Midtrans (' . $paymentType . ').';
                $lockedPayment->save();

                if (in_array($order->status, [Pesanan::WAITING, 'MENUNGGU VERIFIKASI', 'PEMBAYARAN DITOLAK'], true)) {
                    $order->update(['status' => 'DIPROSES']);
                }

                return;
            }

            if (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
                if (! in_array($order->status, ['DIPROSES', 'SIAP DIAMBIL', 'SELESAI'], true)) {
                    PaymentReservation::releaseStock($order);
                    $order->update([
                        'status' => $transactionStatus === 'expire' ? Pesanan::EXPIRED : 'PEMBAYARAN DITOLAK',
                    ]);
                }

                $lockedPayment->status = 'DITOLAK';
                $lockedPayment->diverifikasi_pada = now();
                $lockedPayment->catatan_verifikasi = 'Pembayaran Midtrans berstatus ' . $transactionStatus . '.';
                $lockedPayment->save();

                return;
            }

            $lockedPayment->save();
        });

        return response()->json(['message' => 'OK']);
    }
}
