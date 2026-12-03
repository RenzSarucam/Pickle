<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_application_boots_with_separate_storage_and_display_timezones(): void
    {
        $this->get('/up')->assertOk();
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('Asia/Manila', config('pickle.display_timezone'));
    }
}
