<?php

namespace App\Services;

use App\Models\PaymentSetting;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\VarianProduk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
        Pesanan::where('status', Pesanan::WAITING)->where('batas_pembayaran', '<=', now())
            ->select('id_pesanan')->chunkById(100, function ($orders) {
                foreach ($orders as $candidate) {
                    DB::transaction(function () use ($candidate) {
                        $order = Pesanan::whereKey($candidate->getKey())->lockForUpdate()->first();
                        if ($order?->status === Pesanan::WAITING && $order->batas_pembayaran->lte(now())) {
                            self::releaseStock($order);
                            $order->update(['status' => Pesanan::EXPIRED]);
                        }
                    }, 3);
                }
            }, 'id_pesanan');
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
