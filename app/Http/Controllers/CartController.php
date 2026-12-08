<?php

namespace App\Http\Controllers;

use App\Services\ProductAnalytics;

use App\Models\BatchProduk;
use App\Models\ItemKeranjang;
use App\Models\Keranjang;
use App\Models\Produk;
use App\Models\TemplateKustom;
use App\Models\VarianProduk;
use App\Support\CatalogNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    /** Tampilkan keranjang milik pengguna yang sedang login. */
    public function index(Request $request): View
    {
        $cart = $this->cartFor($request)->load([
            'itemKeranjang' => fn ($query) => $query->orderBy('id_item_keranjang'),
            'itemKeranjang.batchProduk.batch',
            'itemKeranjang.batchProduk.produk',
            'itemKeranjang.varian',
            'itemKeranjang.templateKustom',
        ]);

        $subtotal = $cart->itemKeranjang->sum(fn (ItemKeranjang $item) => $this->priceFor($item) * $item->jumlah);

        return view('pages.cart.index', compact('cart', 'subtotal'));
    }

    /** Tambahkan produk, batch, varian, dan template terpilih ke keranjang. */
    public function store(Request $request, ProductAnalytics $analytics): RedirectResponse
    {
        $data = $request->validate([
            'id_batch_produk' => ['required', 'integer', 'exists:batch_produk,id_batch_produk'],
            'id_varian' => ['nullable', 'integer', 'exists:varian_produk,id_varian'],
            'id_template_kustom' => ['nullable', 'integer', 'exists:template_kustom,id_template_kustom'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $batchProduct = BatchProduk::query()
            ->with(['batch', 'produk.templateKustom'])
            ->findOrFail($data['id_batch_produk']);

        if ($batchProduct->produk->status !== 'AKTIF') {
            throw ValidationException::withMessages(['id_batch_produk' => 'Produk ini sedang tidak tersedia.']);
        }

        $activeTemplates = $batchProduct->produk->templateKustom->where('status', 'AKTIF');
        if ($activeTemplates->isNotEmpty() && empty($data['id_template_kustom'])) {
            throw ValidationException::withMessages(['id_template_kustom' => 'Pilih template data yang diperlukan untuk produk ini.']);
        }

        $template = null;
        if (!empty($data['id_template_kustom'])) {
            $template = TemplateKustom::query()
                ->whereKey($data['id_template_kustom'])
                ->where('id_produk', $batchProduct->id_produk)
                ->where('status', 'AKTIF')
                ->first();
            if (!$template) {
                throw ValidationException::withMessages(['id_template_kustom' => 'Template tidak sesuai dengan produk ini.']);
            }
        }

        $variant = null;
        if (!empty($data['id_varian'])) {
            $variant = VarianProduk::query()
                ->whereKey($data['id_varian'])
                ->where('id_produk', $batchProduct->id_produk)
                ->first();
            if (!$variant) {
                throw ValidationException::withMessages(['id_varian' => 'Varian tidak sesuai dengan produk ini.']);
            }
        } elseif ($batchProduct->produk->varian()->exists()) {
            throw ValidationException::withMessages(['id_varian' => 'Pilih varian produk terlebih dahulu.']);
        }

        $cart = $this->cartFor($request);
        DB::transaction(function () use ($cart, $batchProduct, $variant, $template, $data, $request, $analytics) {
            Keranjang::whereKey($cart->getKey())->lockForUpdate()->firstOrFail();
            $this->checkQuantity($cart, $batchProduct, $variant, (int) $data['jumlah']);
            $cart->itemKeranjang()->create([
                'jumlah' => $data['jumlah'],
                'id_batch_produk' => $batchProduct->id_batch_produk,
                'id_varian' => $variant?->id_varian,
                'id_template_kustom' => $template?->id_template_kustom,
            ]);
            $analytics->recordCart($request, $batchProduct->id_produk, (int) $data['jumlah']);
        });

        $navigation = CatalogNavigation::detailParams($request);
        $catalog = $navigation['filter'] ?? [];
        if (isset($navigation['halaman'])) {
            $catalog['page'] = $navigation['halaman'];
        }
        $request->session()->put('cart.catalog', $catalog);

        return redirect()->route('cart.index')->with('success', $batchProduct->produk->nama . ' ditambahkan ke keranjang.');
    }

    /** Ubah jumlah satu baris keranjang milik pengguna. */
    public function update(Request $request, ItemKeranjang $item): RedirectResponse
    {
        $data = $request->validate(['jumlah' => ['required', 'integer', 'min:1', 'max:99']]);
        $this->ensureOwnItem($request, $item);
        DB::transaction(function () use ($item, $data) {
            $cart = $item->keranjang()->lockForUpdate()->firstOrFail();
            $this->checkQuantity($cart, $item->batchProduk, $item->varian, (int) $data['jumlah'], $item);
            $item->update(['jumlah' => $data['jumlah']]);
        });

        return redirect()->route('cart.index')->withFragment('barang-' . $item->getKey())->with('success', 'Jumlah produk diperbarui.');
    }

    /** Hapus baris keranjang milik pengguna. */
    public function destroy(Request $request, ItemKeranjang $item): RedirectResponse
    {
        $this->ensureOwnItem($request, $item);
        $item->delete();

        return redirect()->route('cart.index')->with('success', 'Produk dihapus dari keranjang.');
    }

    /** Dapatkan atau buat keranjang tunggal milik pengguna. */
    private function cartFor(Request $request): Keranjang
    {
        return Keranjang::query()->firstOrCreate(['id_pengguna' => $request->user()->getKey()]);
    }

    /** Pastikan item route model binding benar-benar milik pengguna aktif. */
    private function ensureOwnItem(Request $request, ItemKeranjang $item): void
    {
        abort_unless($item->keranjang()->where('id_pengguna', $request->user()->getKey())->exists(), 404);
    }

    private function checkQuantity(Keranjang $cart, BatchProduk $batchProduct, ?VarianProduk $variant, int $quantity, ?ItemKeranjang $current = null): void
    {
        $otherItems = $cart->itemKeranjang();
        if ($current) {
            $otherItems->where('id_item_keranjang', '!=', $current->getKey());
        }
        $inBatch = (clone $otherItems)->where('id_batch_produk', $batchProduct->getKey())->sum('jumlah');
        $this->ensureBatchAcceptsOrders($batchProduct, $quantity + $inBatch);

        $stock = $variant ? $variant->ketersediaan : $batchProduct->produk->ketersediaan_dasar;
        $inCart = $otherItems->where('id_varian', $variant?->getKey())
            ->whereHas('batchProduk', fn ($q) => $q->where('id_produk', $batchProduct->id_produk))->sum('jumlah');
        if ($stock !== null && $quantity + $inCart > $stock) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah di keranjang melebihi stok yang tersedia.']);
        }
    }

    /** Pastikan batch sedang buka dan tanggalnya masih berlaku. */
    private function ensureBatchAcceptsOrders(BatchProduk $batchProduct, int $quantity): void
    {
        $batch = $batchProduct->batch;
        $today = now()->toDateString();
        if (!$batchProduct->ketersediaan || $batch?->status !== 'ACTIVE'
            || $batch->tanggal_mulai->toDateString() > $today
            || $batch->tanggal_selesai->toDateString() < $today) {
            throw ValidationException::withMessages(['jumlah' => 'Pre-order untuk batch ini sudah tutup.']);
        }

        $ordered = $batchProduct->itemPesanan()
            ->whereDoesntHave('pesanan', fn ($query) => $query->whereIn('status', \App\Models\Pesanan::RELEASED))
            ->sum('jumlah');
        if ($batchProduct->kuota - $ordered < $quantity) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah melebihi sisa kuota pre-order.']);
        }
    }

    /** Ambil harga aktif dari varian atau harga dasar produk. */
    private function priceFor(ItemKeranjang $item): float
    {
        return (float) ($item->varian?->harga ?? $item->batchProduk?->produk?->harga_dasar ?? 0);
    }
}
