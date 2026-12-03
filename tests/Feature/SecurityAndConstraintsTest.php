<?php

namespace Tests\Feature;

use App\Data\StatisticsFilter;
use App\Models\ActiveCourtMatch;
use App\Models\ActiveMatchAssignment;
use App\Models\GameMatch;
use App\Models\Player;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\CourtAssignmentService;
use App\Services\LeaderboardService;
use App\Services\MatchService;
use App\Services\PlayerService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Tests\Support\DomainTestCase;

class SecurityAndConstraintsTest extends DomainTestCase
{
    public function test_invalid_stars_and_archived_checkin_are_rejected(): void
    {
        foreach ([0, 6] as $rating) {
            try {
                app(PlayerService::class)->create(['full_name' => 'Invalid', 'skill_rating' => $rating], $this->actor);
                $this->fail('Accepted invalid star');
            } catch (ValidationException) {
            }
        }
        $s = $this->sessionWithPlayers(1, 1);
        $p = Player::first();
        app(AttendanceService::class)->checkOut($s->id, $p->id, $this->actor);
        app(PlayerService::class)->archive($p->id, $this->actor);
        $this->expectException(ValidationException::class);
        app(AttendanceService::class)->checkIn($s->id, [$p->id], $this->actor);
    }

    public function test_database_rejects_duplicate_active_player_reservation(): void
    {
        $s = $this->sessionWithPlayers(4, 1);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $r = ActiveMatchAssignment::first();
        $this->expectException(QueryException::class);
        ActiveMatchAssignment::create($r->only(['session_id', 'match_id', 'player_id']));
    }

    public function test_database_rejects_duplicate_active_court(): void
    {
        $s = $this->sessionWithPlayers(4, 1);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $r = ActiveCourtMatch::first();
        $this->expectException(QueryException::class);
        ActiveCourtMatch::create($r->only(['court_id', 'match_id']));
    }

    public function test_facilitator_cannot_edit_ratings(): void
    {
        $s = $this->sessionWithPlayers(4, 1);
        $staff = User::factory()->create(['role' => 'facilitator', 'is_active' => true]);
        $this->expectException(AuthorizationException::class);
        app(PlayerService::class)->update(Player::first()->id, ['full_name' => 'Changed', 'skill_rating' => 5], $staff);
    }

    public function test_duplicate_names_are_allowed_and_history_cannot_be_deleted(): void
    {
        $s = $this->sessionWithPlayers(4, 1);
        $p = Player::first();
        app(PlayerService::class)->create(['full_name' => $p->full_name, 'skill_rating' => 1], $this->actor);
        $this->assertSame(2, Player::where('full_name', $p->full_name)->count());
        $this->expectException(QueryException::class);
        $p->forceDelete();
    }

    public function test_abandoned_games_record_no_scores_or_competitive_results(): void
    {
        $s = $this->sessionWithPlayers(4, 1);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $g = GameMatch::first();
        app(MatchService::class)->start($g->id, $this->actor);
        app(MatchService::class)->abandon($g->id, 'Emergency withdrawal', $this->actor);
        $this->assertNull($g->fresh()->team_a_score);
        $this->assertSame('abandoned', $g->fresh()->status);
        $this->assertCount(0, app(LeaderboardService::class)->rank(new StatisticsFilter));
    }
}
