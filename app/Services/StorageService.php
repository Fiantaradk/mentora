<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class StorageService
{
    /**
     * Get a public or presigned temporary URL for any file path stored in storage.
     */
    public static function url(?string $path, int $expirationMinutes = 120): ?string
    {
        if (! $path) {
            return null;
        }

        $diskName = config('filesystems.default', 'public');
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk($diskName);

        try {
            if ($diskName === 's3' || env('FILESYSTEM_DISK') === 's3') {
                if (config('filesystems.disks.s3.url')) {
                    return $disk->url($path);
                }
                return $disk->temporaryUrl($path, now()->addMinutes($expirationMinutes));
            }
            return $disk->url($path);
        } catch (\Throwable $e) {
            return $disk->url($path);
        }
    }
}
