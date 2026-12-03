<?php

namespace Tests\Feature;

use App\Data\StatisticsFilter;
use App\Models\GameMatch;
use App\Services\CourtAssignmentService;
use App\Services\LeaderboardService;
use App\Services\MatchService;
use App\Services\StatisticsService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\Support\DomainTestCase;

class StatisticsTest extends DomainTestCase
{
    public function test_completed_results_produce_honest_ties_and_corrections(): void
    {
        $s = $this->sessionWithPlayers(5, 1);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $g = GameMatch::first();
        app(MatchService::class)->start($g->id, $this->actor);
        app(MatchService::class)->complete($g->id, 11, 7, $this->actor);
        $filter = StatisticsFilter::fromInput(['period' => 'all_time']);
        $rank = app(LeaderboardService::class)->rank($filter);
        $this->assertCount(4, $rank);
        $this->assertSame([1, 1, 3, 3], $rank->pluck('rank')->all());
        $this->assertSame(1, $rank[0]['wins']);
        $this->assertSame(11, $rank[0]['points_for']);
        $this->assertSame(4, $rank[0]['differential']);
        $zero = app(StatisticsService::class)->players($filter)->firstWhere('games', 0);
        $this->assertSame(0.0, $zero['win_percentage']);
        app(MatchService::class)->correct($g->id, 7, 11, 'Correct the winning team', $this->actor);
        $new = app(LeaderboardService::class)->rank($filter);
        $this->assertNotSame($rank[0]['player_id'], $new[0]['player_id']);
    }

    public function test_manila_calendar_boundaries_and_invalid_ranges(): void
    {
        $this->travelTo(Carbon::parse('2026-12-06 17:00:00', 'UTC'));
        $filter = StatisticsFilter::fromInput(['period' => 'today']);
        $this->assertSame('2026-12-06 16:00:00', $filter->from->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-07 16:00:00', $filter->until->format('Y-m-d H:i:s'));
        $this->expectException(ValidationException::class);
        StatisticsFilter::fromInput(['period' => 'custom', 'from' => '2026-12-08', 'to' => '2026-12-01']);
    }
}
