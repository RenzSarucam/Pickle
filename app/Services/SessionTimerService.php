<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\OpenPlaySession;
use App\Models\PlayerQueue;
use App\Models\SessionControl;

class SessionTimerService
{
    public function reconcile(int $sessionId): void
    {
        app(SessionTransaction::class)->run($sessionId, fn () => null);
    }

    public function reconcileLocked(OpenPlaySession $session): void
    {
        if ($session->status === 'active' && $session->scheduled_end_at?->lessThanOrEqualTo(now())) {
            $session->update(['status' => 'closing']);
        }
        if ($session->status !== 'closing') {
            return;
        }
        foreach ($session->matches()->where('status', 'assigned')->orderBy('id')->lockForUpdate()->get() as $game) {
            $game->update(['status' => 'cancelled', 'ended_at' => now(), 'cancellation_reason' => 'Session closed before game started']);
            app(MatchReleaseService::class)->release($game, true);
        }
        if ($session->matches()->where('status', 'in_progress')->exists()) {
            return;
        }
        foreach ($session->memberships()->where('status', '!=', 'checked_out')->get() as $member) {
            $member->update(['status' => 'checked_out', 'checked_out_at' => now(), 'checkout_after_game' => false, 'rest_after_game' => false]);
            AttendanceLog::create(['session_player_id' => $member->id, 'action' => 'check_out', 'occurred_at' => now(), 'performed_by' => null]);
        }
        PlayerQueue::where('session_id', $session->id)->delete();
        $session->update(['status' => 'completed', 'ended_at' => now(), 'auto_assignment_enabled' => false]);
        SessionControl::whereKey(1)->update(['current_session_id' => null]);
    }
}
