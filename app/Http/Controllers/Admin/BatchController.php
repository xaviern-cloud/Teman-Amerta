<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BatchRequest;
use App\Models\Batch;
use App\Models\Produk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BatchController extends Controller
{
    /** Tampilkan batch dan daftar produk yang terhubung dengan pencarian dan urutan stabil. */
    public function index(Request $request): View
    {
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $batchList = Batch::query()
            ->searchName($search)
            ->with([
                'batchProduk.produk',
                'batchProduk.itemPesanan' => fn ($items) => $items->whereHas('pesanan', fn ($orders) => $orders->whereNotIn('status', \App\Models\Pesanan::RELEASED)),
            ])
            ->withCount('batchProduk')
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id_batch')
            ->paginate(12)
            ->appends($search !== '' ? ['q' => $search] : []);

        return view('admin.batch.index', compact('batchList', 'search'));
    }

    /** Tampilkan form pembuatan batch. */
    public function create(): View
    {
        return $this->form(new Batch(['status' => 'UPCOMING']), collect(), false);
    }

    /** Simpan batch dan daftar kuota produk secara atomik. */
    public function store(BatchRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $products = $this->selectedProducts($data['products']);
        unset($data['products']);

        $batch = DB::transaction(function () use ($data, $products) {
            $batch = Batch::create($data);
            $batch->batchProduk()->createMany($products);

            return $batch;
        });

        return redirect()->route('admin.batch.index')
            ->with('success', "Batch '{$batch->nama}' berhasil dibuat.");
    }

    /** Tampilkan form edit batch. */
    public function edit(Batch $batch): View
    {
        return $this->form($batch->load('batchProduk'), $batch->batchProduk->keyBy('id_produk'), true);
    }

    /** Perbarui batch dan kuota produk dengan menjaga item yang sudah masuk transaksi. */
    public function update(BatchRequest $request, Batch $batch): RedirectResponse
    {
        $data = $request->validated();
        $products = $this->selectedProducts($data['products']);
        unset($data['products']);

        DB::transaction(function () use ($batch, $data, $products) {
            $batch->update($data);
            $newProductIds = collect($products)->pluck('id_produk')->all();

            foreach ($batch->batchProduk()->with(['itemKeranjang', 'itemPesanan'])->get() as $oldBatchProduct) {
                if (in_array((int) $oldBatchProduct->id_produk, $newProductIds, true)) {
                    continue;
                }

                if ($oldBatchProduct->itemKeranjang->isNotEmpty() || $oldBatchProduct->itemPesanan->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'products' => "Produk '{$oldBatchProduct->produk()->value('nama')}' sudah masuk keranjang atau pesanan dan tidak dapat dilepas dari batch.",
                    ]);
                }

                $oldBatchProduct->delete();
            }

            foreach ($products as $productData) {
                $batch->batchProduk()->updateOrCreate(
                    ['id_produk' => $productData['id_produk']],
                    ['kuota' => $productData['kuota'], 'ketersediaan' => $productData['ketersediaan']],
                );
            }
        });

        return redirect()->route('admin.batch.index')
            ->with('success', "Batch '{$batch->nama}' berhasil diperbarui.");
    }

    /** Hapus batch yang belum dipakai pada keranjang atau pesanan. */
    public function destroy(Batch $batch): RedirectResponse
    {
        $batch->load('batchProduk.itemKeranjang', 'batchProduk.itemPesanan');

        $isUsed = $batch->batchProduk->contains(fn ($item) => $item->itemKeranjang->isNotEmpty() || $item->itemPesanan->isNotEmpty());
        if ($isUsed) {
            return back()->with('error', 'Batch tidak dapat dihapus karena produknya sudah masuk keranjang atau pesanan.');
        }

        DB::transaction(fn () => $batch->delete());

        return redirect()->route('admin.batch.index')->with('success', 'Batch berhasil dihapus.');
    }

    /** Siapkan view form bersama untuk create/edit. */
    private function form(Batch $batch, $selectedProducts, bool $isEditing): View
    {
        $produkList = Produk::query()
            ->where('status', 'AKTIF')
            ->orderBy('nama')
            ->get();

        return view('admin.batch.create', [
            'batch' => $batch,
            'produkList' => $produkList,
            'selectedProducts' => $selectedProducts,
            'isEditing' => $isEditing,
            'formAction' => $isEditing ? route('admin.batch.update', $batch) : route('admin.batch.store'),
        ]);
    }

    /** Ubah pilihan form menjadi baris batch_produk. */
    private function selectedProducts(array $products): array
    {
        return collect($products)
            ->filter(fn ($settings) => is_array($settings) && filter_var($settings['included'] ?? false, FILTER_VALIDATE_BOOLEAN))
            ->map(fn ($settings, $productId) => [
                'id_produk' => (int) $productId,
                'kuota' => (int) $settings['kuota'],
                'ketersediaan' => filter_var($settings['ketersediaan'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ])
            ->values()
            ->all();
    }
}
