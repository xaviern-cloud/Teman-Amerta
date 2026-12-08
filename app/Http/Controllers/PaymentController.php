<?php

namespace App\Http\Controllers;

use App\Models\BatchProduk;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\VarianProduk;
use App\Services\MidtransService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentController extends Controller
{
    /** Buat atau muat ulang token transaksi Midtrans Snap untuk pesanan menunggu pembayaran. */
    public function initiateMidtrans(Request $request, Pesanan $pesanan, MidtransService $midtrans): RedirectResponse
    {
        abort_unless((int) $pesanan->id_pengguna === (int) $request->user()->getKey(), 404);

        if ($mismatch = MidtransService::environmentMismatch()) {
            return redirect()->route('orders.mine.show', $pesanan)
                ->withErrors(['midtrans' => $mismatch]);
        }

        if (! MidtransService::isConfigured()) {
            return redirect()->route('orders.mine.show', $pesanan)
                ->withErrors(['midtrans' => 'Pembayaran Midtrans belum dikonfigurasi oleh admin.']);
        }

        $channel = $request->validate([
            'channel' => ['nullable', 'in:all,qris,va,ewallet'],
        ])['channel'] ?? 'qris';

        // Tahap 1: Validasi & siapkan pesanan di dalam lock tanpa menahan transaksi DB saat memanggil API eksternal.
        $prepared = DB::transaction(function () use ($pesanan) {
            $order = Pesanan::query()->whereKey($pesanan->id_pesanan)->lockForUpdate()->firstOrFail();

            if ($order->status === Pesanan::WAITING) {
                if (! $order->batas_pembayaran || $order->batas_pembayaran->lte(now())) {
                    throw ValidationException::withMessages(['midtrans' => 'Batas pembayaran sudah lewat. Jangan lakukan pembayaran untuk pesanan ini.']);
                }
            } elseif ($order->status === 'PEMBAYARAN DITOLAK') {
                $this->reserveAgain($order);
                $order->update([
                    'status' => Pesanan::WAITING,
                    'batas_pembayaran' => now()->addMinutes(config('payment.minutes', 30)),
                ]);
            } else {
                throw ValidationException::withMessages(['midtrans' => 'Status pesanan ini tidak menerima pembayaran baru.']);
            }

            $existing = $order->pembayaran()
                ->where('metode_pembayaran', 'midtrans')
                ->where('status', 'MENUNGGU PEMBAYARAN')
                ->whereNotNull('snap_token')
                ->latest('id_pembayaran')
                ->first();

            if ($existing) {
                return ['reused' => true, 'order' => $order, 'payment' => $existing];
            }

            return [
                'reused' => false,
                'order' => $order,
                'gateway_order_id' => $order->kode_pesanan . '-' . strtoupper(Str::random(6)),
            ];
        });

        if ($prepared['reused']) {
            return redirect()->route('orders.mine.show', $pesanan)
                ->with('success', 'Sesi pembayaran Midtrans masih aktif. Silakan lanjutkan pembayaran.');
        }

        // Tahap 2: Panggil Midtrans Snap API di luar transaksi database.
        try {
            $snap = $midtrans->createSnapTransaction($prepared['order'], $prepared['gateway_order_id'], $channel);
        } catch (Throwable $exception) {
            return redirect()->route('orders.mine.show', $pesanan)
                ->withErrors(['midtrans' => $exception->getMessage()]);
        }

        // Tahap 3: Simpan tagihan secara aman (cegah duplicate active bill bila ada request bersamaan).
        DB::transaction(function () use ($request, $prepared, $snap, $channel) {
            $order = Pesanan::query()->whereKey($prepared['order']->id_pesanan)->lockForUpdate()->firstOrFail();
            $alreadyCreated = $order->pembayaran()
                ->where('metode_pembayaran', 'midtrans')
                ->where('status', 'MENUNGGU PEMBAYARAN')
                ->whereNotNull('snap_token')
                ->exists();

            if ($alreadyCreated) {
                return;
            }

            Pembayaran::create([
                'bukti_pembayaran' => null,
                'status' => 'MENUNGGU PEMBAYARAN',
                'jenis_pembayaran' => 'LUNAS',
                'metode_pembayaran' => 'midtrans',
                'payment_method' => $channel,
                'gateway_provider' => 'midtrans',
                'gateway_order_id' => $prepared['gateway_order_id'],
                'snap_token' => $snap['token'],
                'gateway_redirect_url' => $snap['redirect_url'],
                'gateway_status' => 'pending',
                'expired_at' => $order->batas_pembayaran,
                'nominal_pembayaran' => $order->total_pembayaran,
                'id_pesanan' => $order->id_pesanan,
                'diunggah_oleh' => $request->user()->getKey(),
                'diunggah_pada' => now(),
            ]);
        });

        return redirect()->route('orders.mine.show', $pesanan)
            ->with('success', 'Sesi pembayaran Midtrans siap. Klik "Bayar Sekarang" untuk menyelesaikan pembayaran.');
    }

    /** Segarkan status pembayaran Midtrans pelanggan langsung dari GET Status API. */
    public function refreshMidtrans(Request $request, Pesanan $pesanan, MidtransService $midtrans): RedirectResponse
    {
        abort_unless((int) $pesanan->id_pengguna === (int) $request->user()->getKey(), 404);

        $payment = $pesanan->pembayaran()
            ->where('metode_pembayaran', 'midtrans')
            ->whereNotNull('gateway_order_id')
            ->latest('id_pembayaran')
            ->first();

        if (! $payment) {
            return redirect()->route('orders.mine.show', $pesanan)
                ->withErrors(['midtrans' => 'Belum ada transaksi Midtrans pada pesanan ini.']);
        }

        try {
            $statusData = $midtrans->getTransactionStatus($payment->gateway_order_id);
        } catch (Throwable $exception) {
            return redirect()->route('orders.mine.show', $pesanan)
                ->withErrors(['midtrans' => 'Gagal memeriksa status Midtrans: ' . $exception->getMessage()]);
        }

        if (! ($statusData['found'] ?? false)) {
            return redirect()->route('orders.mine.show', $pesanan)
                ->with('success', 'Sesi pembayaran masih menunggu kamu memilih metode pembayaran di jendela Midtrans.');
        }

        $updated = $midtrans->syncPaymentFromStatus($payment, $statusData, 'customer_refresh');

        return redirect()->route('orders.mine.show', $pesanan)
            ->with('success', 'Status pembayaran diperbarui: ' . $updated->status . ($updated->gateway_status ? ' (' . $updated->gateway_status . ')' : '') . '.');
    }

    /** Terima bukti pertama atau pengganti milik pemesan. */
    public function resubmit(Request $request, Pesanan $pesanan): RedirectResponse
    {
        abort_unless((int) $pesanan->id_pengguna === (int) $request->user()->getKey(), 404);
        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ], [
            'payment_proof.required' => 'File bukti pembayaran wajib dipilih.',
            'payment_proof.image' => 'Bukti pembayaran harus berupa file gambar.',
            'payment_proof.mimes' => 'Format bukti pembayaran harus JPG, PNG, atau WebP.',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        $path = $request->file('payment_proof')->store('payment-proofs', 'local');
        if (!$path) {
            throw ValidationException::withMessages(['payment_proof' => 'Bukti pembayaran gagal diunggah. Coba kembali.']);
        }

        try {
            DB::transaction(function () use ($request, $pesanan, $path) {
                $order = Pesanan::query()->whereKey($pesanan->id_pesanan)->lockForUpdate()->firstOrFail();
                if ($order->status === Pesanan::WAITING) {
                    if (!$order->batas_pembayaran || $order->batas_pembayaran->lte(now())) {
                        throw ValidationException::withMessages(['payment_proof' => 'Batas pembayaran sudah lewat. Jangan transfer untuk pesanan ini.']);
                    }
                } elseif ($order->status === 'PEMBAYARAN DITOLAK') {
                    $this->reserveAgain($order);
                } else {
                    throw ValidationException::withMessages(['payment_proof' => 'Status pesanan ini tidak menerima bukti pembayaran.']);
                }

                Pembayaran::create([
                    'bukti_pembayaran' => $path,
                    'status' => 'MENUNGGU VERIFIKASI',
                    'jenis_pembayaran' => 'LUNAS',
                    'nominal_pembayaran' => $order->total_pembayaran,
                    'id_pesanan' => $order->id_pesanan,
                    'diunggah_oleh' => $request->user()->getKey(),
                    'diunggah_pada' => now(),
                ]);
                $order->update(['status' => 'MENUNGGU VERIFIKASI']);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->route('orders.mine.show', $pesanan)
            ->with('success', 'Bukti pembayaran berhasil dikirim untuk verifikasi.');
    }

    private function reserveAgain(Pesanan $order): void
    {
        $items = $order->itemPesanan()->get();
        $quantitiesByBatchProduct = $items->groupBy('id_batch_produk')
            ->map(fn ($batchItems) => $batchItems->sum('jumlah'));

        foreach ($items as $item) {
            $batchProduct = BatchProduk::query()->whereKey($item->id_batch_produk)->lockForUpdate()->firstOrFail();
            $batchProduct->load(['batch', 'produk']);
            $today = now()->toDateString();
            if (!$batchProduct->ketersediaan || $batchProduct->batch->status !== 'ACTIVE'
                || $batchProduct->batch->tanggal_mulai->toDateString() > $today
                || $batchProduct->batch->tanggal_selesai->toDateString() < $today
                || $batchProduct->produk->status !== 'AKTIF') {
                throw ValidationException::withMessages(['payment_proof' => 'Batch produk ini sudah ditutup. Hubungi panitia untuk bantuan.']);
            }

            $reserved = $batchProduct->reservedForUpdate();
            if ($reserved + $quantitiesByBatchProduct->get($item->id_batch_produk, 0) > $batchProduct->kuota) {
                throw ValidationException::withMessages(['payment_proof' => 'Kuota produk tidak cukup untuk mengaktifkan kembali pesanan ini. Hubungi panitia.']);
            }

            if ($item->id_varian) {
                $variant = VarianProduk::query()->whereKey($item->id_varian)->lockForUpdate()->firstOrFail();
                if ($variant->ketersediaan < $item->jumlah) {
                    throw ValidationException::withMessages(['payment_proof' => 'Stok varian sudah tidak mencukupi. Hubungi panitia.']);
                }
                $variant->decrement('ketersediaan', $item->jumlah);
            } else {
                $product = Produk::query()->whereKey($batchProduct->id_produk)->lockForUpdate()->firstOrFail();
                if ($product->ketersediaan_dasar !== null && $product->ketersediaan_dasar < $item->jumlah) {
                    throw ValidationException::withMessages(['payment_proof' => 'Stok produk sudah tidak mencukupi. Hubungi panitia.']);
                }
                if ($product->ketersediaan_dasar !== null) {
                    $product->decrement('ketersediaan_dasar', $item->jumlah);
                }
            }
        }
    }
}
