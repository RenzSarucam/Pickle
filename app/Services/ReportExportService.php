<?php

namespace App\Services;

use App\Data\StatisticsFilter;
use App\Models\OpenPlaySession;
use App\Models\Player;
use App\Models\SessionControl;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportExportService
{
    public function session(int $sessionId, User $actor): string
    {
        StaffAccess::authorize($actor);
        $sheets = $this->snapshot(function () use ($sessionId) {
            $s = OpenPlaySession::with(['memberships.player', 'memberships.logs', 'matches.participants.player', 'matches.court', 'courts'])->findOrFail($sessionId);
            $filter = new StatisticsFilter('current_session', $s->id);
            $stats = app(StatisticsService::class)->players($filter)->whereIn('player_id', $s->memberships->pluck('player_id'));
            $attendance = [];
            foreach ($s->memberships as $m) {
                foreach ($m->logs as $log) {
                    $attendance[] = [$m->player->full_name, $m->player_id, $log->action, $this->date($log->occurred_at), $m->status];
                }
            }
            $games = $s->matches->sortBy('game_number')->values()->map(fn ($g) => [$g->game_number, $g->court->name, $g->participants->where('team', 'A')->pluck('player.full_name')->join(' / '), $g->participants->where('team', 'B')->pluck('player.full_name')->join(' / '), $g->team_a_score, $g->team_b_score, $g->winning_team, $g->status, $g->duration_seconds, $this->date($g->ended_at), $g->cancellation_reason])->all();

            return [
                'Session Summary' => [['Field', 'Value'], ['Session', $s->name], ['Venue', $s->venue_name], ['Date', $s->session_date->format('Y-m-d')], ['Status', $s->status], ['Start (Asia/Manila)', $this->date($s->started_at)], ['End (Asia/Manila)', $this->date($s->ended_at ?? $s->scheduled_end_at)], ['Duration minutes', $s->duration_minutes], ['Courts', $s->courts->count()], ['Participants', $s->memberships->count()], ['Completed games', $s->matches->where('status', 'completed')->count()]],
                'Player Attendance' => array_merge([['Player', 'Player ID', 'Action', 'Time (Asia/Manila)', 'Current status']], $attendance),
                'Game Results' => array_merge([['Game', 'Court', 'Team A', 'Team B', 'A score', 'B score', 'Winner', 'Status', 'Duration seconds', 'Ended (Asia/Manila)', 'Reason']], $games),
                'Player Statistics' => $this->statRows($stats), 'Leaderboard' => $this->statRows(app(LeaderboardService::class)->rank($filter), true),
            ];
        });

        return $this->write($sheets);
    }

    public function leaderboard(StatisticsFilter $filter, User $actor): string
    {
        StaffAccess::authorize($actor, true);
        $sheets = $this->snapshot(fn () => ['Leaderboard' => $this->statRows(app(LeaderboardService::class)->rank($filter), true)]);

        return $this->write($sheets);
    }

    public function player(int $playerId, StatisticsFilter $filter, User $actor): string
    {
        StaffAccess::authorize($actor, true);
        Player::withTrashed()->findOrFail($playerId);
        $sheets = $this->snapshot(fn () => ['Player Statistics' => $this->statRows(app(StatisticsService::class)->players($filter)->where('player_id', $playerId))]);

        return $this->write($sheets);
    }

    public function leaderboardImageData(StatisticsFilter $filter, User $actor): array
    {
        StaffAccess::authorize($actor, true);

        return $this->snapshot(function () use ($filter) {
            $period = match ($filter->period) {
                'current_session' => 'Current session: '.(OpenPlaySession::find($filter->sessionId)?->name ?? 'No active session'),
                'today' => 'Today',
                'weekly' => 'This week',
                'monthly' => 'This month',
                'custom' => '',
                default => 'All time',
            };
            if ($filter->from && $filter->until) {
                $range = $filter->from->copy()->timezone('Asia/Manila')->format('M j, Y').' – '
                    .$filter->until->copy()->subSecond()->timezone('Asia/Manila')->format('M j, Y');
                $period = $period ? $period.' · '.$range : $range;
            }

            return $this->imageData($filter, $period);
        });
    }

    public function sessionImageData(int $sessionId, User $actor): array
    {
        StaffAccess::authorize($actor);

        return $this->snapshot(function () use ($sessionId) {
            $session = OpenPlaySession::findOrFail($sessionId);
            $period = $session->name.' · '.$session->session_date->format('M j, Y');
            if ($session->venue_name) {
                $period .= ' · '.$session->venue_name;
            }

            return $this->imageData(new StatisticsFilter('current_session', $session->id), $period) + [
                'scope' => 'session',
                'filename' => 'Pickle_Geng_Session_'.$session->id.'_Standings',
            ];
        });
    }

    private function imageData(StatisticsFilter $filter, string $period): array
    {
        return [
            'period' => $period,
            'generated_at' => now('Asia/Manila')->format('M j, Y · g:i A').' PHT',
            'players' => app(LeaderboardService::class)->rank($filter)->map(fn ($row) => [
                'rank' => $row['rank'],
                'name' => $row['player']->full_name,
                'games' => $row['games'],
                'wins' => $row['wins'],
                'losses' => $row['losses'],
                'win_points' => $row['win_points'],
                'loss_points' => $row['loss_points'],
                'win_percentage' => $row['win_percentage'],
                'scoring_tied' => $row['scoring_tied'],
            ])->values()->all(),
        ];
    }

    private function snapshot(\Closure $capture): array
    {
        return DB::transaction(function () use ($capture) {
            // Corrections and session operations acquire this same lock; capture every sheet before releasing it.
            SessionControl::whereKey(1)->lockForUpdate()->firstOrFail();

            return $capture();
        }, 3);
    }

    private function statRows($stats, bool $rank = false): array
    {
        $head = ['Player', 'Stars', 'Games', 'Wins', 'Losses', 'Win %', 'Team points for', 'Win points', 'Loss points', 'Team points against', 'Differential', 'Current streak', 'Longest streak', 'Sessions', 'Average team points', 'Average duration seconds'];
        if ($rank) {
            array_unshift($head, 'Rank');
        }
        $rows = [$head];
        foreach ($stats as $r) {
            $row = [$r['player']->full_name, $r['player']->skill_rating, $r['games'], $r['wins'], $r['losses'], $r['win_percentage'], $r['points_for'], $r['win_points'], $r['loss_points'], $r['points_against'], $r['differential'], $r['current_streak'], $r['longest_streak'], $r['sessions_attended'], $r['average_points'], $r['average_duration']];
            if ($rank) {
                array_unshift($row, $r['rank']);
            } $rows[] = $row;
        }

        return $rows;
    }

    private function write(array $sheets): string
    {
        $book = new Spreadsheet;
        $book->removeSheetByIndex(0);
        foreach ($sheets as $name => $rows) {
            $sheet = $book->createSheet();
            $sheet->setTitle($name);
            foreach ($rows as $i => $row) {
                foreach ($row as $j => $value) {
                    $sheet->getCell([$j + 1, $i + 1])->setValueExplicit($value ?? '', is_int($value) || is_float($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                }
            }
            $sheet->getStyle('1:1')->getFont()->setBold(true);
            $sheet->freezePane('A2');
            for ($i = 1; $i <= count($rows[0]); $i++) {
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setWidth($i === 1 ? 30 : 24);
            }
            $sheet->setAutoFilter($sheet->calculateWorksheetDimension());
        }
        $book->setActiveSheetIndex(0);
        $dir = storage_path('app/reports');
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        $path = $dir.'/'.bin2hex(random_bytes(16)).'.xlsx';
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();

        return $path;
    }

    private function date($date): string
    {
        return $date?->copy()->timezone('Asia/Manila')->format('Y-m-d H:i:s') ?? '';
    }
}
