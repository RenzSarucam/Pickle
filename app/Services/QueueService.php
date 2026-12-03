<?php

namespace App\Services;

use App\Models\ActiveMatchAssignment;
use App\Models\MatchPlayer;
use App\Models\PlayerQueue;
use App\Models\SessionPlayer;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class QueueService
{
    public function enqueue(int $sessionId, int $playerId, ?Carbon $original = null): void
    {
        $joined = $original ?? now();
        if (! $original) {
            $latest = PlayerQueue::where('session_id', $sessionId)->max('joined_queue_at');
            if ($latest && $joined->lessThanOrEqualTo(Carbon::parse($latest))) {
                $joined = Carbon::parse($latest)->addMicrosecond();
            }
        }
        PlayerQueue::updateOrCreate(['session_id' => $sessionId, 'player_id' => $playerId], ['joined_queue_at' => $joined, 'bypass_count' => 0]);
        SessionPlayer::where('session_id', $sessionId)->where('player_id', $playerId)->update(['status' => 'waiting']);
    }

    public function eligible(int $sessionId): Collection
    {
        $games = MatchPlayer::whereHas('game', fn ($q) => $q->where('session_id', $sessionId)->where('status', 'completed'))->selectRaw('player_id, count(*) as games')->groupBy('player_id')->pluck('games', 'player_id');
        $members = SessionPlayer::where('session_id', $sessionId)->where('status', 'waiting')->pluck('player_id');

        return PlayerQueue::with('player')->where('session_id', $sessionId)->whereIn('player_id', $members)
            ->whereHas('player', fn ($q) => $q->where('is_active', true))->whereNotIn('player_id', ActiveMatchAssignment::where('session_id', $sessionId)->select('player_id'))
            ->get()->sort(function ($a, $b) use ($games) {
                return strcmp($a->joined_queue_at->format('Y-m-d H:i:s.u'), $b->joined_queue_at->format('Y-m-d H:i:s.u')) ?: (($games[$a->player_id] ?? 0) <=> ($games[$b->player_id] ?? 0)) ?: ($a->player_id <=> $b->player_id);
            })->values();
    }
}
