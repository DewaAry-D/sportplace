<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class Media
{
    public static function disk(): string
    {
        return (string) config('filesystems.media_disk', 'public');
    }

    public static function privateDisk(): string
    {
        return (string) config('filesystems.private_disk', 'local');
    }

    /**
     * Alamat gambar dari path di database
     */
    public static function url(?string $path, ?string $fallback = null): ?string
    {
        if (blank($path)) {
            return $fallback;
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $path = ltrim($path, '/');

        // File statis yang memang ada di public/ (mis. images/courts/...), selain itu hasil unggahan di storage.
        if (is_file(public_path($path))) {
            return asset($path);
        }

        $disk = self::disk();
        if (config("filesystems.disks.{$disk}.driver") !== 'local') {
            return Storage::disk($disk)->url($path);
        }

        return asset('storage/' . $path);
    }
}