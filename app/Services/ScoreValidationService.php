<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class ScoreValidationService
{
    public function winner(int $scoreA, int $scoreB, int $target, bool $winByTwo, ?int $cap, bool $capAllowsOne): string
    {
        $high = max($scoreA, $scoreB);
        $low = min($scoreA, $scoreB);
        $ends = static fn (int $a, int $b): bool => $a >= $target && ($winByTwo ? ($a - $b >= 2 || ($cap !== null && $capAllowsOne && $a === $cap && $a > $b)) : $a > $b);
        if (min($scoreA, $scoreB) < 0 || $high === $low || ! in_array($target, [11, 15, 21], true)
            || ($cap !== null && ($cap < $target || $high > $cap)) || ! $ends($high, $low) || $ends($high - 1, $low)) {
            throw ValidationException::withMessages(['score' => 'This result could not end a game under its stored scoring rules.']);
        }

        return $scoreA > $scoreB ? 'A' : 'B';
    }
}
