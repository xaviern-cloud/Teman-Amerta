<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\ItemKeranjang;
use App\Services\PaymentReservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebsiteSearchController extends Controller
{
    private const PAGES = [
        ['Belanja', 'Beranda', 'Halaman utama TemanAmerta.', 'home', '', 'awal toko', false],
        ['Belanja', 'Katalog Produk', 'Jelajahi perlengkapan dan atribut AMERTA.', 'pages.catalog.index', '', 'belanja barang pakaian', false],
        ['Belanja', 'Produk Terlaris', 'Temukan produk dengan penjualan selesai terbanyak.', 'home', 'best-sellers', 'populer best seller', false],
        ['Belanja', 'Keranjang', 'Tinjau barang yang kamu pilih.', 'cart.index', '', 'belanja cart', true],
        ['Transaksi', 'Checkout', 'Periksa pesanan sebelum pembayaran.', 'checkout.show', '', 'bayar pembayaran pesan', true],
        ['Transaksi', 'Riwayat Pesanan', 'Lihat status, detail pembayaran, dan ulasan dari pesananmu.', 'orders.mine', '', 'transaksi pesanan bayar pembayaran rating ulasan', true],
        ['Transaksi', 'Lacak Pesanan', 'Cari status menggunakan kode pesanan.', 'orders.track.form', '', 'tracking cek resi ambil pengambilan', false],
        ['Personalisasi', 'Pengajuan Produk Custom', 'Ajukan produk dan buka pengajuan untuk membaca balasan admin.', 'custom-requests.index', '', 'custom desain personalisasi chat percakapan', false],
        ['Bantuan', 'Pertanyaan Umum', 'Baca jawaban tentang produk, pembayaran, dan pengambilan.', 'custom-requests.index', 'faq', 'faq bantuan pertanyaan bayar pembayaran pengambilan', false],
        ['Bantuan', 'Cara Pemesanan', 'Lihat tahapan memilih produk hingga mengambil pesanan.', 'home', 'ordering-steps-title', 'cara pesan ambil pengambilan', false],
        ['Bantuan', 'Panduan Fakultas', 'Buka halaman panduan perlengkapan fakultas.', 'panduan_buku_fakultas', '', 'guidebook bantuan fakultas', false],
        ['Akun', 'Profil Saya', 'Lihat dan perbarui pengaturan akun sendiri.', 'profile.edit', '', 'profil pengaturan akun sandi', true],
        ['Akun', 'Feedback Layanan', 'Lihat riwayat feedback layanan dan balasan admin.', 'orders.feedback.index', '', 'saran kritik feedback kepuasan', true],
    ];

    public function __invoke(Request $request): JsonResponse|View
    {
        $input = $request->query('q', '');
        $query = is_string($input) ? mb_substr(trim($input), 0, 100) : '';
        $words = preg_split('/\s+/u', mb_strtolower($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $user = $request->user();
        $customer = $user?->isCustomer() === true;
        $results = [];

        foreach (self::PAGES as [$category, $title, $description, $route, $fragment, $keywords, $requiresCustomer]) {
            if (($requiresCustomer && ! $customer) || ! $this->matches($words, "$title $keywords")) {
                continue;
            }
            if ($route === 'checkout.show'
                && (! $query || ! ItemKeranjang::whereHas('keranjang', fn ($cart) => $cart->where('id_pengguna', $user->getKey()))->exists()
                    || ! PaymentReservation::destination())) {
                continue;
            }
            $results[] = compact('category', 'title', 'description') + ['url' => route($route).($fragment ? '#'.$fragment : '')];
        }

        if ($words !== []) {
            $faqs = Faq::query()->where('aktif', true);
            foreach ($words as $word) {
                $literal = '%'.strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $faqs->where(fn ($faq) => $faq->whereRaw("lower(pertanyaan) like ? escape '!'", [$literal])
                    ->orWhereRaw("lower(kategori) like ? escape '!'", [$literal]));
            }
            foreach ($faqs->orderBy('urutan')->orderBy('id_faq')->limit(5)->get(['id_faq', 'pertanyaan']) as $faq) {
                $results[] = [
                    'category' => 'FAQ', 'title' => $faq->pertanyaan,
                    'description' => 'Buka jawaban di halaman pertanyaan umum.',
                    'url' => route('custom-requests.index').'#faq-'.$faq->getKey(),
                ];
            }
        }

        if ($words === []) {
            $results = array_slice($results, 0, 7);
        }

        return $request->expectsJson()
            ? response()->json(['results' => $results])->header('Cache-Control', 'private, no-store')
            : view('pages.website-search', compact('query', 'results'));
    }

    private function matches(array $words, string $haystack): bool
    {
        $normalized = mb_strtolower($haystack);
        foreach ($words as $word) {
            if (! str_contains($normalized, $word)) {
                return false;
            }
        }

        return true;
    }
}
