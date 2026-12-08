<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Kategori;
use App\Models\Produk;
use App\Services\ProductAnalytics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ProductController extends Controller
{
    public function analytics(Request $request, ProductAnalytics $analytics): View
    {
        $period = $request->validate(['periode' => ['nullable', 'in:7,30,semua']])['periode'] ?? '30';
        $since = $period === 'semua' ? null : now()->startOfDay()->subDays((int) $period - 1);

        return view('admin.produk.analytics', ['period' => $period] + $analytics->summary($since));
    }

    /** Tampilkan produk admin dengan pencarian dan filter kategori. */
    public function index(): View
    {
        $query = Produk::query()
            ->with('kategori')
            ->withCount('varian')
            ->orderByDesc('created_at')
            ->orderByDesc('id_produk');

        if ($term = trim((string) request('q'))) {
            $query->whereRaw('LOWER(nama) LIKE ?', ['%' . mb_strtolower($term) . '%']);
        }

        if ($categoryId = request('kategori')) {
            $query->where('id_kategori', $categoryId);
        }

        $produkList = $query->paginate(15)->withQueryString();
        $kategoriList = Kategori::query()->orderBy('nama')->get();

        return view('admin.produk.index', compact('produkList', 'kategoriList'));
    }

    /** Tampilkan form tambah produk. */
    public function create(): View
    {
        $kategoriList = Kategori::query()->orderBy('nama')->get();

        return view('admin.produk.create', [
            'produk' => new Produk(['status' => 'AKTIF', 'ketersediaan_dasar' => 0]),
            'kategoriList' => $kategoriList,
            'variants' => collect(),
            'formAction' => route('admin.produk.store'),
            'isEditing' => false,
        ]);
    }

    /** Simpan produk dan seluruh varian yang diisi admin secara atomik. */
    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $variants = $this->normalizeVariants($data['variants'] ?? []);
        unset($data['variants']);

        $imagePath = $request->file('gambar')?->store('produk', 'public');
        if ($request->hasFile('gambar') && !$imagePath) {
            throw ValidationException::withMessages(['gambar' => 'Gambar gagal disimpan. Coba unggah ulang.']);
        }

        $data['gambar'] = $imagePath;

        try {
            $produk = DB::transaction(function () use ($data, $variants) {
                $produk = Produk::create($data);
                $produk->varian()->createMany($variants);

                return $produk;
            });
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return redirect()->route('admin.produk.index')
            ->with('success', "Produk '{$produk->nama}' berhasil ditambahkan.");
    }

    /** Tampilkan form edit produk dan varian. */
    public function edit(Produk $produk): View
    {
        $kategoriList = Kategori::query()->orderBy('nama')->get();

        return view('admin.produk.create', [
            'produk' => $produk->load('varian'),
            'kategoriList' => $kategoriList,
            'variants' => $produk->varian,
            'formAction' => route('admin.produk.update', $produk),
            'isEditing' => true,
        ]);
    }

    /** Perbarui produk dan sinkronkan varian dengan perlindungan referensi pesanan. */
    public function update(ProductRequest $request, Produk $produk): RedirectResponse
    {
        $data = $request->validated();
        $variants = $this->normalizeVariants($data['variants'] ?? []);
        unset($data['variants']);

        $newImagePath = $request->file('gambar')?->store('produk', 'public');
        if ($request->hasFile('gambar') && !$newImagePath) {
            throw ValidationException::withMessages(['gambar' => 'Gambar gagal disimpan. Coba unggah ulang.']);
        }

        $oldImagePath = $produk->gambar;
        if ($newImagePath) {
            $data['gambar'] = $newImagePath;
        } else {
            unset($data['gambar']);
        }

        try {
            DB::transaction(function () use ($produk, $data, $variants) {
                $produk->update($data);
                $submittedIds = collect($variants)
                    ->pluck('id_varian')
                    ->filter()
                    ->values()
                    ->all();

                $removedVariants = $produk->varian()->whereNotIn('id_varian', $submittedIds)->get();
                foreach ($removedVariants as $variant) {
                    if ($variant->itemKeranjang()->exists() || $variant->itemPesanan()->exists()) {
                        throw ValidationException::withMessages([
                            'variants' => "Varian '{$variant->nama}' sudah dipakai transaksi dan tidak dapat dihapus.",
                        ]);
                    }
                    $variant->delete();
                }

                foreach ($variants as $variantData) {
                    $variantId = $variantData['id_varian'] ?? null;
                    unset($variantData['id_varian']);

                    if ($variantId) {
                        $variant = $produk->varian()->whereKey($variantId)->first();
                        if (!$variant) {
                            throw ValidationException::withMessages([
                                'variants' => 'Varian yang dikirim bukan milik produk ini.',
                            ]);
                        }

                        $variant->update($variantData);
                    } else {
                        $produk->varian()->create($variantData);
                    }
                }

            });
        } catch (Throwable $exception) {
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if ($newImagePath && $oldImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()->route('admin.produk.index')
            ->with('success', "Produk '{$produk->nama}' berhasil diperbarui.");
    }

    /** Hapus produk yang belum terhubung ke batch, template, keranjang, atau pesanan. */
    public function destroy(Produk $produk): RedirectResponse
    {
        $produk->load(['varian.itemKeranjang', 'varian.itemPesanan']);

        if ($produk->batchProduk()->exists() || $produk->templateKustom()->exists()
            || $produk->varian->contains(fn ($variant) => $variant->itemKeranjang->isNotEmpty() || $variant->itemPesanan->isNotEmpty())) {
            return back()->with('error', 'Produk tidak dapat dihapus karena sudah terhubung dengan batch, template, atau transaksi.');
        }

        $imagePath = $produk->gambar;
        DB::transaction(fn () => $produk->delete());

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return redirect()->route('admin.produk.index')
            ->with('success', "Produk '{$produk->nama}' berhasil dihapus.");
    }

    /** Hilangkan baris varian kosong dan siapkan field sesuai skema database. */
    private function normalizeVariants(array $variants): array
    {
        return collect($variants)
            ->filter(fn ($variant) => filled($variant['nama'] ?? null))
            ->map(fn ($variant) => array_filter([
                'id_varian' => $variant['id_varian'] ?? null,
                'nama' => trim($variant['nama']),
                'harga' => $variant['harga'] ?? null,
                'ketersediaan' => $variant['ketersediaan'] ?? 0,
            ], fn ($value) => $value !== null && $value !== ''))
            ->values()
            ->all();
    }
}
