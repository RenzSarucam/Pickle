<?php

$root = dirname(__DIR__);
$c = json_decode(file_get_contents($root.'/.runtime/pgsql-credentials.json'), true, 512, JSON_THROW_ON_ERROR);
if ($c['host'] !== '127.0.0.1' || (int) $c['port'] !== 55432) {
    throw new RuntimeException('Refusing a PostgreSQL server outside the test endpoint.');
}
$pdo = new PDO('pgsql:host=127.0.0.1;port=55432;dbname=postgres;sslmode=disable;connect_timeout=5', $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if ($pdo->query("SELECT current_setting('pickle.workspace', true)")->fetchColumn() !== hash('sha256', strtolower(str_replace('\\', '/', $root)))) {
    throw new RuntimeException('Refusing a PostgreSQL server not provisioned for this workspace.');
}
$name = 'pickle_'.bin2hex(random_bytes(8)).'_test';
$pdo->exec('CREATE DATABASE "'.$name.'"');
echo $name;
