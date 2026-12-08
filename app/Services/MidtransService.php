<?php

namespace App\Services;

use App\Models\Pesanan;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    public static function isConfigured(): bool
    {
        return filled(config('payment.midtrans.server_key'))
            && filled(config('payment.midtrans.client_key'));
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

    /** Buat transaksi Snap Midtrans dan kembalikan token beserta redirect_url. */
    public function createSnapTransaction(Pesanan $order, string $gatewayOrderId): array
    {
        $serverKey = (string) config('payment.midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('Kunci server Midtrans belum dikonfigurasi.');
        }

        $order->loadMissing('pengguna');
        $grossAmount = (int) round((float) $order->total_pembayaran);

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post(self::snapApiUrl(), [
                'transaction_details' => [
                    'order_id' => $gatewayOrderId,
                    'gross_amount' => $grossAmount,
                ],
                'customer_details' => [
                    'first_name' => $order->pengguna?->nama ?? 'Pelanggan',
                    'email' => $order->pengguna?->email ?? '',
                    'phone' => $order->pengguna?->no_hp ?? '',
                ],
                'expiry' => [
                    'duration' => max(1, (int) config('payment.minutes', 30)),
                    'unit' => 'minute',
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal membuat transaksi Midtrans: ' . ($response->json('error_messages.0') ?? $response->status()));
        }

        return [
            'token' => (string) $response->json('token'),
            'redirect_url' => (string) $response->json('redirect_url'),
        ];
    }

    /** Verifikasi signature SHA-512 notifikasi webhook dari Midtrans. */
    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('payment.midtrans.server_key');
        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, $signatureKey);
    }
}
