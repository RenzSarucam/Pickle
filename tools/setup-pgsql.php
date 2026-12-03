<?php

use Symfony\Component\Process\Process;

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$identity = hash('sha256', strtolower(str_replace('\\', '/', $root)));
$path = $root.'/.runtime/pgsql-credentials.json';
if (! is_dir(dirname($path))) {
    mkdir(dirname($path), 0700, true);
}
if (! is_file($path)) {
    file_put_contents($path, json_encode(['host' => '127.0.0.1', 'port' => 55432, 'username' => 'pickle_test',
        'password' => bin2hex(random_bytes(24)), 'container' => 'pickle-postgres-'.substr($identity, 0, 12)], JSON_PRETTY_PRINT));
}
$c = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
if ($c['host'] !== '127.0.0.1' || (int) $c['port'] !== 55432 || $c['container'] !== 'pickle-postgres-'.substr($identity, 0, 12)) {
    throw new RuntimeException('Unexpected test container settings.');
}
file_put_contents($root.'/.runtime/pgsql-container.env', 'POSTGRES_USER='.$c['username']."\nPOSTGRES_DB=postgres\nPOSTGRES_PASSWORD=".$c['password']."\n");
$inspect = new Process(['docker', 'inspect', '--format', '{{index .Config.Labels "pickle.workspace"}}', $c['container']]);
$inspect->run();
if ($inspect->isSuccessful()) {
    if (trim($inspect->getOutput()) !== $identity) {
        throw new RuntimeException('Refusing to use another workspace container.');
    }
    $start = new Process(['docker', 'start', $c['container']]);
} else {
    $start = new Process(['docker', 'run', '--detach', '--name', $c['container'], '--label', 'pickle.workspace='.$identity,
        '--publish', '127.0.0.1:55432:5432', '--memory', '512m', '--tmpfs', '/var/lib/postgresql/data:rw,size=512m',
        '--env-file', $root.'/.runtime/pgsql-container.env', 'postgres:17-alpine', 'postgres', '-c', 'pickle.workspace='.$identity]);
}
$start->setTimeout(120);
$start->mustRun();
for ($attempt = 0; $attempt < 30; $attempt++) {
    $ready = new Process(['docker', 'exec', $c['container'], 'pg_isready', '-U', $c['username'], '-d', 'postgres']);
    $ready->run();
    if ($ready->isSuccessful()) {
        echo "Isolated PostgreSQL is ready on localhost:55432; credentials remain in ignored runtime files.\n";
        exit(0);
    }
    usleep(500000);
}
throw new RuntimeException('Local PostgreSQL did not become ready.');
