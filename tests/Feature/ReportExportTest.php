<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Services\ReportExportService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\DomainTestCase;

class ReportExportTest extends DomainTestCase
{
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
