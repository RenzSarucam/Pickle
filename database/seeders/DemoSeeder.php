<?php

namespace Database\Seeders;

use App\Models\OpenPlaySession;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\CourtAssignmentService;
use App\Services\MatchService;
use App\Services\OpenPlaySessionService;
use App\Services\PlayerService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo data is permitted only in local or testing environments.');
        }
        if (OpenPlaySession::where('name', '[Demo] Sunday social')->exists()) {
            return;
        }
        if (OpenPlaySession::whereIn('status', ['active', 'closing'])->exists()) {
            throw new \RuntimeException('Finish your current session before loading the demo.');
        }
        $actor = User::where('role', 'admin')->where('is_active', true)->firstOrFail();
        $names = ['Alex Rivera', 'Bea Santos', 'Cam Reyes', 'Dani Cruz', 'Eli Navarro', 'Frankie Lee', 'Gia Flores', 'Harper Tan', 'Ira Ramos', 'Jules Lim', 'Kai Torres', 'Lou Morgan', 'Mika Garcia', 'Nico David', 'Ollie Young', 'Pat Chen', 'Quinn Lopez', 'Rae Wilson', 'Sam Mendoza', 'Toni Park', 'Uri Vega', 'Val Diaz', 'Wren Bell', 'Zee Castro'];
        $original = Carbon::getTestNow();
        $now = now()->copy();
        try {
            DB::transaction(function () use ($actor, $names, $now) {
                $players = [];
                foreach ($names as $i => $name) {
                    $players[] = app(PlayerService::class)->create(['full_name' => $name, 'skill_rating' => ($i % 5) + 1, 'notes' => 'Fictional development demo player.'], $actor)->id;
                }
                $sessions = app(OpenPlaySessionService::class);
                $matches = app(MatchService::class);
                foreach ([7, 3, 0] as $daysAgo) {
                    Carbon::setTestNow($now->copy()->subDays($daysAgo)->subMinutes(25));
                    $s = $sessions->create(['name' => $daysAgo ? '[Demo] Community games · '.$daysAgo.' days ago' : '[Demo] Sunday social', 'venue_name' => 'The neighborhood courts', 'session_date' => now('Asia/Manila')->format('Y-m-d'), 'start_time' => '17:00', 'court_count' => 3], $actor);
                    $sessions->activate($s->id, $actor);
                    app(AttendanceService::class)->checkIn($s->id, array_slice($players, 0, $daysAgo ? 24 : 18), $actor);
                    app(CourtAssignmentService::class)->assign($s->id, $actor);
                    foreach ($s->matches()->where('status', 'assigned')->get() as $g) {
                        $matches->start($g->id, $actor);
                    }
                    for ($round = 0; $round < 3; $round++) {
                        Carbon::setTestNow(now()->addMinutes(5));
                        $game = $s->matches()->where('status', 'in_progress')->orderBy('id')->first();
                        $matches->complete($game->id, 11, [7, 9, 5][$round], $actor);
                        $next = $s->matches()->where('court_id', $game->court_id)->where('status', 'assigned')->first();
                        if ($next) {
                            $matches->start($next->id, $actor);
                        }
                    }
                    if ($daysAgo) {
                        $sessions->close($s->id, $actor);
                        foreach ($s->matches()->where('status', 'in_progress')->get() as $g) {
                            Carbon::setTestNow(now()->addMinutes(2));
                            $matches->complete($g->id, 11, 7, $actor);
                        }
                    }
                }
            });
        } finally {
            Carbon::setTestNow($original);
        }
    }
}
