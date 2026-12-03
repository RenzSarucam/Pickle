<?php

function pickleEnvironment(string $name, string $value): void
{
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

function pickleRequireIsolatedDatabase($app, string $driver, string $database, ?string $host = null, ?int $port = null): void
{
    if ($driver === 'pgsql' && ($host !== '127.0.0.1' || $port !== 55432
        || ! preg_match('/^pickle_(?:geng|[a-f0-9]{16})_test$/D', $database))) {
        throw new RuntimeException('Database isolation refused: unexpected PostgreSQL test target.');
    }
    if ($app->configurationIsCached() || is_file($app->getCachedConfigPath())) {
        throw new RuntimeException('Database isolation refused: cached configuration is active.');
    }
    // Connection construction parses DB_URL but does not open PDO or run SQL.
    $connection = $app->make('db')->connection();
    if ($connection->getDriverName() !== $driver || $connection->getDatabaseName() !== $database
        || ($host !== null && $connection->getConfig('host') !== $host)
        || ($port !== null && (int) $connection->getConfig('port') !== $port)) {
        throw new RuntimeException('Database isolation refused: effective connection differs from the explicit disposable target.');
    }
    if ($driver === 'sqlite' && $database !== ':memory:' && str_replace('\\', '/', $database) !== str_replace('\\', '/', $app->basePath('.runtime/qa.sqlite'))) {
        throw new RuntimeException('Database isolation refused: unexpected SQLite target.');
    }
    if ($driver === 'mysql' && ! preg_match('/^pickle_(?:geng|[a-f0-9]{16})_test$/D', $database)) {
        throw new RuntimeException('Database isolation refused: unexpected MySQL test database.');
    }
}
