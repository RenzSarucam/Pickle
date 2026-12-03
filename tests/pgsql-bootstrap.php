<?php

use Illuminate\Foundation\Testing\RefreshDatabaseState;

require dirname(__DIR__).'/vendor/autoload.php';
if (getenv('DB_CONNECTION') !== 'pgsql' || getenv('DB_HOST') !== '127.0.0.1'
    || (int) getenv('DB_PORT') !== 55432
    || ! preg_match('/^pickle_[a-f0-9]{16}_test$/D', getenv('DB_DATABASE') ?: '')) {
    throw new RuntimeException('PostgreSQL tests require an explicit disposable local target.');
}
// The runner migrates a new database before tests; tests use transactions only.
RefreshDatabaseState::$migrated = true;
