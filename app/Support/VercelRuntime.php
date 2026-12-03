<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class VercelRuntime
{
    public static function prepare(): void
    {
        $scratch = sys_get_temp_dir().'/pickle-geng';
        $paths = [
            'LARAVEL_STORAGE_PATH' => $scratch.'/storage',
            'VIEW_COMPILED_PATH' => $scratch.'/storage/framework/views',
            'APP_CONFIG_CACHE' => $scratch.'/cache/config.php',
            'APP_ROUTES_CACHE' => $scratch.'/cache/routes.php',
            'APP_EVENTS_CACHE' => $scratch.'/cache/events.php',
            'APP_SERVICES_CACHE' => $scratch.'/cache/services.php',
            'APP_PACKAGES_CACHE' => $scratch.'/cache/packages.php',
        ];
        foreach ($paths as $name => $value) {
            putenv($name.'='.$value);
            $_ENV[$name] = $_SERVER[$name] = $value;
        }
        foreach (['cache', 'storage/framework/views', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/app/reports', 'storage/logs'] as $directory) {
            $path = $scratch.'/'.$directory;
            if (! is_dir($path) && ! @mkdir($path, 0700, true) && ! is_dir($path)) {
                throw new \RuntimeException('Unable to prepare temporary framework storage.');
            }
        }
    }

    public static function assetResponse(string $root, string $path): ?Response
    {
        if (! str_starts_with($path, '/build/')) {
            return null;
        }
        $decoded = rawurldecode($path);
        if (str_contains($decoded, "\0")) {
            return new Response('', 404);
        }
        $build = realpath($root.'/public/build');
        $file = realpath($root.'/public'.$decoded);
        $types = ['css' => 'text/css', 'js' => 'application/javascript', 'woff' => 'font/woff', 'woff2' => 'font/woff2',
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'svg' => 'image/svg+xml', 'ico' => 'image/x-icon'];
        $extension = strtolower(pathinfo($file ?: '', PATHINFO_EXTENSION));
        if (! $build || ! $file || ! is_file($file) || ! str_starts_with($file, $build.DIRECTORY_SEPARATOR) || ! isset($types[$extension])) {
            return new Response('', 404);
        }

        return new BinaryFileResponse($file, 200, [
            'Content-Type' => $types[$extension],
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'Vercel-CDN-Cache-Control' => 'public, s-maxage=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
