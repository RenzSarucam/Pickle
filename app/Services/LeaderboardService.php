<?php

namespace App\Services;

use App\Data\StatisticsFilter;
use Illuminate\Support\Collection;

class LeaderboardService
{
    public function rank(StatisticsFilter $filter): Collection
    {
        $rows = app(StatisticsService::class)->players($filter)->filter(fn ($r) => $r['games'] > 0)->sort(fn ($a, $b) => $this->compare($a, $b) ?: ($a['player_id'] <=> $b['player_id']))->values();
        $last = null;
        $rank = 0;

        return $rows->map(function ($row, $i) use (&$last, &$rank) {
            if ($last === null || $this->compare($last, $row) !== 0) {
                $rank = $i + 1;
            } $last = $row;

            return [...$row, 'rank' => $rank];
        });
    }

    private function compare(array $a, array $b): int
    {
        return ($b['wins'] <=> $a['wins']) ?: (($b['wins'] * $a['games']) <=> ($a['wins'] * $b['games'])) ?: ($b['differential'] <=> $a['differential']);
    }
}
