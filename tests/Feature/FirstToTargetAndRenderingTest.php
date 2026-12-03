<?php

namespace Tests\Feature;

use App\Livewire\CourtCard;
use App\Livewire\SessionCreator;
use App\Models\GameMatch;
use App\Models\OpenPlaySession;
use App\Services\CourtAssignmentService;
use App\Services\MatchService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\DomainTestCase;

class FirstToTargetAndRenderingTest extends DomainTestCase
{
    public function test_new_session_can_finish_eleven_ten_and_rotate(): void
    {
        $session = $this->sessionWithPlayers(8, 1);
        $this->assertFalse($session->win_by_two);
        app(CourtAssignmentService::class)->assign($session->id, $this->actor);
        $game = GameMatch::firstOrFail();
        app(MatchService::class)->start($game->id, $this->actor);
        Livewire::test(CourtCard::class, ['courtId' => $game->court_id])
            ->call('openResult', $game->id)->set('scoreA', 11)->set('scoreB', 10)
            ->call('score')->assertHasNoErrors();
        $this->assertSame('completed', $game->fresh()->status);
        $this->assertSame(10, $game->fresh()->team_b_score);
        $this->assertSame(1, GameMatch::where('status', 'assigned')->count());
    }

    public function test_session_form_creates_first_to_target_rules(): void
    {
        Livewire::test(SessionCreator::class)->set('name', 'First to eleven')
            ->call('save')->assertHasNoErrors()->assertRedirect('/');
        $this->assertFalse(OpenPlaySession::firstOrFail()->win_by_two);
    }

    public function test_closed_court_dialogs_do_not_reload_result_or_swap_candidates(): void
    {
        $session = $this->sessionWithPlayers(8, 1);
        app(CourtAssignmentService::class)->assign($session->id, $this->actor);
        $game = GameMatch::firstOrFail();
        DB::enableQueryLog();
        DB::flushQueryLog();
        $card = Livewire::test(CourtCard::class, ['courtId' => $game->court_id]);
        $queries = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();
        $this->assertCount(1, $queries->filter(fn ($sql) => str_contains($sql, 'from "matches"')));
        $this->assertCount(0, $queries->filter(fn ($sql) => str_contains($sql, 'select "player_id" from "session_players"')));
        $card->set('showSwap', true)->assertSee('Player 8');
    }
}
