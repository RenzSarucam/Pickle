<?php

namespace Tests\Feature;

use App\Livewire\CourtCard;
use App\Livewire\Dashboard;
use App\Livewire\PlayerManager;
use App\Models\GameMatch;
use App\Models\Player;
use App\Models\SessionPlayer;
use App\Services\AttendanceService;
use App\Services\CourtAssignmentService;
use App\Services\MatchService;
use App\Services\OpenPlaySessionService;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DomainTestCase;

class StaleActionTest extends DomainTestCase
{
    public function test_cancel_confirmation_cannot_become_abandonment_after_another_staff_starts(): void
    {
        $s = $this->sessionWithPlayers(4, 1);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $g = GameMatch::first();
        $stale = Livewire::test(CourtCard::class, ['courtId' => $g->court_id])->call('openReason', $g->id)->set('reason', 'Cancel this unstarted assignment');
        app(MatchService::class)->start($g->id, $this->actor);
        $stale->call('resolve')->assertHasErrors('match');
        $this->assertSame('in_progress', $g->fresh()->status);
    }

    public function test_stale_end_action_cannot_close_a_different_new_session(): void
    {
        $a = $this->sessionWithPlayers(4, 1);
        $stale = Livewire::test(Dashboard::class);
        app(OpenPlaySessionService::class)->close($a->id, $this->actor);
        $b = $this->sessionWithPlayers(4, 1);
        $stale->call('end', $a->id)->assertHasErrors('session');
        $this->assertSame('active', $b->fresh()->status);
    }

    public function test_stale_attendance_action_cannot_check_player_out_of_new_session(): void
    {
        $a = $this->sessionWithPlayers(1, 1);
        $p = Player::first();
        $stale = Livewire::test(PlayerManager::class);
        $service = app(OpenPlaySessionService::class);
        $service->close($a->id, $this->actor);
        $b = $service->create(['name' => 'Next session', 'session_date' => '2026-12-06', 'start_time' => '20:00'], $this->actor);
        $service->activate($b->id, $this->actor);
        app(AttendanceService::class)->checkIn($b->id, [$p->id], $this->actor);
        $stale->call('attendance', $p->id, 'out', $a->id)->assertHasErrors('session');
        $this->assertSame('waiting', SessionPlayer::where('session_id', $b->id)->where('player_id', $p->id)->first()->status);
    }

    public function test_rejected_activation_persists_expiration_of_other_current_session(): void
    {
        $a = $this->sessionWithPlayers(8, 2);
        app(CourtAssignmentService::class)->assign($a->id, $this->actor);
        $games = GameMatch::get();
        app(MatchService::class)->start($games[0]->id, $this->actor);
        $b = app(OpenPlaySessionService::class)->create(['name' => 'Next draft', 'session_date' => '2026-12-06', 'start_time' => '20:00'], $this->actor);
        $this->travel(181)->minutes();
        try {
            app(OpenPlaySessionService::class)->activate($b->id, $this->actor);
            $this->fail('Activated while ongoing game exists');
        } catch (ValidationException) {
        }
        $this->assertSame('closing', $a->fresh()->status);
        $this->assertSame('cancelled', $games[1]->fresh()->status);
        $this->assertSame('draft',$b->fresh()->status);
    }
}
