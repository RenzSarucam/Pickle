<?php

namespace App\Services;

use App\Support\RandomSource;

class ShuffleService
{
    public function __construct(private RandomSource $random) {}

    public function select(array $orderedCandidates, string $mode): array
    {
        if (count($orderedCandidates) < 4) {
            return [];
        }
        if ($mode !== 'similar') {
            return array_slice($orderedCandidates, 0, 4);
        }
        $window = array_slice($orderedCandidates, 0, 12);
        $selected = [$window[0]];
        foreach (array_slice($window, 1) as $p) {
            if (($p['bypass_count'] ?? 0) >= 2 && count($selected) < 4) {
                $selected[] = $p;
            }
        }
        $rest = array_values(array_filter($window, fn ($p) => ! in_array($p['player_id'], array_column($selected, 'player_id'), true)));
        usort($rest, fn ($a, $b) => abs($a['skill_rating'] - $window[0]['skill_rating']) <=> abs($b['skill_rating'] - $window[0]['skill_rating']));

        return array_merge($selected, array_slice($rest, 0, 4 - count($selected)));
    }

    public function pair(array $four, string $mode, array $completedHistory = []): array
    {
        if ($mode === 'random') {
            $four = $this->random->shuffle($four);

            return ['A' => array_slice($four, 0, 2), 'B' => array_slice($four, 2, 2)];
        }
        $options = [];
        foreach ([[0, 1, 2, 3], [0, 2, 1, 3], [0, 3, 1, 2]] as $idx) {
            $a = [$four[$idx[0]], $four[$idx[1]]];
            $b = [$four[$idx[2]], $four[$idx[3]]];
            $repeatTeam = 0;
            $repeatOpponent = 0;
            foreach ($completedHistory as $game) {
                foreach ([[$a[0], $a[1]], [$b[0], $b[1]]] as [$x,$y]) {
                    if (isset($game[$x['player_id']],$game[$y['player_id']]) && $game[$x['player_id']] === $game[$y['player_id']]) {
                        $repeatTeam++;
                    }
                }
                foreach ($a as $x) {
                    foreach ($b as $y) {
                        if (isset($game[$x['player_id']],$game[$y['player_id']]) && $game[$x['player_id']] !== $game[$y['player_id']]) {
                            $repeatOpponent++;
                        }
                    }
                }
            }
            $options[] = ['A' => $a, 'B' => $b, 'cost' => [abs(array_sum(array_column($a, 'skill_rating')) - array_sum(array_column($b, 'skill_rating'))), $repeatTeam, $repeatOpponent]];
        }
        usort($options, fn ($x, $y) => $x['cost'] <=> $y['cost']);
        $best = $this->random->choose(array_values(array_filter($options, fn ($o) => $o['cost'] === $options[0]['cost'])));
        unset($best['cost']);

        return $best;
    }
}
