<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NilaiKustomPesanan;
use App\Models\PaymentSetting;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Services\PaymentReservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentVerificationController extends Controller
{
    /** Tampilkan pembayaran yang menunggu pemeriksaan serta pengaturan tujuan pembayaran. */
    public function index(): View
    {
        $payments = Pembayaran::query()
            ->with(['pesanan.pengguna'])
            ->where('status', 'MENUNGGU VERIFIKASI')
            ->whereHas('pesanan', fn ($query) => $query->where('status', 'MENUNGGU VERIFIKASI'))
            ->orderBy('diunggah_pada')
            ->paginate(20);

        $paymentSetting = PaymentSetting::current();
        $activeDestination = PaymentReservation::destination();

        return view('admin.pembayaran.index', compact('payments', 'paymentSetting', 'activeDestination'));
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

    /** Unduh dokumen field kustom yang tersimpan secara privat. */
    public function downloadCustomFile(NilaiKustomPesanan $nilai): StreamedResponse
    {
        abort_unless($nilai->referensi_berkas && Storage::disk('local')->exists($nilai->referensi_berkas), 404);

        return Storage::disk('local')->download(
            $nilai->referensi_berkas,
            'dokumen-pesanan-'.$nilai->id_nilai_kustom_pesanan.'.'.pathinfo($nilai->referensi_berkas, PATHINFO_EXTENSION),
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
