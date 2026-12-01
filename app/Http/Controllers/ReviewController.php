<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\UlasanProduk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** Simpan atau perbarui feedback pembeli untuk produk pada pesanan selesai. */
    public function store(Request $request, Pesanan $pesanan): RedirectResponse
    {
        abort_unless((int) $pesanan->id_pengguna === (int) $request->user()->getKey(), 404);

        if ($pesanan->status !== 'SELESAI') {
            return redirect()->route('orders.mine.show', $pesanan)
                ->withErrors(['ulasan' => 'Feedback hanya dapat dikirim setelah pesanan selesai.']);
        }

        $data = $request->validate([
            'id_produk' => ['required', 'integer', 'exists:produk,id_produk'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Pilih rating 1 sampai 5 bintang.',
            'rating.min' => 'Rating minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
            'komentar.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        $purchasedProduct = $pesanan->itemPesanan()
            ->whereHas('batchProduk', fn ($q) => $q->where('id_produk', $data['id_produk']))
            ->exists();

        if (! $purchasedProduct) {
            abort(422, 'Produk tersebut tidak termasuk dalam pesanan ini.');
        }

        UlasanProduk::updateOrCreate(
            [
                'id_pesanan' => $pesanan->id_pesanan,
                'id_produk' => (int) $data['id_produk'],
                'id_pengguna' => $request->user()->getKey(),
            ],
            [
                'rating' => (int) $data['rating'],
                'komentar' => filled($data['komentar'] ?? null) ? trim($data['komentar']) : null,
            ]
        );

        return redirect()->route('orders.mine.show', $pesanan)
            ->with('success', 'Terima kasih! Feedback produk berhasil disimpan.');
    }
}
