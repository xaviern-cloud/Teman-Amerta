<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NilaiKustomPesanan;
use App\Models\PaymentSetting;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\MidtransService;
use App\Services\PaymentReservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PaymentVerificationController extends Controller
{
    /** Tampilkan pembayaran yang menunggu pemeriksaan, monitoring transaksi, serta pengaturan metode. */
    public function index(Request $request): View
    {
        $payments = Pembayaran::query()
            ->with(['pesanan.pengguna'])
            ->where('status', 'MENUNGGU VERIFIKASI')
            ->whereHas('pesanan', fn ($query) => $query->where('status', 'MENUNGGU VERIFIKASI'))
            ->orderBy('diunggah_pada')
            ->paginate(20, ['*'], 'pending_page');

        $provider = (string) $request->query('provider', 'all');
        $statusFilter = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $monitoredPayments = Pembayaran::query()
            ->with(['pesanan.pengguna'])
            ->when($provider === 'manual', fn ($q) => $q->where(fn ($sub) => $sub->where('metode_pembayaran', 'manual')->orWhereNull('metode_pembayaran')))
            ->when($provider === 'midtrans', fn ($q) => $q->where('metode_pembayaran', 'midtrans'))
            ->when($statusFilter === 'pending', fn ($q) => $q->whereIn('status', ['MENUNGGU PEMBAYARAN', 'MENUNGGU VERIFIKASI']))
            ->when($statusFilter === 'verified', fn ($q) => $q->where('status', 'TERVERIFIKASI'))
            ->when($statusFilter === 'rejected', fn ($q) => $q->where('status', 'DITOLAK')->whereHas('pesanan', fn ($o) => $o->where('status', '!=', Pesanan::EXPIRED)))
            ->when($statusFilter === 'expired', fn ($q) => $q->where(fn ($sub) => $sub->where('gateway_status', 'expire')->orWhereHas('pesanan', fn ($o) => $o->where('status', Pesanan::EXPIRED))))
            ->when($statusFilter === 'refund', fn ($q) => $q->whereHas('pesanan', fn ($o) => $o->whereNotNull('status_refund')))
            ->when($statusFilter === 'reconciliation', fn ($q) => $q->where('needs_reconciliation', true))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('gateway_order_id', 'ilike', $like)
                        ->orWhere('gateway_transaction_id', 'ilike', $like)
                        ->orWhereHas('pesanan', fn ($o) => $o->where('kode_pesanan', 'ilike', $like))
                        ->orWhereHas('pesanan.pengguna', fn ($u) => $u->where('nama', 'ilike', $like)->orWhere('email', 'ilike', $like));
                });
            })
            ->orderByDesc('id_pembayaran')
            ->paginate(20, ['*'], 'monitor_page')
            ->withQueryString();

        $reconciliationCount = Pembayaran::query()->where('needs_reconciliation', true)->count();
        $paymentSetting = PaymentSetting::current();
        $activeDestination = PaymentReservation::destination();

        return view('admin.pembayaran.index', compact(
            'payments',
            'monitoredPayments',
            'reconciliationCount',
            'provider',
            'statusFilter',
            'search',
            'paymentSetting',
            'activeDestination'
        ));
    }

    /** Sinkronkan status satu transaksi Midtrans langsung dari GET Status API. */
    public function syncMidtrans(Pembayaran $pembayaran, MidtransService $midtrans): RedirectResponse
    {
        if ($pembayaran->metode_pembayaran !== 'midtrans' || ! $pembayaran->gateway_order_id) {
            return redirect()->route('admin.pembayaran.index')
                ->withErrors(['midtrans' => 'Transaksi ini bukan pembayaran Midtrans.']);
        }

        try {
            $statusData = $midtrans->getTransactionStatus($pembayaran->gateway_order_id);
        } catch (Throwable $exception) {
            return redirect()->route('admin.pembayaran.index')
                ->withErrors(['midtrans' => 'Gagal sinkronisasi ke Midtrans: ' . $exception->getMessage()]);
        }

        if (! ($statusData['found'] ?? false)) {
            $pembayaran->update(['last_synced_at' => now()]);

            return redirect()->route('admin.pembayaran.index')
                ->with('success', 'Midtrans Status API mengembalikan 404 (sesi Snap belum dipilih atau belum ada transaksi).');
        }

        $updated = $midtrans->syncPaymentFromStatus($pembayaran, $statusData, 'admin_sync');

        return redirect()->route('admin.pembayaran.index')
            ->with('success', "Status transaksi {$updated->gateway_order_id} disinkronkan: {$updated->status} ({$updated->gateway_status}).");
    }

    /** Tandai masalah rekonsiliasi telah ditangani admin setelah pemeriksaan. */
    public function resolveReconciliation(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $data = $request->validate([
            'reconciliation_note' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $pembayaran->update([
            'needs_reconciliation' => false,
            'reconciliation_note' => trim($data['reconciliation_note']) . ' (Diselesaikan oleh ' . ($request->user()?->nama ?? 'Admin') . ')',
        ]);

        return redirect()->route('admin.pembayaran.index')
            ->with('success', 'Status rekonsiliasi transaksi berhasil diperbarui.');
    }

    /** Perbarui metode dan rekening tujuan pembayaran yang tampil ke pelanggan. */
    public function updateMethod(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bank' => ['required', 'string', 'max:100'],
            'account' => ['required', 'string', 'max:100'],
            'recipient' => ['required', 'string', 'max:150'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'gateway_mode' => ['nullable', 'in:hybrid,midtrans,manual'],
        ], [
            'bank.required' => 'Nama bank atau metode pembayaran wajib diisi.',
            'account.required' => 'Nomor rekening atau tujuan pembayaran wajib diisi.',
            'recipient.required' => 'Nama penerima wajib diisi.',
        ]);

        PaymentSetting::updateOrCreate(
            ['id' => PaymentSetting::current()?->id ?? 1],
            [
                'bank' => trim($data['bank']),
                'account' => trim($data['account']),
                'recipient' => trim($data['recipient']),
                'instructions' => filled($data['instructions'] ?? null) ? trim($data['instructions']) : null,
                'gateway_mode' => $data['gateway_mode'] ?? 'hybrid',
                'updated_by' => $request->user()?->getKey(),
            ]
        );

        return redirect()->route('admin.pembayaran.index')
            ->with('success', 'Metode dan tujuan pembayaran berhasil diperbarui.');
    }

    /** Tandai pembayaran sudah sesuai dan mulai proses pemenuhan. */
    public function approve(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        abort_if($pembayaran->metode_pembayaran === 'midtrans', 422, 'Pembayaran Midtrans hanya dapat diverifikasi melalui sinkronisasi API resmi Midtrans.');
        $data = $request->validate(['catatan_verifikasi' => ['nullable', 'string', 'max:2000']]);

        DB::transaction(function () use ($pembayaran, $data) {
            $order = Pesanan::query()->whereKey($pembayaran->id_pesanan)->lockForUpdate()->firstOrFail();
            $payment = Pembayaran::query()->whereKey($pembayaran->id_pembayaran)->lockForUpdate()->firstOrFail();
            $this->assertLatestPending($payment, $order);

            $payment->update([
                'status' => 'TERVERIFIKASI',
                'diverifikasi_pada' => now(),
                'diverifikasi_oleh' => auth()->id(),   // B05: catat pemeriksa
                'catatan_verifikasi' => $data['catatan_verifikasi'] ?? null,
            ]);
            $order->update(['status' => 'DIPROSES']);
        });

        return redirect()->route('admin.pesanan.show', $pembayaran->id_pesanan)->with('success', 'Pembayaran terverifikasi. Pesanan masuk tahap diproses.');
    }

    /** Tolak bukti pembayaran dengan alasan dan lepaskan stok yang dialokasikan. */
    public function reject(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $data = $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        DB::transaction(function () use ($pembayaran, $data) {
            $order = Pesanan::query()->whereKey($pembayaran->id_pesanan)->lockForUpdate()->firstOrFail();
            $payment = Pembayaran::query()->whereKey($pembayaran->id_pembayaran)->lockForUpdate()->firstOrFail();
            $this->assertLatestPending($payment, $order);
            PaymentReservation::releaseStock($order);

            $payment->update([
                'status' => 'DITOLAK',
                'diverifikasi_pada' => now(),
                'diverifikasi_oleh' => auth()->id(),   // B05: catat pemeriksa
                'catatan_verifikasi' => $data['catatan_verifikasi'],
            ]);
            $order->update(['status' => 'PEMBAYARAN DITOLAK']);
        });

        return redirect()->route('admin.pesanan.show', $pembayaran->id_pesanan)->with('success', 'Pembayaran ditolak. Stok dan kuota sudah dilepas; pemesan dapat mengunggah bukti baru.');
    }

    /** Unduh bukti pembayaran privat setelah memeriksa record terkait. */
    public function downloadProof(Pembayaran $pembayaran): StreamedResponse
    {
        abort_unless($pembayaran->bukti_pembayaran && Storage::disk('local')->exists($pembayaran->bukti_pembayaran), 404);

        return Storage::disk('local')->download(
            $pembayaran->bukti_pembayaran,
            'bukti-'.$pembayaran->pesanan()->value('kode_pesanan').'.'.pathinfo($pembayaran->bukti_pembayaran, PATHINFO_EXTENSION),
        );
    }

    /** Unduh atau pratinjau dokumen field kustom yang tersimpan secara privat. */
    public function downloadCustomFile(Request $request, NilaiKustomPesanan $nilai, \App\Services\Media\PrivateFileService $files): StreamedResponse
    {
        abort_unless($nilai->referensi_berkas, 404);
        $ext = pathinfo($nilai->referensi_berkas, PATHINFO_EXTENSION) ?: 'bin';

        return $files->streamResponse(
            $nilai->referensi_berkas,
            'dokumen-pesanan-' . $nilai->id_nilai_kustom_pesanan . '.' . $ext,
            $request->boolean('inline')
        );
    }

    /** Pastikan transaksi masih menunggu dan pembayaran adalah unggahan terbaru. */
    private function assertLatestPending(Pembayaran $payment, Pesanan $order): void
    {
        abort_unless($payment->status === 'MENUNGGU VERIFIKASI'
            && $order->status === 'MENUNGGU VERIFIKASI'
            && (int) $order->pembayaran()->orderByDesc('id_pembayaran')->value('id_pembayaran') === (int) $payment->id_pembayaran,
            422,
            'Pembayaran ini sudah diproses atau bukan unggahan terbaru.');
    }
}
