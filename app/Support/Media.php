<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class Media
{
    public static function disk(): string
    {
        return config('filesystems.media_disk', 'public');
    }

    public static function url(string $path): string
    {
        $disk = Storage::disk(self::disk());

        return config('filesystems.media_signed_urls', false)
            ? $disk->temporaryUrl($path, now()->addMinutes(15))
            : $disk->url($path);
    }
}
