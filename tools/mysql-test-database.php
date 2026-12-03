<?php

// Each MySQL suite gets a new database; historical fixtures from prior runs are never deleted.
$root = dirname(__DIR__);
$c = json_decode(file_get_contents($root.'/.runtime/mysql-credentials.json'), true, 512, JSON_THROW_ON_ERROR);
if ($c['host'] !== '127.0.0.1' || (int) $c['port'] !== 33076) {
    throw new RuntimeException('Portable test bootstrap targets only the workspace localhost server.');
}
$pdo = new PDO('mysql:host=127.0.0.1;port=33076;charset=utf8mb4', 'root', $c['root_password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$directory = str_replace('\\', '/', $pdo->query('SELECT @@datadir')->fetchColumn());
if (! str_contains(strtolower($directory), strtolower(str_replace('\\', '/', $root).'/.runtime/mysql-data'))) {
    throw new RuntimeException('Refusing a MySQL server outside this workspace.');
}
$name = 'pickle_'.bin2hex(random_bytes(8)).'_test';
$pdo->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("GRANT ALL PRIVILEGES ON `$name`.* TO 'pickle_test'@'localhost'");
echo $name;
