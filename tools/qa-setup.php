<?php
// Creates only the ignored QA SQLite database. Never loads or modifies the application's database.
$root=dirname(__DIR__);
$path=$root.'/.runtime/qa.sqlite';
if(!is_dir(dirname($path))) mkdir(dirname($path),0700,true);
if(!file_exists($path)) touch($path);
putenv('APP_ENV=local'); putenv('DB_CONNECTION=sqlite'); putenv('DB_DATABASE='.$path); putenv('SESSION_DRIVER=database');
require $root.'/vendor/autoload.php';
$app=require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\Artisan::call('migrate',['--force'=>true]);
$credentialsFile=$root.'/.runtime/browser-credentials.json';
if(!file_exists($credentialsFile)) {
    $password=bin2hex(random_bytes(18));
    App\Models\User::create(['name'=>'Demo Facilitator','email'=>'qa-admin@example.test','password'=>$password,'role'=>'admin','is_active'=>true]);
    file_put_contents($credentialsFile,json_encode(['email'=>'qa-admin@example.test','password'=>$password]));
}
(new Database\Seeders\DemoSeeder())->run();
echo "Isolated QA database and development fixtures ready. Credentials remain in ignored local runtime storage.\n";
