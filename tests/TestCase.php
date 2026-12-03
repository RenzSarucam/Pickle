<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = require dirname(__DIR__).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        require_once dirname(__DIR__).'/tools/database-isolation.php';
        $driver = getenv('DB_CONNECTION');
        if ($driver === 'sqlite') {
            pickleRequireIsolatedDatabase($app, 'sqlite', ':memory:');
        } elseif ($driver === 'mysql') {
            pickleRequireIsolatedDatabase($app, 'mysql', getenv('DB_DATABASE') ?: '', getenv('DB_HOST') ?: '127.0.0.1', (int) (getenv('DB_PORT') ?: 33076));
        } elseif ($driver === 'pgsql') {
            pickleRequireIsolatedDatabase($app, 'pgsql', getenv('DB_DATABASE') ?: '', getenv('DB_HOST') ?: '127.0.0.1', (int) (getenv('DB_PORT') ?: 55432));
        } else {
            throw new \RuntimeException('Database isolation refused: unsupported test driver.');
        }

        return $app;
    }
}
