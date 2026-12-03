<?php

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$target = $root.'/.env.vercel';
if (is_file($target)) {
    echo "Existing .env.vercel preserved.\n";
    exit(0);
}
$source = Dotenv\Dotenv::parse(file_get_contents($root.'/.env.supabase'));
if (empty($source['DB_PASSWORD']) || empty($source['APP_KEY'])) {
    throw new RuntimeException('Private Supabase password and application key are required.');
}
// Dotenv double-quoted literals need backslash, dollar, and quote escaping.
$quote = static fn (string $value): string => '"'.str_replace(['\\', '"', '$', "\r", "\n"], ['\\\\', '\\"', '\\$', '\\r', '\\n'], $value).'"';
$contents = file_get_contents($root.'/.env.vercel.example');
foreach (['DB_PASSWORD' => $source['DB_PASSWORD'], 'APP_KEY' => $source['APP_KEY'], 'SCHEDULER_SECRET' => bin2hex(random_bytes(32))] as $key => $value) {
    $contents = preg_replace_callback('/^'.preg_quote($key, '/').'=$/m', static fn () => $key.'='.$quote($value), $contents);
}
file_put_contents($target, $contents);
echo "Created ignored .env.vercel. Fill APP_URL and storage credentials privately; no secrets printed.\n";
