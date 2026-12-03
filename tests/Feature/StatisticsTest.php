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
    public function test_completed_results_produce_unique_ranks_and_corrections(): void
    {
        $s = $this->sessionWithPlayers(5, 1);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $g = GameMatch::first();
        app(MatchService::class)->start($g->id, $this->actor);
        app(MatchService::class)->complete($g->id, 11, 7, $this->actor);
        $filter = StatisticsFilter::fromInput(['period' => 'all_time']);
        $rank = app(LeaderboardService::class)->rank($filter);
        $this->assertCount(4, $rank);
        $this->assertSame([1, 2, 3, 4], $rank->pluck('rank')->all());
        $this->assertSame(1, $rank[0]['wins']);
        $this->assertSame(11, $rank[0]['points_for']);
        $this->assertSame(11, $rank[0]['win_points']);
        $this->assertSame(0, $rank[0]['loss_points']);
        $loser = $rank->firstWhere('wins', 0);
        $this->assertSame(0, $loser['win_points']);
        $this->assertSame(7, $loser['loss_points']);
        $this->assertSame(4, $rank[0]['differential']);
        $zero = app(StatisticsService::class)->players($filter)->firstWhere('games', 0);
        $this->assertSame(0.0, $zero['win_percentage']);
        $this->assertSame(0, $zero['win_points']);
        $this->assertSame(0, $zero['loss_points']);
        app(MatchService::class)->correct($g->id, 7, 11, 'Correct the winning team', $this->actor);
        $new = app(LeaderboardService::class)->rank($filter);
        $this->assertNotSame($rank[0]['player_id'], $new[0]['player_id']);
        $previousWinner = $new->firstWhere('player_id', $rank[0]['player_id']);
        $this->assertSame(0, $previousWinner['win_points']);
        $this->assertSame(7, $previousWinner['loss_points']);
    }

    public function test_player_points_are_split_between_wins_and_losses_in_the_selected_session(): void
    {
        $session = $this->sessionWithPlayers(5, 1);
        app(CourtAssignmentService::class)->assign($session->id, $this->actor);
        $first = GameMatch::with('participants')->firstOrFail();
        $matches = app(MatchService::class);
        $matches->start($first->id, $this->actor);
        $matches->complete($first->id, 11, 7, $this->actor);
        $second = GameMatch::with('participants')->where('status', 'assigned')->firstOrFail();
        $playerId = $first->participants->where('team', 'A')->pluck('player_id')->intersect($second->participants->pluck('player_id'))->first();
        $team = $second->participants->firstWhere('player_id', $playerId)->team;
        $matches->start($second->id, $this->actor);
        $matches->complete($second->id, $team === 'A' ? 9 : 11, $team === 'A' ? 11 : 9, $this->actor);
        $row = app(StatisticsService::class)->players(new StatisticsFilter('current_session', $session->id))->firstWhere('player_id', $playerId);
        $this->assertSame(1, $row['wins']);
        $this->assertSame(1, $row['losses']);
        $this->assertSame(11, $row['win_points']);
        $this->assertSame(9, $row['loss_points']);
        $this->assertSame(20, $row['points_for']);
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
