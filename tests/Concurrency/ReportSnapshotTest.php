<?php

namespace Tests\Concurrency;

use App\Models\GameMatch;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\CourtAssignmentService;
use App\Services\MatchService;
use App\Services\OpenPlaySessionService;
use App\Services\PlayerService;
use App\Services\ReportExportService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ReportSnapshotTest extends TestCase
{
    public function test_concurrent_correction_cannot_split_workbook_results_and_rankings(): void
    {
        $actor = User::create(['name' => 'Snapshot test', 'email' => bin2hex(random_bytes(8)).'@example.test', 'password' => bin2hex(random_bytes(16)), 'role' => 'admin', 'is_active' => true]);
        $service = app(OpenPlaySessionService::class);
        $s = $service->create(['name' => 'Snapshot fixture', 'session_date' => '2026-12-06', 'start_time' => '17:00', 'court_count' => 1], $actor);
        $service->activate($s->id, $actor);
        $ids = [];
        for ($i = 0; $i < 4; $i++) {
            $ids[] = app(PlayerService::class)->create(['full_name' => 'Snapshot player '.$i, 'skill_rating' => 3], $actor)->id;
        }
        app(AttendanceService::class)->checkIn($s->id, $ids, $actor);
        app(CourtAssignmentService::class)->assign($s->id, $actor);
        $g = $s->matches()->first();
        app(MatchService::class)->start($g->id, $actor);
        app(MatchService::class)->complete($g->id, 11, 7, $actor);
        $directory = base_path('.runtime/races/'.bin2hex(random_bytes(8)));
        mkdir($directory, 0700, true);
        $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent-action.php')], base_path(), null, json_encode(['action' => 'correct', 'id' => $g->id, 'actor' => $actor->id, 'ready' => $directory.'/ready', 'go' => $directory.'/go', 'done' => $directory.'/done']));
        $worker->setTimeout(30);
        $worker->start();
        $deadline = microtime(true) + 15;
        while (! file_exists($directory.'/ready')) {
            if (microtime(true) > $deadline) {
                $worker->stop();
                $this->fail('Snapshot worker not ready');
            } usleep(1000);
            clearstatcache();
        }
        $triggered = false;
        GameMatch::retrieved(function ($game) use ($g, $directory, &$triggered) {
            if ($game->id !== $g->id || $triggered) {
                return;
            } $triggered = true;
            touch($directory.'/go');
            $deadline = microtime(true) + 0.5;
            while (! file_exists($directory.'/done') && microtime(true) < $deadline) {
                usleep(1000);
                clearstatcache();
            }
        });
        $path = null;
        try {
            $path = app(ReportExportService::class)->session($s->id, $actor);
            $worker->wait();
            $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());
            $book = IOFactory::load($path);
            $resultWinner = $book->getSheetByName('Game Results')->getCell('G2')->getValue();
            $leader = $book->getSheetByName('Leaderboard')->getCell('B2')->getValue();
            $this->assertSame('A', $resultWinner);
            $this->assertContains($leader, $g->participants->where('team', 'A')->pluck('player.full_name')->all());
        } finally {
            GameMatch::flushEventListeners();
            if ($path && is_file($path)) {
                unlink($path);
            } if ($worker->isRunning()) {
                $worker->stop();
            } $service->close($s->id,$actor);
        }
    }
}
