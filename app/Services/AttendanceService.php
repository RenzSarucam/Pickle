<?php

namespace App\Services;

use App\Models\ActiveMatchAssignment;
use App\Models\AttendanceLog;
use App\Models\OpenPlaySession;
use App\Models\Player;
use App\Models\PlayerQueue;
use App\Models\SessionPlayer;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function checkIn(int $sessionId, array $playerIds, User $actor): void
    {
        StaffAccess::authorize($actor);
        app(SessionTransaction::class)->run($sessionId, function ($s) use ($playerIds, $actor) {
            $this->checkInLocked($s, $playerIds, $actor);
        });
    }

    public function registerAndCheckIn(int $sessionId, array $input, User $actor): Player
    {
        StaffAccess::authorize($actor);

        return app(SessionTransaction::class)->run($sessionId, function ($s) use ($input, $actor) {
            SessionTransaction::requireState($s);
            $player = app(PlayerService::class)->create($input, $actor);
            $this->checkInLocked($s, [$player->id], $actor);

            return $player;
        });
    }

    private function checkInLocked(OpenPlaySession $s, array $playerIds, User $actor): void
    {
        SessionTransaction::requireState($s);
        if (! $playerIds || count($playerIds) > 1000) {
            throw ValidationException::withMessages(['players' => 'Select 1–1000 registered players.']);
        }
        foreach (array_unique($playerIds) as $id) {
            $p = Player::whereKey($id)->where('is_active', true)->first();
            if (! $p) {
                throw ValidationException::withMessages(['players' => 'An inactive or missing player cannot check in.']);
            }
            $m = SessionPlayer::firstOrNew(['session_id' => $s->id, 'player_id' => $id]);
            if ($m->exists && $m->status !== 'checked_out') {
                throw ValidationException::withMessages(['players' => 'This player is already checked in.']);
            }
            $m->fill(['status' => 'waiting', 'first_checked_in_at' => $m->first_checked_in_at ?? now(), 'last_checked_in_at' => now(), 'checked_out_at' => null, 'checkout_after_game' => false, 'rest_after_game' => false])->save();
            $this->log($m, 'check_in', $actor);
            app(QueueService::class)->enqueue($s->id, $id);
        }
        app(CourtAssignmentService::class)->fillLocked($s);
    }

    public function checkOut(int $sessionId, int $playerId, User $actor): void
    {
        $this->transition($sessionId, $playerId, 'checked_out', $actor);
    }

    public function rest(int $sessionId, int $playerId, User $actor): void
    {
        $this->transition($sessionId, $playerId, 'resting', $actor);
    }

    public function resume(int $sessionId, int $playerId, User $actor): void
    {
        StaffAccess::authorize($actor);
        app(SessionTransaction::class)->run($sessionId, function ($s) use ($playerId, $actor) {
            SessionTransaction::requireState($s);
            $m = $s->memberships()->where('player_id', $playerId)->firstOrFail();
            if ($m->status !== 'resting') {
                throw ValidationException::withMessages(['player' => 'Only resting players can resume.']);
            }
            app(QueueService::class)->enqueue($s->id, $playerId);
            $this->log($m, 'resume', $actor);
            app(CourtAssignmentService::class)->fillLocked($s);
        });
    }

    private function transition(int $sessionId, int $playerId, string $state, User $actor): void
    {
        StaffAccess::authorize($actor);
        app(SessionTransaction::class)->run($sessionId, function ($s) use ($playerId, $state, $actor) {
            SessionTransaction::requireState($s, ['active', 'closing']);
            $m = $s->memberships()->where('player_id', $playerId)->firstOrFail();
            if ($m->status === 'checked_out') {
                throw ValidationException::withMessages(['player' => 'This player is already checked out.']);
            }
            if ($m->status === 'playing') {
                $m->update([$state === 'resting' ? 'rest_after_game' : 'checkout_after_game' => true]);

                return;
            }
            if ($m->status === 'assigned') {
                $game = ActiveMatchAssignment::where('session_id', $s->id)->where('player_id', $playerId)->firstOrFail()->game;
                app(CourtAssignmentService::class)->cancelLocked($game, 'Player availability changed', $actor->id);
            }
            PlayerQueue::where('session_id', $s->id)->where('player_id', $playerId)->delete();
            $m->update(['status' => $state, 'checked_out_at' => $state === 'checked_out' ? now() : null, 'checkout_after_game' => false, 'rest_after_game' => false]);
            $this->log($m, $state === 'resting' ? 'rest' : 'check_out', $actor);
            app(CourtAssignmentService::class)->fillLocked($s);
        });
    }

    private function log(SessionPlayer $m,string $action,User $actor): void
    {
        AttendanceLog::create(['session_player_id' => $m->id, 'action' => $action, 'occurred_at' => now(), 'performed_by' => $actor->id]);
    }
}
