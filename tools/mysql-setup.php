<?php

$dir = dirname(__DIR__).'/.runtime';
if (file_exists($dir.'/mysql-credentials.json')) {
    echo "Existing isolated MySQL credentials retained.\n";
    exit;
}
$rootPassword = bin2hex(random_bytes(24));
$testPassword = bin2hex(random_bytes(24));
file_put_contents($dir.'/mysql-credentials.json', json_encode(['host' => '127.0.0.1', 'port' => 33076, 'database' => 'pickle_geng_test', 'username' => 'pickle_test', 'password' => $testPassword, 'root_password' => $rootPassword]));
$sql = "ALTER USER 'root'@'localhost' IDENTIFIED BY '$rootPassword';\nCREATE DATABASE IF NOT EXISTS pickle_geng_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\nCREATE USER IF NOT EXISTS 'pickle_test'@'localhost' IDENTIFIED BY '$testPassword';\nGRANT ALL PRIVILEGES ON pickle_geng_test.* TO 'pickle_test'@'localhost';\n";
file_put_contents($dir.'/mysql-init.sql', $sql);
echo "Generated ignored MySQL bootstrap credentials.\n";
