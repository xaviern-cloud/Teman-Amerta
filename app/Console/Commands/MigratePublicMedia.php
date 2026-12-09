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

class MigratePublicMedia extends Command
{
    protected $signature = 'media:migrate-public
        {--dry-run : Simulasikan migrasi tanpa mengunggah ke Cloudinary atau mengubah database}
        {--limit=100 : Maksimum jumlah produk yang diproses per eksekusi}
        {--produk= : Batasi migrasi ke satu ID produk}';

    protected $description = 'Migrasikan gambar katalog lokal ke Cloudinary secara bertahap dan idempoten';

    public function handle(CatalogImages $images): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = max(1, (int) $this->option('limit'));
        $id = $this->option('produk');

        if ($id !== null && (! ctype_digit((string) $id) || (int) $id < 1)) {
            $this->error('ID produk harus berupa bilangan positif.');

            return self::INVALID;
        }

        if (! $dryRun && (config('catalog-images.provider') !== 'cloudinary' || blank(config('catalog-images.cloudinary_url')))) {
            $this->error('Atur CATALOG_IMAGE_PROVIDER=cloudinary dan CLOUDINARY_URL sebelum menjalankan migrasi.');

            return self::FAILURE;
        }

        $disk = Storage::disk('public');
        $base = realpath($disk->path(''));
        $ready = 0;
        $migrated = 0;
        $skipped = 0;
        $failed = 0;

        $products = Produk::query()
            ->whereNotNull('gambar')
            ->whereNull('gambar_public_id')
            ->when($id !== null, fn ($q) => $q->whereKey((int) $id))
            ->orderBy('id_produk')
            ->limit($limit)
            ->get();

        foreach ($products as $product) {
            $file = realpath($disk->path($product->gambar));
            if (! $base || ! $file || ! is_file($file)
                || ! str_starts_with($file, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
                || Validator::make(['foto' => new UploadedFile($file, basename($file), test: true)], [
                    'foto' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
                ])->fails()) {
                $skipped++;
                $this->warn("Produk #{$product->getKey()}: file lokal hilang atau format tidak valid.");

                continue;
            }

            $ready++;
            if ($dryRun) {
                $this->line("[DRY-RUN] Produk #{$product->getKey()}: siap dimigrasikan ({$product->gambar}).");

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

                    // Pertahankan path lokal sebagai cadangan selama masa transisi.
                    $current->update(['gambar' => $current->gambar] + $media);

                    return true;
                });

                if ($saved) {
                    $migrated++;
                } else {
                    $images->delete($media);
                    $skipped++;
                }
            } catch (Throwable $exception) {
                $images->delete($media);
                $failed++;
                $this->error("Produk #{$product->getKey()}: gagal migrasi (" . $exception::class . ').');
            }
        }

        $this->info("Siap: {$ready} · Dimigrasikan: {$migrated} · Dilewati: {$skipped} · Gagal: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
