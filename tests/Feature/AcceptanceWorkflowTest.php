<?php

namespace Tests\Feature;

use App\Data\StatisticsFilter;
use App\Models\ActiveMatchAssignment;
use App\Models\Player;
use App\Models\PlayerQueue;
use App\Services\AttendanceService;
use App\Services\CourtAssignmentService;
use App\Services\LeaderboardService;
use App\Services\MatchService;
use App\Services\SessionTimerService;
use Tests\Support\DomainTestCase;

class AcceptanceWorkflowTest extends DomainTestCase
{
    public function test_complete_eighteen_player_session_from_login_to_final_report(): void
    {
        auth()->logout();
        $this->post('/login', ['email' => $this->actor->email, 'password' => 'password'])->assertRedirect('/');
        $s = $this->sessionWithPlayers(18, 3);
        $this->assertSame(180, $s->duration_minutes);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $this->assertSame(12, ActiveMatchAssignment::count());
        $this->assertSame(6, PlayerQueue::count());
        $matches = app(MatchService::class);
        $games = $s->matches()->orderBy('court_id')->get();
        foreach ($games as $g) {
            $matches->start($g->id, $this->actor);
        }
        $matches->complete($games[0]->id, 11, 7, $this->actor);
        $this->assertSame('in_progress', $games[1]->fresh()->status);
        $rank = app(LeaderboardService::class)->rank(new StatisticsFilter('current_session', $s->id));
        $this->assertSame(2, $rank->where('wins', 1)->count());
        $this->assertSame(2, $rank->where('losses', 1)->count());
        $waiting = PlayerQueue::orderBy('joined_queue_at')->firstOrFail();
        app(AttendanceService::class)->checkOut($s->id, $waiting->player_id, $this->actor);
        $this->assertFalse(PlayerQueue::where('player_id', $waiting->player_id)->exists());
        $end = $s->scheduled_end_at->format('c');
        $this->get('/')->assertOk();
        $this->assertSame($end, $s->fresh()->scheduled_end_at->format('c'));
        $this->travel(181)->minutes();
        app(SessionTimerService::class)->reconcile($s->id);
        $this->assertSame('closing', $s->fresh()->status);
        foreach ($s->matches()->where('status', 'in_progress')->get() as $g) {
            $matches->complete($g->id, 11, 9, $this->actor);
        }
        $this->assertSame('completed', $s->fresh()->status);
        $this->assertSame(0, ActiveMatchAssignment::count());
        foreach (['/leaderboard', '/players/'.Player::first()->id, '/game-history', '/session-history/'.$s->id] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/reports/sessions/'.$s->id)->assertOk()->assertDownload('Pickle_Geng_Session_2026-12-06.xlsx');
    }
}
