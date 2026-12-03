<?php

namespace Tests\Unit;

use App\Services\ScoreValidationService;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ScoreValidationTest extends TestCase
{
    public static function legalScores(): array
    {
        return [[11, 0, 11, true, null, false], [11, 7, 11, true, null, false], [11, 9, 11, true, null, false], [12, 10, 11, true, null, false], [15, 13, 11, true, null, false], [15, 14, 15, false, null, false], [21, 19, 21, true, null, false], [15, 14, 11, true, 15, true]];
    }

    #[DataProvider('legalScores')]
    public function test_valid_end_scores(int $a, int $b, int $target, bool $two, ?int $cap, bool $one): void
    {
        $service = app(ScoreValidationService::class);
        $this->assertSame('A', $service->winner($a, $b, $target, $two, $cap, $one));
        $this->assertSame('B', $service->winner($b, $a, $target, $two, $cap, $one));
    }

    public static function illegalScores(): array
    {
        return [[10, 8, 11, true, null, false], [11, 10, 11, true, null, false], [12, 9, 11, true, null, false], [15, 12, 11, true, null, false], [11, 11, 11, true, null, false], [-1, 11, 11, true, null, false], [12, 5, 11, false, null, false], [16, 14, 11, true, 15, true], [15, 14, 11, true, 15, false], [15, 12, 11, true, 15, true]];
    }

    #[DataProvider('illegalScores')]
    public function test_impossible_results_are_rejected(int $a, int $b, int $target, bool $two, ?int $cap, bool $one): void
    {
        $this->expectException(ValidationException::class);
        app(ScoreValidationService::class)->winner($a,$b,$target,$two,$cap,$one);
    }
}
