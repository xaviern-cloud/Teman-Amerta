<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Sprint2CatalogSeeder extends Seeder
{
    private const LEGACY = 'Produk dummy TemanAmerta untuk kebutuhan development.';

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Ukuran dan stok katalog demo hanya untuk lingkungan pengembangan.');
        }

        $sizes = ['S', 'M', 'L', 'XL'];
        $shoes = range(36, 44);
        $colors = ['Putih', 'Hitam'];
        $motifs = array_map(fn ($n) => "Motif $n", range(1, 6));

        // Format: nama, harga demo, deskripsi, pilihan lama, ukuran demo.
        $catalog = [
            'Pakaian' => [
                ['Kemeja Putih Cowok', 64000, 'Kemeja putih untuk rangkaian kegiatan AMERTA.', [], $sizes],
                ['Kemeja Putih Cewek', 64000, 'Kemeja putih untuk rangkaian kegiatan AMERTA.', [], $sizes],
                ['Celana Panjang Cowok', 69000, 'Celana panjang dengan pilihan warna dan ukuran.', $colors, $sizes],
                ['Rok Panjang Cewek', 69000, 'Rok panjang dengan pilihan warna dan ukuran.', $colors, $sizes],
                ['Pantofel Hitam Cowok', 65000, 'Sepasang pantofel hitam. Pilih nomor sepatu saat memesan.', [], $shoes],
                ['Pantofel Hitam Cewek', 60000, 'Sepasang pantofel hitam. Pilih nomor sepatu saat memesan.', [], $shoes],
                ['Jilbab Segi Empat', 20000, 'Jilbab segi empat dengan pilihan warna.', $colors, []],
                ['Kaos Putih Lengan Panjang', 49000, 'Kaos putih berlengan panjang. Pilih ukuran saat memesan.', [], $sizes],
                ['Celana Training Hitam', 54000, 'Celana training berwarna hitam dengan pilihan ukuran.', [], $sizes],
                ['Rok Lilit Batik', 37000, 'Rok lilit batik dengan pilihan motif dan ukuran.', $motifs, $sizes],
            ],
            'Atribut' => [
                ['Hasduk + Ring', 14000, 'Hasduk dan ring dalam satu paket.', [], []],
                ['Kaos Kaki Panjang', 14000, 'Kaos kaki panjang dengan pilihan warna.', $colors, []],
                ['Ikat Pinggang', 19000, 'Ikat pinggang untuk melengkapi pakaian kegiatan.', [], []],
            ],
            'Penugasan AMERTA' => [
                ['ID Card AMERTA', 14000, 'Kartu identitas untuk kegiatan AMERTA.', [], []],
                ['Logbook AMERTA', 17000, 'Buku untuk mencatat rangkaian kegiatan AMERTA.', [], []],
                ['Kertas Janji Mahasiswa + Lembar Panduan', 5000, 'Lembar cetak janji mahasiswa dan panduan kegiatan orientasi.', [], []],
            ],
            'Penugasan Fakultas' => [
                ['ID Card Fakultas', 16000, 'Kartu identitas untuk kegiatan fakultas.', [], []],
            ],
        ];

        DB::transaction(function () use ($catalog) {
            foreach ($catalog as $categoryName => $items) {
                $category = Kategori::firstOrCreate(['nama' => $categoryName]);
                foreach ($items as [$name, $price, $description, $options, $sizes]) {
                    $matches = $category->produk()->where('nama', $name)->orderBy('id_produk')->lockForUpdate()->get();
                    $active = $matches->where('status', 'AKTIF');
                    $product = $active->first(fn ($candidate) => $this->inUse($candidate))
                        ?? $active->first(fn ($candidate) => $candidate->deskripsi !== self::LEGACY)
                        ?? $active->first() ?? $matches->first();
                    if (!$product) {
                        $product = $category->produk()->create([
                            'nama' => $name, 'status' => 'AKTIF', 'deskripsi' => self::LEGACY,
                            'harga_dasar' => $price, 'ketersediaan_dasar' => 100,
                        ]);
                    }
                    $imagePath = 'products/' . \Illuminate\Support\Str::slug($name) . '.svg';
                    if (!$product->gambar && \Illuminate\Support\Facades\Storage::disk('public')->exists($imagePath)) {
                        $product->update(['gambar' => $imagePath]);
                    }

                    foreach ($matches as $copy) {
                        if ($copy->is($product) || $copy->status !== 'AKTIF' || $copy->deskripsi !== self::LEGACY) {
                            continue;
                        }
                        if ($copy->gambar || $this->inUse($copy) || $copy->harga_dasar != $price
                            || (int) $copy->ketersediaan_dasar !== 100
                            || $copy->varian()->pluck('nama')->diff($options)->isNotEmpty()
                            || $copy->varian()->where(fn ($q) => $q->where('ketersediaan', '!=', 100)->orWhere('harga', '!=', $price))->exists()
                            || $copy->batchProduk()->whereHas('batch', fn ($q) => $q->whereNotIn('nama', [
                                'PKKMB AMERTA 2026 - Batch Dummy', 'Batch Demo Pembelian Sprint 6',
                            ]))->exists()) {
                            $this->command?->warn("Salinan #{$copy->id_produk} dipertahankan untuk ditinjau.");
                            continue;
                        }
                        foreach ($copy->batchProduk as $link) {
                            $product->batchProduk()->firstOrCreate(['id_batch' => $link->id_batch], [
                                'kuota' => $link->kuota, 'ketersediaan' => $link->ketersediaan,
                            ]);
                        }
                        $copy->update(['status' => 'NONAKTIF']);
                    }

                    if ($product->status !== 'AKTIF' || $product->deskripsi !== self::LEGACY) {
                        continue;
                    }
                    if ($this->inUse($product)) {
                        $this->command?->warn("Varian {$name} dipertahankan karena sudah dipakai.");
                        continue;
                    }
                    $this->configureOptions($product, $options, $sizes);
                    $product->update(['deskripsi' => $description]);
                }
            }
        });
    }

    private function inUse(Produk $product): bool
    {
        return $product->templateKustom()->exists()
            || $product->batchProduk()->has('itemKeranjang')->exists()
            || $product->batchProduk()->has('itemPesanan')->exists();
    }

    private function configureOptions(Produk $product, array $options, array $sizes): void
    {
        $existing = $product->varian()->get()->keyBy('nama');
        if ($existing->keys()->diff($options)->isNotEmpty()) {
            return; // Pertahankan konfigurasi varian buatan admin.
        }
        foreach ($options ?: [null] as $option) {
            $old = $existing->get($option);
            $stock = (int) ($old?->ketersediaan ?? $product->ketersediaan_dasar);
            $price = $old?->harga ?? $product->harga_dasar;
            foreach ($sizes ?: [null] as $i => $size) {
                $name = trim(implode(' / ', array_filter([$option, $size])));
                if ($name === '') {
                    continue;
                }
                $parts = max(1, count($sizes));
                $values = [
                    'nama' => $name, 'harga' => $price,
                    'ketersediaan' => intdiv($stock, $parts) + (int) ($i < $stock % $parts),
                ];
                if ($old && $i === 0) {
                    $old->update($values);
                } else {
                    $product->varian()->create($values);
                }
            }
        }
    }
}
