<?php

namespace App\Console\Commands;

use App\Models\Produk;
use App\Services\CatalogImages;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

class MigrateCatalogImages extends Command
{
    protected $signature = 'katalog:migrasi-foto {--dry-run : Periksa file tanpa unggah} {--produk= : Batasi ke satu ID produk}';

    protected $description = 'Salin foto katalog lokal ke Cloudinary dan pertahankan file aslinya';

    public function handle(CatalogImages $images): int
    {
        $dryRun = $this->option('dry-run');
        $id = $this->option('produk');

        if ($id !== null && (! ctype_digit($id) || (int) $id < 1)) {
            $this->error('ID produk harus berupa bilangan positif.');

            return self::INVALID;
        }
        if (! $dryRun && (config('catalog-images.provider') !== 'cloudinary' || blank(config('catalog-images.cloudinary_url')))) {
            $this->error('Atur CATALOG_IMAGE_PROVIDER=cloudinary dan CLOUDINARY_URL sebelum migrasi.');

            return self::FAILURE;
        }

        $disk = Storage::disk('public');
        $base = realpath($disk->path(''));
        $failed = 0;
        $skipped = 0;
        $ready = 0;
        $migrated = 0;

        $products = Produk::query()->whereNotNull('gambar')->whereNull('gambar_public_id')
            ->when($id !== null, fn ($query) => $query->whereKey((int) $id))
            ->lazyById(100, 'id_produk');

        foreach ($products as $product) {
            $file = realpath($disk->path($product->gambar));
            if (! $base || ! $file || ! is_file($file)
                || ! str_starts_with($file, rtrim($base, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
                || Validator::make(['foto' => new UploadedFile($file, basename($file), test: true)], [
                    'foto' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
                ])->fails()) {
                $skipped++;
                $this->warn("Produk #{$product->getKey()}: foto tidak ditemukan atau format/ukuran tidak didukung.");

                continue;
            }

            $ready++;
            if ($dryRun) {
                $this->line("Produk #{$product->getKey()}: foto siap disalin.");

                continue;
            }

            $media = [];
            try {
                $media = $images->uploadCloud($file);
                $saved = DB::transaction(function () use ($product, $media) {
                    $current = Produk::query()->whereKey($product->getKey())->lockForUpdate()->first();
                    if (! $current || $current->gambar_public_id || $current->gambar !== $product->gambar) {
                        return false;
                    }
                    $current->update(['gambar' => $current->gambar] + $media);

                    return true;
                });
                if ($saved) {
                    $migrated++;
                } else {
                    $images->delete($media);
                    $skipped++;
                    $this->warn("Produk #{$product->getKey()}: foto berubah ketika migrasi berlangsung.");
                }
            } catch (Throwable $exception) {
                $images->delete($media);
                $failed++;
                $this->error("Produk #{$product->getKey()}: gagal menyalin foto (".$exception::class.').');
            }
        }

        $this->info("Siap: $ready · Disalin: $migrated · Dilewati: $skipped · Gagal: $failed");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
