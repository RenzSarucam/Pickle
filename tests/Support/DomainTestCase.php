<?php

namespace Tests\Support;

use App\Models\OpenPlaySession;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\OpenPlaySessionService;
use App\Services\PlayerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class DomainTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $actor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actor = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($this->actor);
    }

    protected function sessionWithPlayers(int $count = 18, int $courts = 3): OpenPlaySession
    {
        $session = app(OpenPlaySessionService::class)->create(['name' => 'Sunday open play', 'session_date' => '2026-12-06', 'start_time' => '17:00', 'court_count' => $courts], $this->actor);
        app(OpenPlaySessionService::class)->activate($session->id, $this->actor);
        $ids = [];
        for ($i = 1; $i <= $count; $i++) {
            $ids[] = app(PlayerService::class)->create(['full_name' => "Player $i", 'skill_rating' => ($i % 5) + 1], $this->actor)->id;
        }
        app(AttendanceService::class)->checkIn($session->id, $ids, $this->actor);

        return $session->fresh();
    }
}
