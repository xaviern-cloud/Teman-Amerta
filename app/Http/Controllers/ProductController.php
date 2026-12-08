<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Kategori;
use App\Models\ItemKeranjang;
use App\Models\Produk;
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
            ->withAvg('ulasan as ulasan_avg', 'rating')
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
            ->withAvg('ulasan as ulasan_avg', 'rating')->get();

        return view('home', compact('featuredProducts', 'categories', 'batch', 'bestSellers'));
    }

    /** Tampilkan produk aktif dan kategori untuk katalog publik. */
    public function index(Request $request): View
    {
        $selectedCategory = $request->integer('kategori') ?: null;
        $textFilter = static fn ($key) => is_string($request->query($key))
            ? mb_substr(trim($request->query($key)), 0, 100) : '';
        $search = $textFilter('q');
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
        $filters = array_filter([
            'kategori' => $selectedCategory,
            'jenis' => $selectedType,
            'q' => $search,
            'pilihan' => $choice,
            'urut' => $sort !== 'nama' ? $sort : null,
            'tersedia' => $availableOnly ? 1 : null,
        ], fn ($v) => $v !== null && $v !== '');
        $produkList = $query->paginate(12)->appends($filters);

        return view('pages.catalog.index', compact(
            'produkList',
            'bestSellerIds',
            'kategoriList',
            'choices',
            'filters',
            'selectedCategory',
            'isClothingCategory',
            'selectedType',
            'search',
            'choice',
            'sort',
            'availableOnly'
        ));
    }

    public function photo(Produk $produk): StreamedResponse
    {
        abort_unless($produk->status === 'AKTIF' || auth()->user()?->isAdmin(), 404);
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
            'ulasan' => fn ($query) => $query->with('pengguna')->latest('created_at'),
        ]);

        $soldCount = (int) $this->analytics->sales()->where('link.id_produk', $produk->getKey())->value('unit_terjual');
        $ratingAvg = $produk->ulasan->isNotEmpty() ? round((float) $produk->ulasan->avg('rating'), 1) : null;
        $ratingCount = $produk->ulasan->count();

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

        return view('pages.catalog.show', compact('produk', 'selectedVariant', 'backParams', 'cartItems', 'soldCount', 'ratingAvg', 'ratingCount'));
    }
}
