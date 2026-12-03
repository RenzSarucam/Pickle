<?php

namespace Tests\Feature;

use App\Models\ActiveMatchAssignment;
use App\Models\GameMatch;
use App\Models\MatchPlayer;
use App\Models\MatchResultAudit;
use App\Models\Player;
use App\Models\PlayerQueue;
use App\Models\SessionPlayer;
use App\Services\AttendanceService;
use App\Services\CourtAssignmentService;
use App\Services\MatchService;
use App\Services\OpenPlaySessionService;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DomainTestCase;

class OpenPlayWorkflowTest extends DomainTestCase
{
    public static function counts(): array
    {
        return [[18, 3, 12, 6], [20, 3, 12, 8], [16, 4, 16, 0], [3, 1, 0, 3]];
    }

    #[DataProvider('counts')]
    public function test_assignment_capacity_and_uniqueness(int $players, int $courts, int $assigned, int $waiting): void
    {
        $s = $this->sessionWithPlayers($players, $courts);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $this->assertSame($assigned, ActiveMatchAssignment::count());
        $this->assertSame($waiting, PlayerQueue::count());
        foreach (GameMatch::with('participants')->get() as $game) {
            $this->assertCount(4, $game->participants);
            $this->assertSame(4, $game->participants->pluck('player_id')->unique()->count());
            $this->assertSame(2, $game->participants->where('team', 'A')->count());
        }
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $this->assertSame($assigned, ActiveMatchAssignment::count());
    }

    public function test_completion_rotates_only_finished_court_and_prevents_duplicate_submission(): void
    {
        $s = $this->sessionWithPlayers();
        $assign = app(CourtAssignmentService::class);
        $assign->assign($s->id, $this->actor);
        $games = GameMatch::orderBy('court_id')->get();
        $service = app(MatchService::class);
        foreach ($games as $game) {
            $service->start($game->id, $this->actor);
        }
        $oldWaiting = PlayerQueue::orderBy('joined_queue_at')->orderBy('player_id')->pluck('player_id')->take(4)->sort()->values()->all();
        $service->complete($games[0]->id, 11, 7, $this->actor);
        $next = GameMatch::where('court_id', $games[0]->court_id)->where('status', 'assigned')->firstOrFail();
        $this->assertSame($oldWaiting, $next->participants->pluck('player_id')->sort()->values()->all());
        $this->assertSame('in_progress', $games[1]->fresh()->status);
        $this->assertSame('in_progress', $games[2]->fresh()->status);
        $this->assertSame(1, GameMatch::where('status', 'completed')->count());
        $this->assertSame(6, PlayerQueue::count());
        try {
            $service->complete($games[0]->id, 11, 7, $this->actor);
            $this->fail('Duplicate result accepted');
        } catch (ValidationException) {
        }
        $this->assertSame(4, GameMatch::count());
        $service->correct($games[0]->id, 7, 11, 'Entered teams in reverse', $this->actor);
        $this->assertSame(1, MatchResultAudit::count());
        $this->assertSame(4, GameMatch::count());
    }

    public function test_attendance_preserves_reentry_and_rest_history(): void
    {
        $s = $this->sessionWithPlayers(5, 1);
        $attendance = app(AttendanceService::class);
        $p = Player::first();
        try {
            $attendance->checkIn($s->id, [$p->id], $this->actor);
            $this->fail('Duplicate accepted');
        } catch (ValidationException) {
        }
        $attendance->checkOut($s->id, $p->id, $this->actor);
        $attendance->checkIn($s->id, [$p->id], $this->actor);
        $this->assertSame($p->id, PlayerQueue::orderByDesc('joined_queue_at')->first()->player_id);
        $this->assertSame(5, SessionPlayer::count());
        $this->assertSame(3, SessionPlayer::where('player_id', $p->id)->first()->logs()->count());
        $attendance->rest($s->id, $p->id, $this->actor);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $this->assertFalse(ActiveMatchAssignment::where('player_id', $p->id)->exists());
    }

    public function test_expiration_commits_when_start_is_rejected_and_ongoing_game_can_finish(): void
    {
        $s = $this->sessionWithPlayers(8, 2);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $games = GameMatch::get();
        app(MatchService::class)->start($games[0]->id, $this->actor);
        $this->travel(181)->minutes();
        try {
            app(MatchService::class)->start($games[1]->id, $this->actor);
            $this->fail('Expired start accepted');
        } catch (ValidationException) {
        }
        $this->assertSame('closing', $s->fresh()->status);
        $this->assertSame('cancelled', $games[1]->fresh()->status);
        app(MatchService::class)->complete($games[0]->id, 11, 7, $this->actor);
        $this->assertSame('completed', $s->fresh()->status);
        $this->assertSame(0, ActiveMatchAssignment::count());
    }

    public function test_only_one_active_or_closing_session_and_extension(): void
    {
        $s = $this->sessionWithPlayers(4, 1);
        $service = app(OpenPlaySessionService::class);
        $end = $s->scheduled_end_at;
        $service->extend($s->id, 15, $this->actor);
        $this->assertTrue($s->fresh()->scheduled_end_at->equalTo($end->addMinutes(15)));
        $draft = $service->create(['name' => 'Second', 'session_date' => '2026-12-06', 'start_time' => '18:00'], $this->actor);
        $this->expectException(ValidationException::class);
        $service->activate($draft->id, $this->actor);
    }

    public function test_swaps_and_assigned_checkout_preserve_other_players(): void
    {
        $s = $this->sessionWithPlayers(9, 2);
        $service = app(CourtAssignmentService::class);
        $service->assign($s->id, $this->actor);
        $parts = MatchPlayer::orderBy('id')->get();
        $waiting = PlayerQueue::first();
        $service->swap($parts[0]->id, $waiting->player_id, $this->actor);
        $this->assertTrue(PlayerQueue::where('player_id', $parts[0]->player_id)->exists());
        $this->assertTrue(ActiveMatchAssignment::where('player_id', $waiting->player_id)->exists());
        app(AttendanceService::class)->checkOut($s->id, $parts[1]->player_id, $this->actor);
        $this->assertSame('checked_out', SessionPlayer::where('player_id', $parts[1]->player_id)->first()->status);
        $this->assertSame(8, ActiveMatchAssignment::pluck('player_id')->unique()->count() + PlayerQueue::count());
    }

    public function test_playing_checkout_and_rest_take_effect_after_game(): void
    {
        $s = $this->sessionWithPlayers(4, 1);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $game = GameMatch::first();
        app(MatchService::class)->start($game->id, $this->actor);
        $ids = $game->participants->pluck('player_id');
        app(AttendanceService::class)->checkOut($s->id, $ids[0], $this->actor);
        app(AttendanceService::class)->rest($s->id, $ids[1], $this->actor);
        $this->assertSame(4, ActiveMatchAssignment::count());
        app(MatchService::class)->complete($game->id,11,9,$this->actor);
        $this->assertSame('checked_out',SessionPlayer::where('player_id',$ids[0])->first()->status);
        $this->assertSame('resting',SessionPlayer::where('player_id',$ids[1])->first()->status);
        $this->assertSame(2,PlayerQueue::count());
    }
}
