<?php

namespace Tests\Unit;

use App\Data\StatisticsFilter;
use App\Models\Player;
use App\Services\LeaderboardService;
use App\Services\StatisticsService;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    public function test_unique_positions_use_points_scored_and_mark_exact_scoring_ties(): void
    {
        $inputs = [
            [9, 'Zoe Santos', 2, 4, 5, 42],
            [3, 'Ana Reyes', 2, 4, 5, 35],
            [1, 'Zed Reyes', 2, 4, 5, 35],
            [8, 'Ada Cruz', 2, 4, 4, 36],
            [6, 'Bea Lim', 2, 5, 12, 51],
            [7, 'Cam Torres', 3, 6, -10, 36],
            [99, 'Aaron Unplayed', 0, 0, 0, 0],
        ];
        $rows = collect($inputs)->map(function ($input) {
            [$id, $name, $wins, $games, $differential, $points] = $input;
            $player = new Player;
            $player->id = $id;
            $player->full_name = $name;

            return ['player_id' => $id, 'player' => $player, 'wins' => $wins, 'games' => $games, 'differential' => $differential, 'points_for' => $points];
        });
        $this->mock(StatisticsService::class, fn ($mock) => $mock->shouldReceive('players')->once()->andReturn($rows));
        $rankings = app(LeaderboardService::class)->rank(new StatisticsFilter);
        $this->assertSame([7, 9, 1, 3, 8, 6], $rankings->pluck('player_id')->all());
        $this->assertSame([1, 2, 3, 4, 5, 6], $rankings->pluck('rank')->all());
        $this->assertSame([1, 3], $rankings->where('scoring_tied', true)->pluck('player_id')->all());
    }
}
