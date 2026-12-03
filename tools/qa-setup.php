<?php

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

// Creates only the ignored QA SQLite database. Never loads or modifies the application's database.
$root = dirname(__DIR__);
$path = $root.'/.runtime/qa.sqlite';
if (! is_dir(dirname($path))) {
    mkdir(dirname($path), 0700, true);
}
if (! file_exists($path)) {
    touch($path);
}
require_once $root.'/tools/database-isolation.php';
foreach (['APP_ENV' => 'local', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $path, 'SESSION_DRIVER' => 'database', 'DB_URL' => '', 'APP_CONFIG_CACHE' => '.runtime/qa-config-disabled.php'] as $key => $value) {
    pickleEnvironment($key, $value);
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
pickleRequireIsolatedDatabase($app, 'sqlite', $path);
Artisan::call('migrate', ['--force' => true]);
$credentialsFile = $root.'/.runtime/browser-credentials.json';
if (! file_exists($credentialsFile)) {
    $password = bin2hex(random_bytes(18));
    User::create(['name' => 'Demo Facilitator', 'email' => 'qa-admin@example.test', 'password' => $password, 'role' => 'admin', 'is_active' => true]);
    file_put_contents($credentialsFile, json_encode(['email' => 'qa-admin@example.test', 'password' => $password]));
}
(new DemoSeeder)->run();
echo "Isolated QA database and development fixtures ready. Credentials remain in ignored local runtime storage.\n";
