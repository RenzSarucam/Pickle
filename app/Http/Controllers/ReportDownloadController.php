<?php

namespace App\Http\Controllers;

use App\Data\StatisticsFilter;
use App\Models\OpenPlaySession;
use App\Models\Player;
use App\Services\ReportExportService;
use App\Services\StaffAccess;
use Illuminate\Http\Request;

class ReportDownloadController extends Controller
{
    public function session(OpenPlaySession $session, Request $request)
    {
        $path = app(ReportExportService::class)->session($session->id, $request->user());

        return response()->download($path, 'Pickle_Geng_Session_'.$session->session_date->format('Y-m-d').'.xlsx')->deleteFileAfterSend();
    }

    public function leaderboard(Request $request)
    {
        $path = app(ReportExportService::class)->leaderboard(StatisticsFilter::fromInput($request->query()), $request->user());

        return response()->download($path, 'Pickle_Geng_Leaderboard.xlsx')->deleteFileAfterSend();
    }

    public function sessionImage(OpenPlaySession $session, Request $request)
    {
        $data = app(ReportExportService::class)->sessionImageData($session->id, $request->user());

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }

    public function player(Player $player, Request $request)
    {
        $path = app(ReportExportService::class)->player($player->id, StatisticsFilter::fromInput($request->query()), $request->user());

        return response()->download($path, 'Pickle_Geng_Player_'.$player->id.'.xlsx')->deleteFileAfterSend();
    }

    public function leaderboardImage(Request $request)
    {
        StaffAccess::authorize($request->user(), true);
        $data = app(ReportExportService::class)->leaderboardImageData(
            StatisticsFilter::fromInput($request->query()), $request->user()
        );

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
}
