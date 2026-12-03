<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class TemporaryUploadCleanup
{
    public function run(): void
    {
        $diskName = config('livewire.temporary_file_upload.disk');
        if (! $diskName || ! config('livewire.temporary_file_upload.cleanup', true)) {
            return;
        }

        Cache::lock('pickle:temporary-upload-cleanup-lock', 300)->get(function () use ($diskName) {
            if (Cache::has('pickle:temporary-upload-cleanup-completed')) {
                return;
            }

            $disk = Storage::disk($diskName);
            $cutoff = now()->subDay()->timestamp;
            // Keep the deletion boundary fixed; permanent player/branding objects are excluded.
            foreach ($disk->allFiles('livewire-tmp') as $path) {
                if (str_starts_with($path, 'livewire-tmp/') && $disk->lastModified($path) < $cutoff) {
                    $disk->delete($path);
                }
            }
            Cache::put('pickle:temporary-upload-cleanup-completed', true, now()->addDay());
        });
    }
}
