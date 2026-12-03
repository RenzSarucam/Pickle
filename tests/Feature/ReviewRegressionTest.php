<?php

namespace Tests\Feature;

use App\Data\StatisticsFilter;
use App\Livewire\GameHistory;
use App\Livewire\PlayerCheckIn;
use App\Models\ActiveMatchAssignment;
use App\Models\GameMatch;
use App\Models\MatchPlayer;
use App\Models\Player;
use App\Models\PlayerQueue;
use App\Services\CourtAssignmentService;
use App\Services\MatchService;
use App\Services\OpenPlaySessionService;
use App\Services\ReportExportService;
use App\Services\StatisticsService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\DomainTestCase;

class ReviewRegressionTest extends DomainTestCase
{
    public function test_failed_quick_checkin_does_not_leave_a_permanent_player(): void
    {
        $s = $this->sessionWithPlayers(3, 1);
        $this->travel(181)->minutes();
        Livewire::test(PlayerCheckIn::class, ['sessionId' => $s->id])->set('quickName', 'Do not duplicate me')->call('quickRegister')->assertHasErrors('session');
        $this->assertSame(3, Player::count());
        $this->assertSame('completed', $s->fresh()->status);
    }

    public function test_waiting_replacement_changes_participant_identity_and_rejects_stale_swap(): void
    {
        $s = $this->sessionWithPlayers(6, 1);
        $service = app(CourtAssignmentService::class);
        $service->assign($s->id, $this->actor);
        $part = MatchPlayer::first();
        $waiting = $s->queue()->orderBy('joined_queue_at')->get();
        $service->swap($part->id, $waiting[0]->player_id, $this->actor);
        try {
            $service->swap($part->id, $waiting[1]->player_id, $this->actor);
            $this->fail('Stale swap removed the newly assigned player');
        } catch (ValidationException|ModelNotFoundException) {
        }
        $this->assertTrue(ActiveMatchAssignment::where('player_id', $waiting[0]->player_id)->exists());
        $this->assertTrue(PlayerQueue::where('player_id', $waiting[1]->player_id)->exists());
    }

    public function test_profile_attendance_obeys_the_selected_period(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00', 'UTC'));
        $s = $this->sessionWithPlayers(1, 1);
        $p = Player::first();
        $this->travel(2)->days();
        $profile = app(StatisticsService::class)->player($p->id, StatisticsFilter::fromInput(['period' => 'today']));
        $this->assertSame(0, $profile['sessions_attended']);
        $this->assertCount(0, $profile['attendance']);
        $path = app(ReportExportService::class)->player($p->id, StatisticsFilter::fromInput(['period' => 'today']), $this->actor);
        try {
            $book = IOFactory::load($path);
            $this->assertSame(0, $book->getSheetByName('Player Statistics')->getCell('L2')->getValue());
        } finally {
            unlink($path);
        }
    }

    public function test_extending_a_closing_session_keeps_total_duration_equal_to_actual_time_span(): void
    {
        $s = $this->sessionWithPlayers(4, 1);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        app(MatchService::class)->start(GameMatch::first()->id, $this->actor);
        $this->travel(185)->minutes();
        app(OpenPlaySessionService::class)->extend($s->id, 15, $this->actor);
        $this->assertSame(200, $s->fresh()->duration_minutes);
        $this->assertSame('active', $s->fresh()->status);
    }

    public function test_history_filters_the_manila_date_it_displays_for_completed_games(): void
    {
        $s = $this->sessionWithPlayers(4, 1);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $g = GameMatch::first();
        $g->update(['status' => 'completed', 'assigned_at' => '2026-12-05 15:55:00', 'started_at' => '2026-12-05 15:55:00', 'ended_at' => '2026-12-05 16:05:00', 'team_a_score' => 11, 'team_b_score' => 7, 'winning_team' => 'A']);
        Livewire::test(GameHistory::class)->set('dateFrom', '2026-12-06')->set('dateTo', '2026-12-06')->assertSee('Team A wins');
    }
}
