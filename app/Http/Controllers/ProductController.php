<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Kategori;
use App\Models\ItemKeranjang;
use App\Models\Produk;
use App\Models\VarianProduk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    /** Tampilkan beranda dengan produk nyata dari katalog. */
    public function home(): View
    {
        $featuredProducts = Produk::query()
            ->with(['kategori', 'varian', 'batchKatalog'])
            ->where('status', 'AKTIF')
            ->orderByDesc('created_at')
            ->limit(3)
            ->get();
        $categories = Kategori::query()
            ->whereHas('produk', fn ($query) => $query->where('status', 'AKTIF'))
            ->orderBy('nama')->get();

        $catalogItems = fn ($items) => $items->untukKatalog()
            ->whereHas('produk', fn ($product) => $product->where('status', 'AKTIF'));
        $batch = Batch::whereHas('batchProduk', fn ($items) => $items->denganSisaKuota()
            ->whereHas('produk', fn ($product) => $product->where('status', 'AKTIF')))
            ->with(['batchProduk' => $catalogItems])
            ->orderBy('tanggal_selesai')->orderBy('id_batch')->first();

        return view('home', compact('featuredProducts', 'categories', 'batch'));
    }

    /** Tampilkan produk aktif dan kategori untuk katalog publik. */
    public function index(Request $request): View
    {
        $selectedCategory = $request->integer('kategori') ?: null;
        $textFilter = static fn ($key) => is_string($request->query($key))
            ? mb_substr(trim($request->query($key)), 0, 100) : '';
        $search = $textFilter('q');
        $choice = $textFilter('pilihan');
        $availableOnly = $request->boolean('tersedia');

        $query = Produk::query()
            ->with(['kategori', 'varian', 'batchKatalog'])
            ->where('status', 'AKTIF')
            ->orderBy('nama')->orderBy('id_produk');

        if ($selectedCategory) {
            $query->where('id_kategori', $selectedCategory);
        }

        if ($search !== '') {
            $literal = strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']);
            $query->whereRaw("lower(produk.nama) like ? escape '!'", ['%' . $literal . '%']);
        }
        if ($choice !== '') {
            $query->whereHas('varian', fn ($v) => $v->where('nama', $choice)
                ->when($availableOnly, fn ($v) => $v->where('ketersediaan', '>', 0)));
        } elseif ($availableOnly) {
            $query->where(fn ($stock) => $stock->whereHas('varian', fn ($v) => $v->where('ketersediaan', '>', 0))
                ->orWhere(fn ($base) => $base->doesntHave('varian')
                    ->where(fn ($q) => $q->whereNull('ketersediaan_dasar')->orWhere('ketersediaan_dasar', '>', 0))));
        }
        if ($availableOnly) {
            $query->whereHas('batchProduk', fn ($batch) => $batch->denganSisaKuota());
        }
        $filters = array_filter(['kategori' => $selectedCategory, 'q' => $search, 'pilihan' => $choice,
            'tersedia' => $availableOnly ? 1 : null], fn ($v) => $v !== null && $v !== '');
        $produkList = $query->paginate(12)->appends($filters);
        $kategoriList = Kategori::whereHas('produk', fn ($p) => $p->where('status', 'AKTIF'))->orderBy('nama')->get();
        $choices = VarianProduk::whereHas('produk', fn ($p) => $p->where('status', 'AKTIF'))
            ->distinct()->orderBy('nama')->pluck('nama');

        return view('pages.catalog.index', compact('produkList', 'kategoriList', 'choices', 'filters',
            'selectedCategory', 'search', 'choice', 'availableOnly'));
    }

    public function photo(Produk $produk): StreamedResponse
    {
        abort_unless($produk->status === 'AKTIF' || strtoupper(auth()->user()?->peran ?? '') === 'ADMIN', 404);
        $disk = Storage::disk('public');
        abort_unless($produk->gambar && $disk->exists($produk->gambar), 404);

        return $disk->response($produk->gambar);
    }

    /** Tampilkan detail produk beserta varian dan stoknya. */
    public function show(Request $request, Produk $produk): View
    {
        abort_unless($produk->status === 'AKTIF', 404);

        $produk->load([
            'kategori',
            'varian' => fn ($query) => $query->orderBy('nama'),
            'templateKustom' => fn ($query) => $query->where('status', 'AKTIF')->orderBy('id_template_kustom'),
            'templateKustom.kolomKustom' => fn ($query) => $query->orderBy('urutan_tampil'),
            'batchKatalog.batch',
        ]);

        $selectedVariant = $produk->varian->first(fn ($variant) =>
            (int) $variant->getKey() === $request->integer('varian') && $variant->ketersediaan > 0);
        $navigation = \App\Support\CatalogNavigation::detailParams($request);
        $backParams = $navigation['filter'] ?? [];
        if (isset($navigation['halaman'])) {
            $backParams['page'] = $navigation['halaman'];
        }
        $cartItems = $request->user()
            ? ItemKeranjang::whereHas('keranjang', fn ($query) => $query->where('id_pengguna', $request->user()->getKey()))
                ->whereHas('batchProduk', fn ($query) => $query->where('id_produk', $produk->getKey()))
                ->get(['id_batch_produk', 'id_varian', 'jumlah'])
            : collect();

        return view('pages.catalog.show', compact('produk', 'selectedVariant', 'backParams', 'cartItems'));
    }
}
