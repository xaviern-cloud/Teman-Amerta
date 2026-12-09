<?php

$cloudUrl = env('CLOUDINARY_URL');
if (! $cloudUrl && env('CLOUDINARY_CLOUD_NAME') && env('CLOUDINARY_API_KEY') && env('CLOUDINARY_API_SECRET')) {
    $cloudUrl = sprintf(
        'cloudinary://%s:%s@%s',
        env('CLOUDINARY_API_KEY'),
        env('CLOUDINARY_API_SECRET'),
        env('CLOUDINARY_CLOUD_NAME')
    );
}

$provider = env('PUBLIC_MEDIA_DRIVER', env('CATALOG_IMAGE_PROVIDER', 'local'));
if (env('CLOUDINARY_ENABLED') !== null && ! filter_var(env('CLOUDINARY_ENABLED'), FILTER_VALIDATE_BOOLEAN)) {
    $provider = 'local';
}

return [
    'provider' => $provider,
    'cloudinary_url' => $cloudUrl,
    'cloudinary_folder' => env('CLOUDINARY_FOLDER', 'temanamerta'),
    'private_disk' => env('PRIVATE_STORAGE_DISK', 'local'),
    'temp_retention_hours' => max(1, (int) env('TEMP_FILE_RETENTION_HOURS', 24)),
];
