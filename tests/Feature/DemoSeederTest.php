<?php

namespace Tests\Feature;

use App\Models\ActiveMatchAssignment;
use App\Models\OpenPlaySession;
use App\Models\Player;
use App\Models\PlayerQueue;
use Database\Seeders\DemoSeeder;
use Tests\Support\DomainTestCase;

class DemoSeederTest extends DomainTestCase
{
    public function test_explicit_demo_is_idempotent_and_has_requested_capacity(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->assertSame(24, Player::count());
        $s = OpenPlaySession::where('status', 'active')->firstOrFail();
        $this->assertSame(18, $s->memberships()->count());
        $this->assertSame(3, $s->courts()->count());
        $this->assertSame(12, ActiveMatchAssignment::where('session_id', $s->id)->count());
        $this->assertSame(6, PlayerQueue::where('session_id', $s->id)->count());
        $this->assertSame(180, $s->duration_minutes);
        $this->assertSame(11, $s->target_score);
    }

    public function test_demo_refuses_production_without_writing(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        try {
            app(DemoSeeder::class)->run();
            $this->fail('Seeded production');
        } catch (\RuntimeException) {
            $this->assertSame(0, Player::count());
        }
    }
}
