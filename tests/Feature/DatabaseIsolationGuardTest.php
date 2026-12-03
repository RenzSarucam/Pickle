<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseIsolationGuardTest extends TestCase
{
    public function test_cached_configuration_is_rejected_before_any_query(): void
    {
        require_once base_path('tools/database-isolation.php');
        $path = $this->app->getCachedConfigPath();
        $this->assertFileDoesNotExist($path);
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0700, true);
        }
        file_put_contents($path, '<?php return [];');
        try {
            pickleRequireIsolatedDatabase($this->app, 'sqlite', ':memory:');
            $this->fail('Cached config accepted');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('cached configuration', $error->getMessage());
        } finally {
            unlink($path);
        }
    }

    public function test_effective_url_override_is_rejected_without_connecting_or_querying(): void
    {
        require_once base_path('tools/database-isolation.php');
        $queried = false;
        DB::listen(function () use (&$queried) {
            $queried = true;
        });
        config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => 'mysql://sentinel:unused@127.0.0.1:1/never_touch_sentinel']);
        DB::purge('sqlite');
        try {
            pickleRequireIsolatedDatabase($this->app, 'sqlite', ':memory:');
            $this->fail('Unsafe parsed URL was accepted');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('isolat', $error->getMessage());
        } finally {
            $this->assertFalse($queried);
        }
    }
}
