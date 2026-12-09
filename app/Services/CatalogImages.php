<?php

namespace App\Services;

use App\Models\Produk;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CatalogImages
{
    public const EMPTY = ['gambar' => null, 'gambar_public_id' => null, 'gambar_secure_url' => null];

    public function __construct(private CloudinaryCatalogClient $cloudinary) {}

    public function store(UploadedFile $file): array
    {
        $provider = config('catalog-images.provider');
        if ($provider === 'cloudinary') {
            return $this->uploadCloud($file->getPathname());
        }

        if ($provider === 'local' && ($path = $file->store('produk', 'public'))) {
            return ['gambar' => $path] + self::EMPTY;
        }

        throw ValidationException::withMessages(['gambar' => 'Foto produk gagal disimpan. Periksa pengaturan penyimpanan dan coba lagi.']);
    }

    public function uploadCloud(string $path): array
    {
        $folder = trim((string) config('catalog-images.cloudinary_folder', 'temanamerta'), '/');
        $publicId = ($folder !== '' ? $folder : 'temanamerta') . '/catalog/' . Str::uuid();
        try {
            $url = $this->cloudinary->upload($path, $publicId);
        } catch (Throwable $exception) {
            $this->delete(['gambar_public_id' => $publicId]);
            Log::warning('Unggah foto katalog ke Cloudinary gagal.', ['public_id' => $publicId, 'exception_type' => $exception::class]);
            throw ValidationException::withMessages(['gambar' => 'Cloudinary gagal menyimpan foto. Periksa konfigurasi dan coba lagi.']);
        }

        return ['gambar_secure_url' => $url, 'gambar_public_id' => $publicId] + self::EMPTY;
    }

    public function delete(array $media): void
    {
        $id = $media['gambar_public_id'] ?? null;
        $path = $media['gambar'] ?? null;

        try {
            if ($id && ! Produk::where('gambar_public_id', $id)->exists()) {
                $this->cloudinary->destroy($id);
            }
            if ($path && ! Produk::where('gambar', $path)->exists() && ! Storage::disk('public')->delete($path)) {
                Log::warning('Foto katalog lokal gagal dibersihkan.', ['path' => $path]);
            }
        } catch (Throwable $exception) {
            Log::warning('Foto katalog lama gagal dibersihkan.', ['public_id' => $id, 'path' => $path, 'exception_type' => $exception::class]);
        }
    }
}
