<?php

namespace App\Services;

use App\Models\GameMatch;
use App\Models\MatchResultAudit;
use App\Models\SessionPlayer;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MatchService
{
    public function start(int $matchId, User $actor): void
    {
        StaffAccess::authorize($actor);
        $game = GameMatch::findOrFail($matchId);
        app(SessionTransaction::class)->run($game->session_id, function ($s) use ($matchId) {
            SessionTransaction::requireState($s);
            $g = $s->matches()->whereKey($matchId)->lockForUpdate()->firstOrFail();
            if ($g->status !== 'assigned') {
                throw ValidationException::withMessages(['match' => 'Only an assigned game can start.']);
            }
            $g->update(['status' => 'in_progress', 'started_at' => now()]);
            $g->court->update(['status' => 'playing']);
            SessionPlayer::where('session_id', $s->id)->whereIn('player_id', $g->participants->pluck('player_id'))->update(['status' => 'playing']);
        });
    }

    public function complete(int $matchId, int $scoreA, int $scoreB, User $actor): void
    {
        StaffAccess::authorize($actor);
        $game = GameMatch::findOrFail($matchId);
        app(SessionTransaction::class)->run($game->session_id, function ($s) use ($matchId, $scoreA, $scoreB, $actor) {
            SessionTransaction::requireState($s, ['active', 'closing']);
            $g = $s->matches()->whereKey($matchId)->lockForUpdate()->firstOrFail();
            if ($g->status !== 'in_progress') {
                throw ValidationException::withMessages(['match' => 'This game is not in progress or its result was already submitted.']);
            }
            $winner = $this->winner($g, $scoreA, $scoreB);
            $g->update(['status' => 'completed', 'team_a_score' => $scoreA, 'team_b_score' => $scoreB, 'winning_team' => $winner, 'ended_at' => now(), 'duration_seconds' => max(0, (int) $g->started_at->diffInSeconds(now())), 'result_submitted_by' => $actor->id]);
            app(MatchReleaseService::class)->release($g, false, $actor->id);
            app(SessionTimerService::class)->reconcileLocked($s);
            app(CourtAssignmentService::class)->fillLocked($s);
        });
    }

    public function correct(int $matchId, int $scoreA, int $scoreB, string $reason, User $actor): void
    {
        StaffAccess::authorize($actor, true);
        Validator::make(['reason' => $reason], ['reason' => 'required|string|min:3|max:2000'])->validate();
        $game = GameMatch::findOrFail($matchId);
        app(SessionTransaction::class)->run($game->session_id, function ($s) use ($matchId, $scoreA, $scoreB, $reason, $actor) {
            $g = $s->matches()->whereKey($matchId)->lockForUpdate()->firstOrFail();
            if ($g->status !== 'completed') {
                throw ValidationException::withMessages(['match' => 'Only completed results can be corrected.']);
            }
            $winner = $this->winner($g, $scoreA, $scoreB);
            MatchResultAudit::create(['match_id' => $g->id, 'old_team_a_score' => $g->team_a_score, 'old_team_b_score' => $g->team_b_score, 'new_team_a_score' => $scoreA, 'new_team_b_score' => $scoreB, 'old_winning_team' => $g->winning_team, 'new_winning_team' => $winner, 'correction_reason' => $reason, 'corrected_by' => $actor->id]);
            $g->update(['team_a_score' => $scoreA, 'team_b_score' => $scoreB, 'winning_team' => $winner]);
        });
    }

    public function abandon(int $matchId, string $reason, User $actor): void
    {
        StaffAccess::authorize($actor);
        Validator::make(['reason' => $reason], ['reason' => 'required|string|min:3|max:2000'])->validate();
        $g = GameMatch::findOrFail($matchId);
        app(SessionTransaction::class)->run($g->session_id, function ($s) use ($matchId, $reason, $actor) {
            SessionTransaction::requireState($s, ['active', 'closing']);
            $g = $s->matches()->findOrFail($matchId);
            if ($g->status !== 'in_progress') {
                throw ValidationException::withMessages(['match' => 'Only a playing game can be abandoned.']);
            } $g->update(['status' => 'abandoned', 'ended_at' => now(), 'cancellation_reason' => $reason]);
            app(MatchReleaseService::class)->release($g, false, $actor->id);
            app(SessionTimerService::class)->reconcileLocked($s);
            app(CourtAssignmentService::class)->fillLocked($s);
        });
    }

    private function winner(GameMatch $g, int $a, int $b): string
    {
        return app(ScoreValidationService::class)->winner($a,$b,$g->target_score,$g->win_by_two,$g->score_cap,$g->cap_allows_one_point_win);
    }
}
