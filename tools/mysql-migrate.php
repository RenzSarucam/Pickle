<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
require_once $root.'/tools/database-isolation.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
pickleRequireIsolatedDatabase($app, 'mysql', getenv('DB_DATABASE') ?: '', getenv('DB_HOST') ?: '127.0.0.1', (int) (getenv('DB_PORT') ?: 33076));
Artisan::call('migrate', ['--force' => true]);
echo Artisan::output();
