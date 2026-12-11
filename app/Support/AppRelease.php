<?php

namespace App\Support;

final class AppRelease
{
    public function __construct(private ?string $path = null) {}

    public function current(): ?string
    {
        $contents = @file_get_contents($this->path ?? public_path('build/release.json'));
        $data = is_string($contents) ? json_decode($contents, true) : null;
        $version = is_array($data) ? ($data['version'] ?? null) : null;

        return is_string($version) && preg_match('/\A[a-f0-9]{32}\z/', $version) ? $version : null;
    }
}
