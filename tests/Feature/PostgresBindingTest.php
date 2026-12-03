<?php

namespace Tests\Feature;

use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostgresBindingTest extends TestCase
{
    use RefreshDatabase;

    public function test_postgresql_boolean_bindings_round_trip_without_named_prepared_statements(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL-specific binding regression.');
        }
        $player = Player::create(['full_name' => 'Boolean regression', 'skill_rating' => 3, 'is_active' => true]);
        $this->assertTrue($player->fresh()->is_active);
        $player->update(['is_active' => false]);
        $this->assertFalse($player->fresh()->is_active);
        $this->assertSame(1, Player::where('is_active', false)->whereKey($player->id)->count());
        $this->assertSame(0, (int) DB::selectOne('SELECT count(*) AS total FROM pg_prepared_statements')->total);
    }
}
