<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_domain_tables_and_activation_lock_exist(): void
    {
        foreach (['players', 'open_play_sessions', 'session_players', 'attendance_logs', 'courts', 'matches', 'match_players', 'player_queue', 'active_match_assignments', 'active_court_matches', 'match_result_audits', 'settings', 'user_preferences', 'session_control'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing $table");
        }
        $this->assertSame(1, DB::table('session_control')->where('id', 1)->count());
    }
}
