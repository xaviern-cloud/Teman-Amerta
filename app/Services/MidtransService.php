<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class MidtransService
{
    public static function isConfigured(): bool
    {
        return filled(config('payment.midtrans.server_key'))
            && filled(config('payment.midtrans.client_key'))
            && self::environmentMismatch() === null;
    }

    /** Validasi kesesuaian prefix kredensial dengan flag MIDTRANS_IS_PRODUCTION. */
    public static function environmentMismatch(): ?string
    {
        $serverKey = (string) config('payment.midtrans.server_key');
        $clientKey = (string) config('payment.midtrans.client_key');
        $isProd = (bool) config('payment.midtrans.is_production');

        if ($serverKey === '' && $clientKey === '') {
            return null;
        }

        $hasSandboxPrefix = str_starts_with($serverKey, 'SB-') || str_starts_with($clientKey, 'SB-');
        $hasProdPrefix = ($serverKey !== '' && ! str_starts_with($serverKey, 'SB-'))
            || ($clientKey !== '' && ! str_starts_with($clientKey, 'SB-'));

        if (! $isProd && $hasProdPrefix && ! $hasSandboxPrefix) {
            return 'Kredensial Production terdeteksi saat MIDTRANS_IS_PRODUCTION=false. Hentikan pengujian dan gunakan Sandbox keys.';
        }

        if ($isProd && $hasSandboxPrefix) {
            return 'Kredensial Sandbox terdeteksi saat MIDTRANS_IS_PRODUCTION=true.';
        }

        return null;
    }

    public static function snapJsUrl(): string
    {
        return config('payment.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    public static function snapApiUrl(): string
    {
        return config('payment.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public static function coreApiBaseUrl(): string
    {
        return config('payment.midtrans.is_production')
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    /** Buat transaksi Snap Midtrans dan kembalikan token beserta redirect_url. */
    public function createSnapTransaction(Pesanan $order, string $gatewayOrderId, ?string $preferredChannel = null): array
    {
        if ($mismatch = self::environmentMismatch()) {
            throw new RuntimeException($mismatch);
        }

        $serverKey = (string) config('payment.midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('Kunci server Midtrans belum dikonfigurasi.');
        }

        $order->loadMissing(['pengguna', 'itemPesanan']);
        $grossAmount = (int) round((float) $order->total_pembayaran);

        $remainingMinutes = $order->batas_pembayaran
            ? max(1, (int) ceil(($order->batas_pembayaran->getTimestamp() - now()->getTimestamp()) / 60))
            : max(1, (int) config('payment.minutes', 30));

        $itemDetails = [];
        $itemsSum = 0;
        foreach ($order->itemPesanan as $item) {
            $unitPrice = (int) round((float) $item->harga_satuan);
            $qty = (int) $item->jumlah;
            $itemsSum += $unitPrice * $qty;
            $itemDetails[] = [
                'id' => 'ITEM-' . $item->id_item_pesanan,
                'price' => $unitPrice,
                'quantity' => $qty,
                'name' => mb_substr($item->nama_produk_transaksi . ($item->nama_varian_transaksi ? ' (' . $item->nama_varian_transaksi . ')' : ''), 0, 50),
            ];
        }

        $enabledPayments = $this->resolveEnabledPayments($preferredChannel);

        $payload = [
            'transaction_details' => [
                'order_id' => $gatewayOrderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => mb_substr((string) ($order->pengguna?->nama ?? 'Pelanggan'), 0, 50),
                'email' => (string) ($order->pengguna?->email ?? ''),
                'phone' => (string) ($order->pengguna?->no_hp ?? ''),
            ],
            'credit_card' => [
                'secure' => (bool) config('payment.midtrans.is_3ds', true),
            ],
            'enabled_payments' => $enabledPayments,
            'expiry' => [
                'start_time' => now()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => min($remainingMinutes, max(1, (int) config('payment.minutes', 30))),
            ],
        ];

        if ($itemDetails !== [] && $itemsSum === $grossAmount) {
            $payload['item_details'] = $itemDetails;
        }

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post(self::snapApiUrl(), $payload);
        } catch (Throwable $exception) {
            throw new RuntimeException('Koneksi ke Midtrans gagal atau timeout: ' . $exception->getMessage(), 0, $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Gagal membuat transaksi Midtrans: ' . ($response->json('error_messages.0') ?? $response->status()));
        }

        return [
            'token' => (string) $response->json('token'),
            'redirect_url' => (string) $response->json('redirect_url'),
        ];
    }

    /**
     * Verifikasi signature SHA-512 notifikasi webhook dari Midtrans.
     * Menggunakan MIDTRANS_SIGNATURE_SECRET_KEY (dokumentasi resmi Midtrans terbaru).
     */
    public function verifySignature(array $payload): bool
    {
        $secretKey = (string) config('payment.midtrans.signature_secret_key');
        if ($secretKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $secretKey);

        return hash_equals($expected, $signatureKey);
    }

    /**
     * Ambil status transaksi langsung dari Midtrans GET Status API (/v2/{order_id}/status).
     * Mengembalikan found=false bila HTTP 404 (sesi Snap belum memiliki transaksi terpilih).
     */
    public function getTransactionStatus(string $gatewayOrderId): array
    {
        if ($mismatch = self::environmentMismatch()) {
            throw new RuntimeException($mismatch);
        }

        $serverKey = (string) config('payment.midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('Kunci server Midtrans belum dikonfigurasi.');
        }

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(12)
                ->get(self::coreApiBaseUrl() . '/' . urlencode($gatewayOrderId) . '/status');
        } catch (Throwable $exception) {
            throw new RuntimeException('Gagal menghubungi Midtrans Status API: ' . $exception->getMessage(), 0, $exception);
        }

        if ($response->status() === 404) {
            return [
                'found' => false,
                'http_status' => 404,
                'order_id' => $gatewayOrderId,
                'transaction_id' => null,
                'transaction_status' => null,
                'fraud_status' => null,
                'payment_type' => null,
                'gross_amount' => null,
                'currency' => null,
                'settlement_time' => null,
                'expiry_time' => null,
                'raw' => [],
            ];
        }

        if (! $response->successful()) {
            throw new RuntimeException('Midtrans Status API mengembalikan HTTP ' . $response->status());
        }

        $json = $response->json() ?? [];

        return [
            'found' => true,
            'http_status' => $response->status(),
            'order_id' => (string) ($json['order_id'] ?? $gatewayOrderId),
            'transaction_id' => isset($json['transaction_id']) ? (string) $json['transaction_id'] : null,
            'transaction_status' => isset($json['transaction_status']) ? (string) $json['transaction_status'] : null,
            'fraud_status' => isset($json['fraud_status']) ? (string) $json['fraud_status'] : null,
            'payment_type' => isset($json['payment_type']) ? (string) $json['payment_type'] : null,
            'gross_amount' => isset($json['gross_amount']) ? (string) $json['gross_amount'] : null,
            'currency' => isset($json['currency']) ? (string) $json['currency'] : 'IDR',
            'settlement_time' => isset($json['settlement_time']) ? (string) $json['settlement_time'] : null,
            'expiry_time' => isset($json['expiry_time']) ? (string) $json['expiry_time'] : null,
            'raw' => $this->sanitizePayload($json),
        ];
    }

    /** Kedaluwarsakan transaksi Midtrans secara eksplisit saat batas waktu habis. */
    public function expireTransaction(string $gatewayOrderId): bool
    {
        $serverKey = (string) config('payment.midtrans.server_key');
        if ($serverKey === '' || self::environmentMismatch() !== null) {
            return false;
        }

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(10)
                ->post(self::coreApiBaseUrl() . '/' . urlencode($gatewayOrderId) . '/expire');

            return $response->successful() || in_array($response->status(), [404, 412], true);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Sinkronisasi status pembayaran & pesanan secara idempoten dari respons status Midtrans.
     * Dipakai bersama oleh Webhook, Refresh Customer, Sync Admin, dan Scheduled Reconciliation.
     */
    public function syncPaymentFromStatus(Pembayaran $payment, array $statusData, string $source = 'reconcile'): Pembayaran
    {
        return DB::transaction(function () use ($payment, $statusData, $source) {
            $lockedPayment = Pembayaran::query()->whereKey($payment->id_pembayaran)->lockForUpdate()->firstOrFail();
            $order = Pesanan::query()->whereKey($lockedPayment->id_pesanan)->lockForUpdate()->firstOrFail();

            $lockedPayment->last_synced_at = now();

            if (! ($statusData['found'] ?? true)) {
                $lockedPayment->save();

                return $lockedPayment;
            }

            $transactionStatus = (string) ($statusData['transaction_status'] ?? '');
            $fraudStatus = (string) ($statusData['fraud_status'] ?? '');
            $paymentType = (string) ($statusData['payment_type'] ?? $lockedPayment->payment_method ?? 'midtrans');
            $transactionId = $statusData['transaction_id'] ?? $lockedPayment->gateway_transaction_id;
            $grossAmount = $statusData['gross_amount'] ?? null;
            $currency = (string) ($statusData['currency'] ?? 'IDR');

            if ($grossAmount !== null) {
                $expectedRupiah = (int) round((float) $lockedPayment->nominal_pembayaran);
                $actualRupiah = (int) round((float) $grossAmount);
                if ($actualRupiah !== $expectedRupiah) {
                    $lockedPayment->needs_reconciliation = true;
                    $lockedPayment->reconciliation_note = "Nominal gateway ({$actualRupiah}) tidak sesuai tagihan ({$expectedRupiah}).";
                    $lockedPayment->gateway_payload = $this->sanitizePayload($statusData['raw'] ?? $statusData);
                    $lockedPayment->save();

                    return $lockedPayment;
                }
            }

            if ($currency !== '' && strtoupper($currency) !== 'IDR') {
                $lockedPayment->needs_reconciliation = true;
                $lockedPayment->reconciliation_note = "Mata uang gateway ({$currency}) bukan IDR.";
                $lockedPayment->save();

                return $lockedPayment;
            }

            $lockedPayment->gateway_status = $transactionStatus !== '' ? $transactionStatus : $lockedPayment->gateway_status;
            $lockedPayment->payment_method = $paymentType !== '' ? $paymentType : $lockedPayment->payment_method;
            $lockedPayment->gateway_transaction_id = $transactionId;
            if (! empty($statusData['expiry_time'])) {
                try {
                    $lockedPayment->expired_at = Carbon::parse($statusData['expiry_time']);
                } catch (Throwable) {
                }
            }
            $lockedPayment->gateway_payload = $this->sanitizePayload($statusData['raw'] ?? $statusData);

            $isSuccess = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'));

            if ($isSuccess) {
                $paidAt = $lockedPayment->paid_at ?? now();
                if (! empty($statusData['settlement_time'])) {
                    try {
                        $paidAt = Carbon::parse($statusData['settlement_time']);
                    } catch (Throwable) {
                    }
                }

                // Late payment: stok pesanan sudah terlanjur dilepas (KEDALUWARSA / DIBATALKAN / DITOLAK).
                if (in_array($order->status, Pesanan::RELEASED, true)) {
                    $lockedPayment->status = 'TERVERIFIKASI';
                    $lockedPayment->paid_at = $paidAt;
                    $lockedPayment->diverifikasi_pada = $lockedPayment->diverifikasi_pada ?? now();
                    $lockedPayment->needs_reconciliation = true;
                    $lockedPayment->reconciliation_note = "Late payment ({$source}): transaksi Midtrans lunas setelah pesanan berstatus {$order->status} dan stok dilepas. Periksa stok sebelum memproses atau lakukan refund.";
                    $lockedPayment->catatan_verifikasi = 'Terverifikasi oleh Midtrans (' . $paymentType . ') — butuh rekonsiliasi admin.';
                    $lockedPayment->save();

                    return $lockedPayment;
                }

                $lockedPayment->status = 'TERVERIFIKASI';
                $lockedPayment->paid_at = $paidAt;
                $lockedPayment->diverifikasi_pada = $lockedPayment->diverifikasi_pada ?? now();
                $lockedPayment->needs_reconciliation = false;
                $lockedPayment->reconciliation_note = null;
                $lockedPayment->catatan_verifikasi = 'Terverifikasi otomatis via Midtrans (' . $paymentType . ').';
                $lockedPayment->save();

                if (in_array($order->status, [Pesanan::WAITING, 'MENUNGGU VERIFIKASI', 'PEMBAYARAN DITOLAK'], true)) {
                    $order->update(['status' => 'DIPROSES']);
                }

                return $lockedPayment;
            }

            // Jangan turunkan pembayaran yang sudah TERVERIFIKASI oleh pending/status lain yang datang terlambat.
            if ($lockedPayment->status === 'TERVERIFIKASI') {
                if (in_array($transactionStatus, ['refund', 'partial_refund'], true)) {
                    $lockedPayment->needs_reconciliation = true;
                    $lockedPayment->reconciliation_note = "Status Midtrans berubah menjadi {$transactionStatus}. Sinkronkan pencatatan refund pesanan.";
                }
                $lockedPayment->save();

                return $lockedPayment;
            }

            if ($transactionStatus === 'capture' && $fraudStatus === 'challenge') {
                $lockedPayment->needs_reconciliation = true;
                $lockedPayment->reconciliation_note = 'Transaksi kartu berstatus fraud challenge. Tinjau di dashboard Midtrans.';
                $lockedPayment->save();

                return $lockedPayment;
            }

            if (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
                if (! in_array($order->status, ['DIPROSES', 'SIAP DIAMBIL', 'SELESAI'], true)) {
                    PaymentReservation::releaseStock($order);
                    $order->update([
                        'status' => $transactionStatus === 'expire' ? Pesanan::EXPIRED : 'PEMBAYARAN DITOLAK',
                    ]);
                }

                $lockedPayment->status = 'DITOLAK';
                $lockedPayment->diverifikasi_pada = $lockedPayment->diverifikasi_pada ?? now();
                $lockedPayment->expired_at = $lockedPayment->expired_at ?? ($transactionStatus === 'expire' ? now() : null);
                $lockedPayment->needs_reconciliation = false;
                $lockedPayment->catatan_verifikasi = 'Pembayaran Midtrans berstatus ' . $transactionStatus . '.';
                $lockedPayment->save();

                return $lockedPayment;
            }

            $lockedPayment->save();

            return $lockedPayment;
        });
    }

    public function sanitizePayload(array $payload): array
    {
        unset(
            $payload['signature_key'],
            $payload['server_key'],
            $payload['secret_key'],
            $payload['masked_card'],
            $payload['saved_token_id']
        );

        return $payload;
    }

    private function resolveEnabledPayments(?string $preferredChannel): array
    {
        $configured = config('payment.midtrans.enabled_payments', ['qris']);

        return match ($preferredChannel) {
            'qris' => ['qris', 'other_qris'],
            'va' => ['bca_va', 'bni_va', 'bri_va', 'permata_va', 'echannel'],
            'ewallet' => ['gopay', 'shopeepay'],
            default => is_array($configured) && $configured !== [] ? $configured : ['qris'],
        };
    }
}
