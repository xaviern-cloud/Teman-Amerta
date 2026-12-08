<?php

namespace App\Services;

use App\Models\PaymentSetting;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\VarianProduk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PaymentReservation
{
    public static function destination(): ?array
    {
        if (Schema::hasTable('payment_settings')) {
            $setting = PaymentSetting::current();
            if ($setting && filled($setting->bank) && filled($setting->account) && filled($setting->recipient)) {
                return [
                    'bank' => $setting->bank,
                    'account' => $setting->account,
                    'recipient' => $setting->recipient,
                    'instructions' => $setting->instructions,
                    'gateway_mode' => $setting->gateway_mode ?: 'hybrid',
                    'demo' => false,
                ];
            }
        }

        $bank = config('payment.bank');
        $account = config('payment.account');
        $recipient = config('payment.recipient');
        if (filled($bank) && filled($account) && filled($recipient)) {
            return compact('bank', 'account', 'recipient') + ['demo' => false];
        }

        return app()->environment('local', 'testing') ? [
            'bank' => 'Bank Simulasi Amerta', 'account' => 'DEMO-AMERTA-001',
            'recipient' => 'Panitia Demo TemanAmerta', 'demo' => true,
        ] : null;
    }

    public static function expireDue(): void
    {
        $midtrans = app(MidtransService::class);
        $midtransReady = MidtransService::isConfigured();

        Pesanan::where('status', Pesanan::WAITING)->where('batas_pembayaran', '<=', now())
            ->select('id_pesanan')->chunkById(100, function ($orders) use ($midtrans, $midtransReady) {
                foreach ($orders as $candidate) {
                    $activeMidtrans = Pembayaran::query()
                        ->where('id_pesanan', $candidate->getKey())
                        ->where('metode_pembayaran', 'midtrans')
                        ->where('status', 'MENUNGGU PEMBAYARAN')
                        ->whereNotNull('gateway_order_id')
                        ->latest('id_pembayaran')
                        ->first();

                    if ($activeMidtrans && $midtransReady) {
                        try {
                            $statusData = $midtrans->getTransactionStatus($activeMidtrans->gateway_order_id);
                        } catch (Throwable $exception) {
                            // Jangan lepaskan stok berdasarkan asumsi saat API Midtrans gagal/timeout.
                            $activeMidtrans->update([
                                'needs_reconciliation' => true,
                                'reconciliation_note' => 'Timeout/gagal memeriksa status Midtrans saat expiry: ' . $exception->getMessage(),
                            ]);

                            continue;
                        }

                        if ($statusData['found'] ?? false) {
                            $synced = $midtrans->syncPaymentFromStatus($activeMidtrans, $statusData, 'scheduler_expiry');
                            if ($synced->status === 'TERVERIFIKASI' || $synced->pesanan()->value('status') !== Pesanan::WAITING) {
                                continue;
                            }

                            if (($statusData['transaction_status'] ?? '') === 'pending') {
                                $midtrans->expireTransaction($activeMidtrans->gateway_order_id);
                            }
                        } else {
                            // Snap session 404: customer belum memilih metode pembayaran saat batas waktu habis.
                            $midtrans->expireTransaction($activeMidtrans->gateway_order_id);
                        }
                    }

                    DB::transaction(function () use ($candidate) {
                        $order = Pesanan::whereKey($candidate->getKey())->lockForUpdate()->first();
                        if ($order?->status === Pesanan::WAITING && $order->batas_pembayaran->lte(now())) {
                            self::releaseStock($order);
                            $order->update(['status' => Pesanan::EXPIRED]);

                            Pembayaran::query()
                                ->where('id_pesanan', $order->id_pesanan)
                                ->where('metode_pembayaran', 'midtrans')
                                ->where('status', 'MENUNGGU PEMBAYARAN')
                                ->update([
                                    'status' => 'DITOLAK',
                                    'expired_at' => now(),
                                    'diverifikasi_pada' => now(),
                                    'catatan_verifikasi' => 'Sesi pembayaran melewati batas waktu 30 menit.',
                                ]);
                        }
                    }, 3);
                }
            }, 'id_pesanan');
    }

    /** Rekonsiliasi terjadwal untuk pembayaran Midtrans yang masih pending atau ditandai perlu rekonsiliasi. */
    public static function reconcilePendingMidtrans(): int
    {
        if (! MidtransService::isConfigured()) {
            return 0;
        }

        $midtrans = app(MidtransService::class);
        $count = 0;

        Pembayaran::query()
            ->where('metode_pembayaran', 'midtrans')
            ->whereNotNull('gateway_order_id')
            ->where(function ($query) {
                $query->where('status', 'MENUNGGU PEMBAYARAN')
                    ->orWhere('needs_reconciliation', true);
            })
            ->orderBy('id_pembayaran')
            ->limit(50)
            ->get()
            ->each(function (Pembayaran $payment) use ($midtrans, &$count) {
                try {
                    $statusData = $midtrans->getTransactionStatus($payment->gateway_order_id);
                    if ($statusData['found'] ?? false) {
                        $midtrans->syncPaymentFromStatus($payment, $statusData, 'scheduled_reconcile');
                        $count++;
                    }
                } catch (Throwable) {
                }
            });

        return $count;
    }

    /** Caller holds the order lock and changes its status in the same transaction. */
    public static function releaseStock(Pesanan $order): void
    {
        if (in_array($order->status, Pesanan::RELEASED, true)) {
            return;
        }
        foreach ($order->itemPesanan()->with('batchProduk')->orderBy('id_batch_produk')->get() as $item) {
            if ($item->id_varian) {
                VarianProduk::whereKey($item->id_varian)->increment('ketersediaan', $item->jumlah);
            } else {
                Produk::whereKey($item->batchProduk->id_produk)->whereNotNull('ketersediaan_dasar')
                    ->increment('ketersediaan_dasar', $item->jumlah);
            }
        }
    }
}
