<?php

namespace App\Services;

use App\Models\ActiveCourtMatch;
use App\Models\ActiveMatchAssignment;
use App\Models\AttendanceLog;
use App\Models\GameMatch;
use App\Models\SessionPlayer;

class MatchReleaseService
{
    public function release(GameMatch $game, bool $restorePriority = false, ?int $actorId = null): void
    {
        ActiveMatchAssignment::where('match_id', $game->id)->delete();
        ActiveCourtMatch::where('match_id', $game->id)->delete();
        $game->court->update(['status' => 'available']);
        foreach ($game->participants as $p) {
            $member = SessionPlayer::where('session_id', $game->session_id)->where('player_id', $p->player_id)->firstOrFail();
            if ($member->checkout_after_game || ! $p->player->is_active) {
                $member->update(['status' => 'checked_out', 'checked_out_at' => now(), 'checkout_after_game' => false, 'rest_after_game' => false]);
                $action = 'check_out';
            } elseif ($member->rest_after_game) {
                $member->update(['status' => 'resting', 'rest_after_game' => false]);
                $action = 'rest';
            } else {
                app(QueueService::class)->enqueue($game->session_id, $p->player_id, $restorePriority ? $p->original_queue_joined_at : null);
                $action = null;
            }
            if ($action) {
                AttendanceLog::create(['session_player_id' => $member->id, 'action' => $action, 'occurred_at' => now(), 'performed_by' => $actorId]);
            }
        }
    }
}
