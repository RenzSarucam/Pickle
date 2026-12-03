<?php

namespace App\Services;

use App\Data\StatisticsFilter;
use App\Models\AttendanceLog;
use App\Models\GameMatch;
use App\Models\Player;
use App\Models\SessionPlayer;
use Illuminate\Support\Collection;

class StatisticsService
{
    public function games(StatisticsFilter $filter)
    {
        return $filter->apply(GameMatch::query()->where('status', 'completed'))->with(['participants.player', 'court', 'session'])->orderBy('ended_at')->orderBy('id');
    }

    public function players(StatisticsFilter $filter): Collection
    {
        $stats = Player::withTrashed()->get()->mapWithKeys(fn ($p) => [$p->id => ['player_id' => $p->id, 'player' => $p, 'games' => 0, 'wins' => 0, 'losses' => 0, 'points_for' => 0, 'win_points' => 0, 'loss_points' => 0, 'points_against' => 0, 'differential' => 0, 'win_percentage' => 0.0, 'current_streak' => 0, 'longest_streak' => 0, 'sessions_attended' => 0, 'average_points' => 0.0, 'average_duration' => 0.0, 'duration_total' => 0]]);
        foreach ($this->games($filter)->get() as $game) {
            foreach ($game->participants as $part) {
                $row = $stats[$part->player_id];
                $win = $game->winning_team === $part->team;
                $a = $part->team === 'A';
                $row['games']++;
                $row[$win ? 'wins' : 'losses']++;
                $scored = $a ? $game->team_a_score : $game->team_b_score;
                $row['points_for'] += $scored;
                $row[$win ? 'win_points' : 'loss_points'] += $scored;
                $row['points_against'] += $a ? $game->team_b_score : $game->team_a_score;
                $row['current_streak'] = $win ? $row['current_streak'] + 1 : 0;
                $row['longest_streak'] = max($row['longest_streak'], $row['current_streak']);
                $row['duration_total'] += $game->duration_seconds ?? 0;
                $stats[$part->player_id] = $row;
            }
        }
        $attendance = $this->attendanceLogs($filter);
        $attended = $attendance->get()->groupBy(fn ($log) => $log->membership->player_id)->map(fn ($logs) => $logs->pluck('membership.session_id')->unique()->count());

        return $stats->map(function ($row) use ($attended) {
            $row['sessions_attended'] = $attended[$row['player_id']] ?? 0;
            $row['differential'] = $row['points_for'] - $row['points_against'];
            if ($row['games']) {
                $row['win_percentage'] = round(100 * $row['wins'] / $row['games'], 1);
                $row['average_points'] = round($row['points_for'] / $row['games'], 1);
                $row['average_duration'] = round($row['duration_total'] / $row['games']);
            }

            return $row;
        })->values();
    }

    public function player(int $playerId, StatisticsFilter $filter): array
    {
        $row = $this->players($filter)->firstWhere('player_id', $playerId);
        abort_unless($row, 404);
        $games = $this->games($filter)->whereHas('participants', fn ($q) => $q->where('player_id', $playerId))->get();
        $trend = $games->map(function ($game) use ($playerId) {
            $team = $game->participants->firstWhere('player_id', $playerId)->team;

            return ['label' => $game->ended_at->timezone('Asia/Manila')->format('M j').' #'.$game->game_number, 'points' => $team === 'A' ? $game->team_a_score : $game->team_b_score];
        });

        return [...$row, 'rank' => app(LeaderboardService::class)->rank($filter)->firstWhere('player_id', $playerId)['rank'] ?? null, 'recent_games' => $games->reverse()->take(20)->values(), 'trend' => $trend, 'attendance' => SessionPlayer::with('session')->where('player_id', $playerId)->whereIn('id', $this->attendanceLogs($filter)->select('session_player_id'))->orderByDesc('last_checked_in_at')->get()];
    }

    private function attendanceLogs(StatisticsFilter $filter)
    {
        $query = AttendanceLog::with('membership')->where('action', 'check_in');
        if ($filter->sessionId !== null) {
            $query->whereHas('membership', fn ($q) => $q->where('session_id', $filter->sessionId));
        }
        if ($filter->from) {
            $query->where('occurred_at', '>=', $filter->from);
        }
        if ($filter->until) {
            $query->where('occurred_at', '<', $filter->until);
        }

        return $query;
    }
}
