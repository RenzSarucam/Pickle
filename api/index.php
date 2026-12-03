<?php

use App\Support\VercelRuntime;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));
require dirname(__DIR__).'/vendor/autoload.php';

// Present one front controller even when the PHP router reports a requested file as PHP_SELF.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __FILE__;
$request = Request::capture();
$asset = VercelRuntime::assetResponse(dirname(__DIR__), $request->getPathInfo());
if ($asset !== null) {
    $asset->prepare($request)->send();
    exit;
}

VercelRuntime::prepare();
$app = require dirname(__DIR__).'/bootstrap/app.php';
if (PHP_OS_FAMILY === 'Windows') {
    $app->addAbsoluteCachePathPrefix(substr(sys_get_temp_dir(), 0, 3));
}
$app->handleRequest($request);
