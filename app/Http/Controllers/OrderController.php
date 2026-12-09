<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    /** Tampilkan form pelacakan pesanan. */
    public function index(Request $request): View
    {
        $order = null;
        $code = is_string($request->query('kode_pesanan')) ? trim($request->query('kode_pesanan')) : '';
        if ($code !== '') {
            $order = Pesanan::query()
                ->with(['pengguna', 'pembayaran' => fn ($query) => $query->orderByDesc('id_pembayaran'), 'itemPesanan'])
                ->where('kode_pesanan', strtoupper($code))
                ->first();
        }
        $savedOrders = $this->savedOrdersForUser($request);

        return view('pages.order.track', compact('order', 'savedOrders'));
    }

    /** Ambil daftar pesanan yang tersimpan pada akun pengguna saat ini. */
    private function savedOrdersForUser(Request $request)
    {
        if (!$request->user()) {
            return collect();
        }

        return Pesanan::query()
            ->where('id_pengguna', $request->user()->getKey())
            ->with(['pembayaran' => fn ($query) => $query->orderByDesc('id_pembayaran')])
            ->withCount('itemPesanan')
            ->orderByDesc('tanggal_pesanan')
            ->limit(10)
            ->get();
    }

    /** Tampilkan riwayat pesanan akun yang sedang login. */
    public function myOrders(Request $request): View
    {
        $orders = Pesanan::query()
            ->where('id_pengguna', $request->user()->getKey())
            ->with(['pembayaran' => fn ($query) => $query->orderByDesc('id_pembayaran')])
            ->withExists(['pembayaran as pembayaran_valid' => fn ($payment) => $payment->where('status', 'TERVERIFIKASI')])
            ->withCount('itemPesanan')
            ->orderByDesc('tanggal_pesanan')
            ->paginate(12);

        return view('pages.order.mine', compact('orders'));
    }

    /** Tampilkan detail pesanan hanya kepada pemiliknya. */
    public function myOrderShow(Request $request, Pesanan $pesanan): View
    {
        abort_unless((int) $pesanan->id_pengguna === (int) $request->user()->getKey(), 404);
        $pesanan->load([
            'pembayaran' => fn ($query) => $query->with('pengunggah')->orderByDesc('id_pembayaran'),
            'itemPesanan.batchProduk.batch',
            'itemPesanan.batchProduk.produk',
            'itemPesanan.nilaiKustomPesanan',
        ]);

        $userReviews = \App\Models\UlasanProduk::query()
            ->where('id_pesanan', $pesanan->id_pesanan)
            ->where('id_pengguna', $request->user()->getKey())
            ->get()
            ->filter(fn ($review) => $review->id_item_pesanan !== null)
            ->keyBy('id_item_pesanan');

        $eligible = $request->user()->isCustomer() && $pesanan->status === 'SELESAI'
            && $pesanan->status_refund === null && $pesanan->pembayaran->contains('status', 'TERVERIFIKASI');
        $serviceFeedback = $pesanan->feedbackLayanan;

        return view('pages.order.show', compact('pesanan', 'userReviews', 'eligible', 'serviceFeedback'));
    }

    /** Cari status pesanan berdasarkan kode acak yang diberikan saat checkout. */
    public function track(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'kode_pesanan' => ['required', 'string', 'max:50'],
        ]);

        $order = Pesanan::query()
            ->with(['pengguna', 'pembayaran' => fn ($query) => $query->orderByDesc('id_pembayaran'), 'itemPesanan'])
            ->where('kode_pesanan', strtoupper(trim($data['kode_pesanan'])))
            ->first();

        if (!$order) {
            return back()->withErrors(['kode_pesanan' => 'Kode pesanan tidak ditemukan. Periksa kembali kode yang dimasukkan.'])
                ->withInput();
        }

        $savedOrders = $this->savedOrdersForUser($request);

        return view('pages.order.track', compact('order', 'savedOrders'));
    }

    /** Unduh atau pratinjau berkas personalisasi milik pemesan sendiri (IDOR-safe). */
    public function downloadCustomFile(Request $request, \App\Models\NilaiKustomPesanan $nilai, \App\Services\Media\PrivateFileService $files): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $nilai->loadMissing('itemPesanan.pesanan');
        $ownerId = $nilai->itemPesanan?->pesanan?->id_pengguna;
        abort_unless($ownerId !== null && (int) $ownerId === (int) $request->user()->getKey(), 404);
        abort_unless($nilai->referensi_berkas, 404);

        $ext = pathinfo($nilai->referensi_berkas, PATHINFO_EXTENSION) ?: 'bin';

        return $files->streamResponse(
            $nilai->referensi_berkas,
            'berkas-saya-' . $nilai->id_nilai_kustom_pesanan . '.' . $ext,
            $request->boolean('inline')
        );
    }
}
