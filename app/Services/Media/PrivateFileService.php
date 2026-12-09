<?php

namespace App\Services\Media;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileService
{
    public function disk(): Filesystem
    {
        return Storage::disk((string) config('catalog-images.private_disk', 'local'));
    }

    public function tempDisk(): Filesystem
    {
        return Storage::disk('temp');
    }

    /** Simpan file privat dengan nama UUID unik tanpa mengekspos data pribadi di path. */
    public function store(UploadedFile $file, string $directory): string
    {
        $cleanDir = trim(str_replace(['..', '\\'], ['', '/'], $directory), '/');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $filename = Str::uuid() . '.' . preg_replace('/[^a-z0-9]/', '', $ext);

        $path = $this->disk()->putFileAs($cleanDir, $file, $filename);
        if (! $path) {
            throw new \RuntimeException('Gagal menyimpan file ke private storage.');
        }

        return $path;
    }

    /** Pastikan path relatif aman (tanpa traversal) dan tersedia di private disk. */
    public function exists(?string $path): bool
    {
        if (! $path || $this->hasTraversal($path)) {
            return false;
        }

        return $this->disk()->exists($path);
    }

    public function delete(?string $path): void
    {
        if (! $path || $this->hasTraversal($path)) {
            return;
        }

        $this->disk()->delete($path);
    }

    /** Stream preview atau download file privat dengan header keamanan ketat. */
    public function streamResponse(string $path, string $downloadName, bool $inline = false): StreamedResponse
    {
        abort_if($this->hasTraversal($path) || ! $this->disk()->exists($path), 404);

        $safeName = $this->sanitizeDownloadName($downloadName);
        $headers = [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($inline) {
            $headers['Content-Disposition'] = 'inline; filename="' . $safeName . '"';

            return $this->disk()->response($path, $safeName, $headers);
        }

        return $this->disk()->download($path, $safeName, $headers);
    }

    public function sanitizeDownloadName(string $name): string
    {
        $clean = preg_replace('/[^\pL\pN._-]+/u', '-', basename($name));
        $clean = trim((string) $clean, '.-');

        return $clean !== '' ? mb_substr($clean, 0, 120) : 'dokumen';
    }

    private function hasTraversal(string $path): bool
    {
        return str_contains($path, '..') || str_starts_with($path, '/') || str_starts_with($path, '\\');
    }
}
