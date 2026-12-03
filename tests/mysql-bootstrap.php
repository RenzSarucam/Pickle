<?php

use Illuminate\Foundation\Testing\RefreshDatabaseState;

require dirname(__DIR__).'/vendor/autoload.php';
if (getenv('DB_CONNECTION') !== 'mysql' || ! str_ends_with(getenv('DB_DATABASE') ?: '', '_test')) {
    throw new RuntimeException('MySQL tests require an explicitly configured isolated database ending in _test.');
}
// Schema is migrated beforehand; RefreshDatabase should only open/rollback test transactions.
RefreshDatabaseState::$migrated = true;
