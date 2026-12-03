<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\Leaderboard;
use App\Livewire\PlayerCheckIn;
use App\Models\GameMatch;
use App\Models\Player;
use App\Services\CourtAssignmentService;
use App\Services\MatchService;
use Livewire\Livewire;
use Tests\Support\DomainTestCase;

class OperationalUiTest extends DomainTestCase
{
    public function test_quick_registration_checks_player_in_directly(): void
    {
        $s = $this->sessionWithPlayers(3, 1);
        Livewire::test(PlayerCheckIn::class, ['sessionId' => $s->id])->set('quickName', 'Fresh Player')->set('quickRating', 2)->call('quickRegister')->assertHasNoErrors();
        $player = Player::where('full_name', 'Fresh Player')->firstOrFail();
        $this->assertDatabaseHas('session_players', ['player_id' => $player->id, 'session_id' => $s->id, 'status' => 'waiting']);
    }

    public function test_custom_filter_opens_with_a_valid_default_range(): void
    {
        Livewire::test(Leaderboard::class)->set('period', 'custom')->assertHasNoErrors()->assertSee('Through');
    }

    public function test_reshuffle_releases_only_unstarted_games(): void
    {
        $s = $this->sessionWithPlayers(8, 2);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $games = GameMatch::get();
        app(MatchService::class)->start($games[0]->id, $this->actor);
        Livewire::test(Dashboard::class)->call('reshuffle', $s->id)->assertHasNoErrors();
        $this->assertSame('in_progress', $games[0]->fresh()->status);
        $this->assertSame('cancelled', $games[1]->fresh()->status);
        $this->assertSame(1, GameMatch::where('status', 'assigned')->count());
    }

    public function test_confirmed_end_notifies_dialog_and_preserves_ongoing_game(): void
    {
        $session = $this->sessionWithPlayers(8, 2);
        app(CourtAssignmentService::class)->assign($session->id, $this->actor);
        $games = GameMatch::orderBy('id')->get();
        app(MatchService::class)->start($games[0]->id, $this->actor);
        Livewire::test(Dashboard::class)->call('end', $session->id)
            ->assertHasNoErrors()->assertDispatched('session-ended', sessionId: $session->id);
        $this->assertSame('closing', $session->fresh()->status);
        $this->assertSame('in_progress', $games[0]->fresh()->status);
        $this->assertSame('cancelled', $games[1]->fresh()->status);
    }
}
