<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Kategori;
use App\Models\ItemKeranjang;
use App\Models\Produk;
use App\Models\UlasanProduk;
use App\Models\VarianProduk;
use App\Services\ProductAnalytics;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function __construct(private ProductAnalytics $analytics) {}

    private function cards(): Builder
    {
        return Produk::query()->with(['kategori', 'varian', 'batchKatalog.batch'])
            ->withExists(['templateKustom as bisa_kustom' => fn ($query) => $query->where('status', 'AKTIF')])
            ->addSelect(['unit_terjual' => $this->analytics->sales()->whereColumn('link.id_produk', 'produk.id_produk')
                ->select([])->selectRaw('SUM(item.jumlah)')])
            ->withAvg(['ulasan as ulasan_avg' => fn ($review) => $review->published()], 'rating')
            ->withCount(['ulasan as ulasan_count' => fn ($review) => $review->published()])
            ->where('status', 'AKTIF');
    }

    /** Tampilkan beranda dengan produk nyata dari katalog. */
    public function home(): View
    {
        $featuredProducts = $this->cards()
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

        $bestSellers = $this->analytics->bestSellers()->with(['kategori', 'varian', 'batchKatalog.batch'])
            ->withExists(['templateKustom as bisa_kustom' => fn ($query) => $query->where('status', 'AKTIF')])
            ->withAvg(['ulasan as ulasan_avg' => fn ($review) => $review->published()], 'rating')
            ->withCount(['ulasan as ulasan_count' => fn ($review) => $review->published()])->get();

        $showcaseLatest = $this->cards()
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $showcaseProducts = $bestSellers
            ->concat($showcaseLatest)
            ->unique('id_produk')
            ->take(8)
            ->values();

        $verifiedReviews = UlasanProduk::query()
            ->published()
            ->with(['produk:id_produk,nama', 'pengguna:id_pengguna,nama'])
            ->orderByDesc('rating')
            ->orderByDesc('id_ulasan')
            ->limit(3)
            ->get();

        return view('home', compact(
            'featuredProducts',
            'categories',
            'batch',
            'bestSellers',
            'showcaseProducts',
            'verifiedReviews'
        ));
    }

    /** Tampilkan produk aktif dan kategori untuk katalog publik. */
    public function index(Request $request): View
    {
        $selectedCategory = $request->integer('kategori') ?: null;
        $textFilter = static fn ($key) => is_string($request->query($key))
            ? mb_substr(trim($request->query($key)), 0, 100) : '';
        $search = $textFilter('q');
        $viewMode = $request->query('tampilan');
        $viewMode = in_array($viewMode, ['grid', 'list', 'compact'], true)
            ? $viewMode : $request->session()->get('catalog.view', 'grid');
        $perPage = filter_var($request->query('jumlah'), FILTER_VALIDATE_INT);
        $perPage = in_array($perPage, [12, 24, 36, 48], true)
            ? $perPage : $request->session()->get('catalog.per_page', 12);
        $request->session()->put(['catalog.view' => $viewMode, 'catalog.per_page' => $perPage]);
        $selectedType = mb_strtolower($textFilter('jenis'));
        $choice = $textFilter('pilihan');
        $sort = mb_strtolower($textFilter('urut'));
        if (! in_array($sort, ['terlaris', 'terbaru', 'termurah', 'termahal', 'nama'], true)) {
            $sort = 'nama';
        }
        $availableOnly = $request->boolean('tersedia');

        $kategoriList = Kategori::whereHas('produk', fn ($p) => $p->where('status', 'AKTIF'))->orderBy('nama')->get();
        $selectedCategoryModel = $selectedCategory
            ? $kategoriList->firstWhere('id_kategori', $selectedCategory)
            : null;
        $isClothingCategory = $selectedCategoryModel
            && mb_strtolower(trim($selectedCategoryModel->nama)) === 'pakaian';

        $clothingTypePatterns = [
            'baju' => ['kemeja', 'kaos', 'baju', 'jaket', 'almamater', 'jilbab', 'kerudung'],
            'celana' => ['celana', 'rok', 'bawahan'],
            'sepatu' => ['sepatu', 'pantofel', 'sandal'],
        ];
        if (!$isClothingCategory || !array_key_exists($selectedType, $clothingTypePatterns)) {
            $selectedType = '';
        }

        $applyClothingType = static function ($q) use ($isClothingCategory, $selectedType, $clothingTypePatterns): void {
            if (!$isClothingCategory || $selectedType === '') {
                return;
            }
            $keywords = $clothingTypePatterns[$selectedType];
            $q->where(function ($sub) use ($keywords): void {
                foreach ($keywords as $word) {
                    $sub->orWhereRaw('lower(produk.nama) like ?', ['%' . $word . '%']);
                }
            });
        };

        $canPickVariant = $selectedCategory && (!$isClothingCategory || $selectedType !== '');
        $choices = $canPickVariant
            ? VarianProduk::query()
                ->join('produk', 'produk.id_produk', '=', 'varian_produk.id_produk')
                ->where('produk.status', 'AKTIF')
                ->where('produk.id_kategori', $selectedCategory)
                ->tap($applyClothingType)
                ->distinct()
                ->orderBy('varian_produk.nama')
                ->pluck('varian_produk.nama')
            : collect();
        if (!$canPickVariant || ($choice !== '' && !$choices->contains($choice))) {
            $choice = '';
        }

        $query = $this->cards();
        $bestSellerIds = $this->analytics->bestSellers()->pluck('produk.id_produk');
        match ($sort) {
            'terlaris' => $query->orderByRaw('unit_terjual DESC NULLS LAST'),
            'terbaru' => $query->orderByDesc('produk.created_at'),
            'termurah' => $query->orderBy('produk.harga_dasar'),
            'termahal' => $query->orderByDesc('produk.harga_dasar'),
            default => $query->orderBy('produk.nama'),
        };
        $query->orderBy('produk.id_produk');

        if ($selectedCategory) {
            $query->where('id_kategori', $selectedCategory);
        }
        $applyClothingType($query);

        if ($search !== '') {
            $literal = strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']);
            $needle = '%'.$literal.'%';
            $query->where(fn ($product) => $product
                ->whereRaw("lower(produk.nama) like ? escape '!'", [$needle])
                ->orWhereRaw("lower(produk.deskripsi) like ? escape '!'", [$needle])
                ->orWhereHas('kategori', fn ($category) => $category->whereRaw("lower(nama) like ? escape '!'", [$needle]))
                ->orWhereHas('varian', fn ($variant) => $variant->whereRaw("lower(nama) like ? escape '!'", [$needle])));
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
        $filters = array_filter([
            'kategori' => $selectedCategory,
            'jenis' => $selectedType,
            'q' => $search,
            'pilihan' => $choice,
            'urut' => $sort !== 'nama' ? $sort : null,
            'tersedia' => $availableOnly ? 1 : null,
        ], fn ($v) => $v !== null && $v !== '');
        $preferences = ['tampilan' => $viewMode, 'jumlah' => $perPage];
        $produkList = $query->paginate($perPage)->appends($filters + $preferences);

        return view('pages.catalog.index', compact(
            'produkList',
            'bestSellerIds',
            'kategoriList',
            'choices',
            'filters',
            'preferences',
            'viewMode',
            'perPage',
            'selectedCategory',
            'isClothingCategory',
            'selectedType',
            'search',
            'choice',
            'sort',
            'availableOnly'
        ));
    }

    public function photo(Produk $produk): StreamedResponse|\Illuminate\Http\RedirectResponse
    {
        abort_unless($produk->status === 'AKTIF' || auth()->user()?->isAdmin(), 404);
        if ($url = $produk->cloudImageUrl(1400)) {
            return redirect()->away($url);
        }

        $disk = Storage::disk('public');
        abort_unless($produk->gambar && $disk->exists($produk->gambar), 404);

        return $disk->response($produk->gambar);
    }

    /** Tampilkan detail produk beserta varian, stok, aktivitas, dan ulasan pembeli. */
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

        $soldCount = (int) $this->analytics->sales()->where('link.id_produk', $produk->getKey())->value('unit_terjual');
        $publicReviews = $produk->ulasan()->published();
        $distribution = (clone $publicReviews)->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')->pluck('total', 'rating');
        $ratingCount = $distribution->sum();
        $ratingAvg = $ratingCount ? round($distribution->map(fn ($count, $stars) => $stars * $count)->sum() / $ratingCount, 1) : null;
        $stars = $request->integer('bintang');
        $withPhoto = $request->boolean('dengan_foto');
        $sort = $request->query('urut_ulasan');
        $reviews = $publicReviews->with(['pengguna:id_pengguna,nama', 'itemPesanan:id_item_pesanan,nama_varian_transaksi'])
            ->when($stars >= 1 && $stars <= 5, fn ($query) => $query->where('rating', $stars))
            ->when($withPhoto, fn ($query) => $query->whereNotNull('foto'))
            ->when(in_array($sort, ['tertinggi', 'terendah'], true), fn ($query) => $query->orderBy('rating', $sort === 'tertinggi' ? 'desc' : 'asc'))
            ->latest()->orderByDesc('id_ulasan')->paginate(8, ['*'], 'halaman_ulasan')->withQueryString()->fragment('ulasan');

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

        if ($this->analytics->recordView($request, $produk)) {
            $produk->increment('views_count');
        }

        return view('pages.catalog.show', compact('produk', 'selectedVariant', 'backParams', 'cartItems', 'soldCount', 'ratingAvg', 'ratingCount', 'distribution', 'reviews', 'stars', 'withPhoto', 'sort'));
    }
}
