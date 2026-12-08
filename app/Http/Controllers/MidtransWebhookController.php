<?php

namespace App\Http\Controllers;

use App\Models\PaymentWebhookLog;
use App\Models\Pembayaran;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class MidtransWebhookController extends Controller
{
    /** Proses notifikasi callback/webhook resmi dari Midtrans secara idempoten. */
    public function handle(Request $request, MidtransService $midtrans): JsonResponse
    {
        $payload = $request->all();
        $gatewayOrderId = (string) ($payload['order_id'] ?? '');
        $transactionId = isset($payload['transaction_id']) ? (string) $payload['transaction_id'] : null;
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $currency = (string) ($payload['currency'] ?? 'IDR');
        $grossAmount = $payload['gross_amount'] ?? null;

        $signatureValid = $midtrans->verifySignature($payload);
        if (! $signatureValid) {
            $this->logWebhook($gatewayOrderId, $transactionId, $transactionStatus, $statusCode, false, 403, 'Signature tidak valid.', $midtrans->sanitizePayload($payload));

            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $payment = Pembayaran::query()->where('gateway_order_id', $gatewayOrderId)->first();
        if (! $payment) {
            $this->logWebhook($gatewayOrderId, $transactionId, $transactionStatus, $statusCode, true, 404, 'Gateway order ID tidak ditemukan.', $midtrans->sanitizePayload($payload));

            return response()->json(['message' => 'Transaksi tidak ditemukan.'], 404);
        }

        if ($currency !== '' && strtoupper($currency) !== 'IDR') {
            $this->logWebhook($gatewayOrderId, $transactionId, $transactionStatus, $statusCode, true, 422, 'Currency tidak valid.', $midtrans->sanitizePayload($payload));

            return response()->json(['message' => 'Mata uang tidak didukung.'], 422);
        }

        if ($grossAmount !== null) {
            $expectedRupiah = (int) round((float) $payment->nominal_pembayaran);
            $actualRupiah = (int) round((float) $grossAmount);
            if ($actualRupiah !== $expectedRupiah) {
                $payment->update([
                    'needs_reconciliation' => true,
                    'reconciliation_note' => "Webhook gross_amount ({$actualRupiah}) tidak sesuai tagihan ({$expectedRupiah}).",
                ]);
                $this->logWebhook($gatewayOrderId, $transactionId, $transactionStatus, $statusCode, true, 422, 'Nominal tidak sesuai.', $midtrans->sanitizePayload($payload));

                return response()->json(['message' => 'Nominal tidak sesuai.'], 422);
            }
        }

        // Verifikasi langsung ke Midtrans GET Status API sebelum memperbarui status internal.
        try {
            $verifiedStatus = $midtrans->getTransactionStatus($gatewayOrderId);
        } catch (Throwable $exception) {
            $payment->update([
                'needs_reconciliation' => true,
                'reconciliation_note' => 'Webhook diterima, tetapi verifikasi GET Status API gagal: ' . $exception->getMessage(),
            ]);
            $this->logWebhook($gatewayOrderId, $transactionId, $transactionStatus, $statusCode, true, 503, 'GET Status API gagal.', $midtrans->sanitizePayload($payload));

            return response()->json(['message' => 'Verifikasi status gateway sementara gagal.'], 503);
        }

        if (! ($verifiedStatus['found'] ?? false)) {
            $this->logWebhook($gatewayOrderId, $transactionId, $transactionStatus, $statusCode, true, 200, 'GET Status API mengembalikan 404 (sesi Snap belum aktif).', $midtrans->sanitizePayload($payload));

            return response()->json(['message' => 'OK']);
        }

        $midtrans->syncPaymentFromStatus($payment, $verifiedStatus, 'webhook');
        $this->logWebhook(
            $gatewayOrderId,
            $verifiedStatus['transaction_id'] ?? $transactionId,
            $verifiedStatus['transaction_status'] ?? $transactionStatus,
            $statusCode,
            true,
            200,
            'Terverifikasi via GET Status API.',
            $verifiedStatus['raw'] ?? $midtrans->sanitizePayload($payload)
        );

        return response()->json(['message' => 'OK']);
    }

    private function logWebhook(
        string $gatewayOrderId,
        ?string $transactionId,
        string $eventStatus,
        string $statusCode,
        bool $signatureValid,
        int $httpStatus,
        string $note,
        array $sanitizedPayload
    ): void {
        PaymentWebhookLog::create([
            'gateway_order_id' => $gatewayOrderId !== '' ? $gatewayOrderId : null,
            'gateway_transaction_id' => $transactionId,
            'event_status' => $eventStatus !== '' ? $eventStatus : null,
            'status_code' => $statusCode !== '' ? $statusCode : null,
            'signature_valid' => $signatureValid,
            'http_status' => $httpStatus,
            'note' => $note,
            'payload' => $sanitizedPayload,
            'processed_at' => now(),
            'created_at' => now(),
        ]);
    }
}
