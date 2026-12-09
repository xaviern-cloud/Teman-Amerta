<?php

namespace App\Services;

use Cloudinary\Cloudinary;
use RuntimeException;

class CloudinaryCatalogClient
{
    public function upload(string $path, string $publicId): string
    {
        $asset = $this->sdk()->uploadApi()->upload($path, [
            'resource_type' => 'image',
            'type' => 'upload',
            'public_id' => $publicId,
            'overwrite' => false,
            'transformation' => ['crop' => 'limit', 'width' => 1800, 'height' => 1800],
        ]);

        $url = $asset['secure_url'] ?? null;
        if ($asset['public_id'] !== $publicId || ! is_string($url) || ! self::isDeliveryUrl($url)) {
            throw new RuntimeException('Cloudinary returned unexpected asset metadata.');
        }

        return $url;
    }

    public function destroy(string $publicId): void
    {
        $result = $this->sdk()->uploadApi()->destroy($publicId, ['resource_type' => 'image', 'invalidate' => true]);
        if (! in_array($result['result'], ['ok', 'not found'], true)) {
            throw new RuntimeException('Cloudinary did not confirm asset deletion.');
        }
    }

    public static function isDeliveryUrl(string $url): bool
    {
        return preg_match('~\Ahttps://res\.cloudinary\.com/[\w-]+/image/upload/[^?#\s]+\z~', $url) === 1;
    }

    private function sdk(): Cloudinary
    {
        $url = config('catalog-images.cloudinary_url');
        if (! is_string($url) || ! str_starts_with($url, 'cloudinary://')) {
            throw new RuntimeException('CLOUDINARY_URL is required for the catalog image provider.');
        }

        return new Cloudinary($url);
    }
}
