<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Process\Process;

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
foreach (['storage/framework/views', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/logs', 'bootstrap/cache'] as $directory) {
    if (! is_dir($root.'/'.$directory)) {
        mkdir($root.'/'.$directory, 0700, true);
    }
}
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (Artisan::call('package:discover', ['--ansi' => true]) !== 0) {
    throw new RuntimeException('Package discovery failed.');
}
echo Artisan::output();
$npm = PHP_OS_FAMILY === 'Windows' ? 'npm.cmd' : 'npm';
foreach ([[$npm, 'ci', '--no-audit', '--no-fund'], [$npm, 'run', 'build']] as $command) {
    $process = new Process($command, $root);
    $process->setTimeout(600);
    $process->mustRun(static fn ($type, $output) => print $output);
}
// No schema changes, account creation, app-key generation, or seed data during a build.
