<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
require_once $root.'/tools/database-isolation.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
pickleRequireIsolatedDatabase($app, 'pgsql', getenv('DB_DATABASE') ?: '', getenv('DB_HOST') ?: '', (int) getenv('DB_PORT'));
$status = Artisan::call('migrate', ['--force' => true]);
echo Artisan::output();
exit($status);
