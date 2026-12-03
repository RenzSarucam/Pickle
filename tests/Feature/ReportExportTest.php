<?php

namespace Tests\Feature;

use App\Data\StatisticsFilter;
use App\Models\GameMatch;
use App\Models\Player;
use App\Services\CourtAssignmentService;
use App\Services\MatchService;
use App\Services\ReportExportService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\DomainTestCase;

class ReportExportTest extends DomainTestCase
{
    public function test_leaderboard_export_separates_team_points_in_wins_and_losses(): void
    {
        $session = $this->sessionWithPlayers(4, 1);
        app(CourtAssignmentService::class)->assign($session->id, $this->actor);
        $game = GameMatch::firstOrFail();
        app(MatchService::class)->start($game->id, $this->actor);
        app(MatchService::class)->complete($game->id, 11, 7, $this->actor);
        $path = app(ReportExportService::class)->leaderboard(new StatisticsFilter('current_session', $session->id), $this->actor);
        try {
            $data = IOFactory::load($path)->getSheetByName('Leaderboard')->toArray(null, false, false, false);
            $headers = array_shift($data);
            $this->assertContains('Win points', $headers);
            $this->assertContains('Loss points', $headers);
            foreach ($data as $values) {
                $row = array_combine($headers, $values);
                $this->assertEquals($row['Wins'] ? 11 : 0, $row['Win points']);
                $this->assertEquals($row['Wins'] ? 0 : 7, $row['Loss points']);
                $this->assertEquals($row['Team points for'], $row['Win points'] + $row['Loss points']);
            }
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_actual_xlsx_has_required_sheets_and_typed_untrusted_names(): void
    {
        $s = $this->sessionWithPlayers(4, 1);
        $p = Player::first();
        $p->update(['full_name' => '=HYPERLINK("evil")']);
        $path = app(ReportExportService::class)->session($s->id, $this->actor);
        try {
            $book = IOFactory::load($path);
            $this->assertSame(['Session Summary', 'Player Attendance', 'Game Results', 'Player Statistics', 'Leaderboard'], $book->getSheetNames());
            $sheet = $book->getSheetByName('Player Attendance');
            $this->assertSame('A2', $sheet->getFreezePane());
            $this->assertSame('s', $sheet->getCell('A2')->getDataType());
            $this->assertSame('=HYPERLINK("evil")', $sheet->getCell('A2')->getValue());
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
