<?php

namespace Tests\Unit;

use App\Services\ShuffleService;
use App\Support\RandomSource;
use Tests\TestCase;

class ShuffleTest extends TestCase
{
    private function service(): ShuffleService
    {
        return new ShuffleService(new class implements RandomSource
        {
            public function shuffle(array $x): array
            {
                return array_reverse($x);
            }

            public function choose(array $x): mixed
            {
                return $x[0];
            }
        });
    }

    public function test_balanced_pairing_minimizes_star_difference(): void
    {
        $four = [];
        foreach ([5, 1, 4, 2] as $i => $rating) {
            $four[] = ['player_id' => $i + 1, 'skill_rating' => $rating];
        }
        $teams = $this->service()->pair($four, 'balanced');
        $this->assertSame(6, array_sum(array_column($teams['A'], 'skill_rating')));
        $this->assertSame(6, array_sum(array_column($teams['B'], 'skill_rating')));
    }

    public function test_random_selects_oldest_four_and_similar_forces_bypassed_player(): void
    {
        $queue = [];
        foreach ([5, 1, 5, 5, 5, 1, 1, 1] as $i => $rating) {
            $queue[] = ['player_id' => $i + 1, 'skill_rating' => $rating, 'bypass_count' => $i === 1 ? 2 : 0];
        }
        $this->assertSame([1, 2, 3, 4], array_column($this->service()->select($queue, 'random'), 'player_id'));
        $selected = array_column($this->service()->select($queue, 'similar'), 'player_id');
        $this->assertContains(1, $selected);
        $this->assertContains(2, $selected);
        $this->assertSame([], $this->service()->select(array_slice($queue, 0, 3), 'balanced'));
    }
}
