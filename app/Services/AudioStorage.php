<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Audio lives in object storage; MySQL keeps only the path (BRD §22.5).
 * Clients get short-lived signed URLs, never a permanent link.
 */
class AudioStorage
{
    public function put(string $directory, string $bytes, string $extension): string
    {
        $path = $directory.'/'.Str::uuid().'.'.$extension;
        Storage::disk($this->disk())->put($path, $bytes);

        return $path;
    }

    public function get(string $path): string
    {
        return (string) Storage::disk($this->disk())->get($path);
    }

    public function url(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        return Storage::disk($this->disk())->temporaryUrl($path, now()->addMinutes(config('workplace.audio.url_ttl_minutes')));
    }

    private function disk(): string
    {
        return config('workplace.audio.disk');
    }
}
