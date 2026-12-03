<?php

namespace App\Services;

use App\Data\StatisticsFilter;
use Illuminate\Support\Collection;

class LeaderboardService
{
    public function rank(StatisticsFilter $filter): Collection
    {
        $rows = app(StatisticsService::class)->players($filter)
            ->filter(fn ($r) => $r['games'] > 0)
            ->sort(fn ($a, $b) => $this->compare($a, $b)
                ?: ($a['player_id'] <=> $b['player_id']))
            ->values();

        return $rows->map(function ($row, $i) use ($rows) {
            $tied = ($i > 0 && $this->compare($rows[$i - 1], $row) === 0)
                || ($i + 1 < $rows->count() && $this->compare($row, $rows[$i + 1]) === 0);

            return [...$row, 'rank' => $i + 1, 'scoring_tied' => $tied];
        });
    }

    private function compare(array $a, array $b): int
    {
        return ($b['wins'] <=> $a['wins'])
            ?: (($b['wins'] * $a['games']) <=> ($a['wins'] * $b['games']))
            ?: ($b['differential'] <=> $a['differential'])
            ?: ($b['points_for'] <=> $a['points_for']);
    }
}
