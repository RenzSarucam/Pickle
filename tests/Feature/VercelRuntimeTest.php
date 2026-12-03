<?php

namespace Tests\Feature;

use App\Support\VercelRuntime;
use Tests\TestCase;

class VercelRuntimeTest extends TestCase
{
    public function test_hashed_assets_are_served_with_the_correct_type_and_cache_headers(): void
    {
        $root = base_path('.runtime/asset-test-'.bin2hex(random_bytes(5)));
        mkdir($root.'/public/build/assets', 0700, true);
        file_put_contents($root.'/public/build/assets/app-check.css', 'body{color:green}');
        try {
            $response = VercelRuntime::assetResponse($root, '/build/assets/app-check.css');
            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('text/css', $response->headers->get('Content-Type'));
            $this->assertStringContainsString('immutable', $response->headers->get('Cache-Control'));
            $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        } finally {
            unlink($root.'/public/build/assets/app-check.css');
            rmdir($root.'/public/build/assets');
            rmdir($root.'/public/build');
            rmdir($root.'/public');
            rmdir($root);
        }
    }

    public function test_asset_requests_cannot_read_outside_the_public_build_directory(): void
    {
        foreach (['/build/../../composer.json', '/build/%2e%2e/%2e%2e/composer.json', '/build/missing.js', '/build/manifest.json'] as $path) {
            $this->assertSame(404, VercelRuntime::assetResponse(base_path(), $path)->getStatusCode());
        }
        $this->assertNull(VercelRuntime::assetResponse(base_path(), '/players'));
        $this->assertNull(VercelRuntime::assetResponse(base_path(), '/.env'));
    }
}
