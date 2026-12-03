<?php

namespace App\Services;

use App\Models\ActiveCourtMatch;
use App\Models\ActiveMatchAssignment;
use App\Models\GameMatch;
use App\Models\MatchPlayer;
use App\Models\OpenPlaySession;
use App\Models\SessionPlayer;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CourtAssignmentService
{
    public function assign(int $sessionId, User $actor): void
    {
        StaffAccess::authorize($actor);
        app(SessionTransaction::class)->run($sessionId, function ($s) {
            SessionTransaction::requireState($s);
            $s->update(['auto_assignment_enabled' => true]);
            $this->fillLocked($s);
        });
    }

    public function fillLocked(OpenPlaySession $s): void
    {
        if ($s->status !== 'active' || ! $s->auto_assignment_enabled || $s->scheduled_end_at->lessThanOrEqualTo(now())) {
            return;
        }
        $history = $s->matches()->where('status', 'completed')->with('participants')->get()->map(fn ($g) => $g->participants->pluck('team', 'player_id')->all())->all();
        foreach ($s->courts()->where('is_enabled', true)->where('status', 'available')->orderBy('id')->lockForUpdate()->get() as $court) {
            if ($court->activeMatch()->exists()) {
                continue;
            }
            $queue = app(QueueService::class)->eligible($s->id);
            $candidates = $queue->map(fn ($q) => ['player_id' => $q->player_id, 'skill_rating' => $q->player->skill_rating, 'bypass_count' => $q->bypass_count])->all();
            $selected = app(ShuffleService::class)->select($candidates, $s->shuffle_mode);
            if (! $selected) {
                break;
            }
            $ids = array_column($selected, 'player_id');
            if ($s->shuffle_mode === 'similar') {
                foreach ($queue->take(12) as $q) {
                    if (! in_array($q->player_id, $ids, true)) {
                        $q->increment('bypass_count');
                    }
                }
            }
            $teams = app(ShuffleService::class)->pair($selected, $s->shuffle_mode, $history);
            $game = $s->matches()->create(['court_id' => $court->id, 'game_number' => ($s->matches()->max('game_number') ?? 0) + 1, 'target_score' => $s->target_score, 'win_by_two' => $s->win_by_two, 'score_cap' => $s->score_cap, 'cap_allows_one_point_win' => $s->cap_allows_one_point_win, 'shuffle_mode' => $s->shuffle_mode, 'status' => 'assigned', 'assigned_at' => now()]);
            foreach ($teams as $team => $players) {
                foreach ($players as $position => $p) {
                    $entry = $queue->firstWhere('player_id', $p['player_id']);
                    $game->participants()->create(['player_id' => $p['player_id'], 'team' => $team, 'position' => $position + 1, 'skill_rating_snapshot' => $p['skill_rating'], 'original_queue_joined_at' => $entry->joined_queue_at]);
                    ActiveMatchAssignment::create(['session_id' => $s->id, 'match_id' => $game->id, 'player_id' => $p['player_id']]);
                    SessionPlayer::where('session_id', $s->id)->where('player_id', $p['player_id'])->update(['status' => 'assigned']);
                    $entry->delete();
                }
            }
            ActiveCourtMatch::create(['court_id' => $court->id, 'match_id' => $game->id]);
            $court->update(['status' => 'assigned']);
        }
    }

    public function cancel(int $matchId, string $reason, User $actor): void
    {
        StaffAccess::authorize($actor);
        $game = GameMatch::findOrFail($matchId);
        app(SessionTransaction::class)->run($game->session_id, function ($s) use ($matchId, $reason, $actor) {
            SessionTransaction::requireState($s);
            $game = $s->matches()->findOrFail($matchId);
            $this->cancelLocked($game, $reason, $actor->id);
            $this->fillLocked($s);
        });
    }

    public function cancelLocked(GameMatch $game, string $reason, ?int $actorId = null): void
    {
        if ($game->status !== 'assigned') {
            throw ValidationException::withMessages(['match' => 'Only unstarted games can be cancelled.']);
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'A reason is required.']);
        }
        $game->update(['status' => 'cancelled', 'ended_at' => now(), 'cancellation_reason' => $reason]);
        app(MatchReleaseService::class)->release($game, true, $actorId);
    }

    public function reshuffle(int $sessionId, array $matchIds, User $actor): void
    {
        StaffAccess::authorize($actor);
        app(SessionTransaction::class)->run($sessionId, function ($s) use ($matchIds, $actor) {
            SessionTransaction::requireState($s);
            foreach (array_unique($matchIds) as $id) {
                $this->cancelLocked($s->matches()->findOrFail($id), 'Unstarted game reshuffled', $actor->id);
            } $this->fillLocked($s);
        });
    }

    public function swap(int $firstParticipantId, int $secondPlayerId, User $actor): void
    {
        StaffAccess::authorize($actor);
        $part = MatchPlayer::findOrFail($firstParticipantId);
        $sessionId = $part->game->session_id;
        app(SessionTransaction::class)->run($sessionId, function ($s) use ($firstParticipantId, $secondPlayerId) {
            SessionTransaction::requireState($s);
            $first = MatchPlayer::with('game')->findOrFail($firstParticipantId);
            if ($first->game->session_id !== $s->id || $first->game->status !== 'assigned' || $first->player_id === $secondPlayerId) {
                throw ValidationException::withMessages(['swap' => 'Choose different players from unstarted games in this session.']);
            }
            $second = MatchPlayer::where('player_id', $secondPlayerId)->whereHas('game', fn ($q) => $q->where('session_id', $s->id)->where('status', 'assigned'))->first();
            $waiting = app(QueueService::class)->eligible($s->id)->firstWhere('player_id', $secondPlayerId);
            if (! $second && ! $waiting) {
                throw ValidationException::withMessages(['swap' => 'Replacement must be waiting or assigned in this session.']);
            }
            $one = $first->only(['match_id', 'player_id', 'team', 'position', 'skill_rating_snapshot', 'original_queue_joined_at']);
            if ($second) {
                $two = $second->only(array_keys($one));
                $first->delete();
                $second->delete();
                MatchPlayer::create([...$one, 'player_id' => $two['player_id'], 'skill_rating_snapshot' => $two['skill_rating_snapshot'], 'original_queue_joined_at' => $two['original_queue_joined_at']]);
                MatchPlayer::create([...$two, 'player_id' => $one['player_id'], 'skill_rating_snapshot' => $one['skill_rating_snapshot'], 'original_queue_joined_at' => $one['original_queue_joined_at']]);
                ActiveMatchAssignment::where('session_id', $s->id)->where('player_id', $one['player_id'])->update(['match_id' => $two['match_id']]);
                ActiveMatchAssignment::where('session_id', $s->id)->where('player_id', $two['player_id'])->update(['match_id' => $one['match_id']]);
            } else {
                ActiveMatchAssignment::where('session_id', $s->id)->where('player_id', $one['player_id'])->delete();
                $first->delete();
                MatchPlayer::create([...$one, 'player_id' => $secondPlayerId, 'skill_rating_snapshot' => $waiting->player->skill_rating, 'original_queue_joined_at' => $waiting->joined_queue_at]);
                $waiting->delete();
                app(QueueService::class)->enqueue($s->id, $one['player_id'], $one['original_queue_joined_at']);
                ActiveMatchAssignment::create(['session_id' => $s->id, 'match_id' => $one['match_id'], 'player_id' => $secondPlayerId]);
                SessionPlayer::where('session_id',$s->id)->where('player_id',$secondPlayerId)->update(['status' => 'assigned']);
            }
        });
    }
}
