<?php

namespace Tests\Feature;

use App\Data\StatisticsFilter;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\CourtAssignmentService;
use App\Services\LeaderboardService;
use App\Services\MatchService;
use Tests\Support\DomainTestCase;

class LeaderboardImageExportTest extends DomainTestCase
{
    public function test_image_data_contains_all_twenty_players_with_actual_unequal_game_counts(): void
    {
        $session = $this->sessionWithPlayers(20, 5);
        app(CourtAssignmentService::class)->assign($session->id, $this->actor);
        $games = GameMatch::where('status', 'assigned')->get();
        foreach ($games as $game) {
            app(MatchService::class)->start($game->id, $this->actor);
            app(MatchService::class)->complete($game->id, 11, 7, $this->actor);
        }
        $extra = GameMatch::where('court_id', $games->first()->court_id)->where('status', 'assigned')->firstOrFail();
        app(MatchService::class)->start($extra->id, $this->actor);
        app(MatchService::class)->complete($extra->id, 7, 11, $this->actor);

        $response = $this->getJson('/reports/leaderboard/image?period=current_session&session_id='.$session->id)->assertOk();
        $players = $response->json('players');
        $this->assertCount(20, $players);
        $this->assertSame([1, 2], collect($players)->pluck('games')->unique()->sort()->values()->all());
        $expected = app(LeaderboardService::class)->rank(new StatisticsFilter('current_session', $session->id));
        foreach ($expected as $i => $row) {
            $this->assertSame($row['player']->full_name, $players[$i]['name']);
            foreach (['rank', 'games', 'wins', 'losses', 'win_points', 'loss_points', 'scoring_tied'] as $key) {
                $this->assertSame($row[$key], $players[$i][$key]);
            }
            $this->assertEquals($row['win_percentage'], $players[$i]['win_percentage']);
        }
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('password', $response->getContent());
    }

    public function test_manila_date_filters_exclude_unfinished_matches_and_report_empty_periods(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 6)->setTime(16, 30));
        $session = $this->sessionWithPlayers(4, 1);
        app(CourtAssignmentService::class)->assign($session->id, $this->actor);
        $game = GameMatch::firstOrFail();
        app(MatchService::class)->start($game->id, $this->actor);
        $this->getJson('/reports/leaderboard/image')->assertOk()->assertJsonCount(0, 'players');
        app(MatchService::class)->complete($game->id, 11, 7, $this->actor);
        $this->getJson('/reports/leaderboard/image?period=custom&from=2026-12-06&to=2026-12-06')
            ->assertOk()->assertJsonCount(0, 'players');
        $this->getJson('/reports/leaderboard/image?period=custom&from=2026-12-07&to=2026-12-07')
            ->assertOk()->assertJsonCount(4, 'players')->assertJsonPath('period', 'Dec 7, 2026 – Dec 7, 2026');
        $this->getJson('/reports/leaderboard/image?period=custom&from=invalid&to=2026-12-07')->assertUnprocessable();
    }

    public function test_image_data_and_head_download_authorization_require_a_current_active_admin(): void
    {
        foreach (['GET', 'HEAD'] as $method) {
            $this->json($method, '/reports/leaderboard/image')->assertOk();
            User::whereKey($this->actor->id)->update(['role' => 'facilitator']);
            $this->json($method, '/reports/leaderboard/image')->assertForbidden();
            User::whereKey($this->actor->id)->update(['role' => 'admin']);
        }
        $this->actor->update(['is_active' => false]);
        $this->get('/reports/leaderboard/image')->assertRedirect('/login');
        $this->getJson('/reports/leaderboard/image')->assertUnauthorized();
    }

    public function test_rankings_offers_both_export_formats_to_admins_only(): void
    {
        $this->get('/leaderboard')->assertOk()->assertSee('Export PNG')->assertSee('Export Excel');
        $this->actor->update(['role' => 'facilitator']);
        $this->get('/leaderboard')->assertOk()->assertDontSee('Export PNG')->assertDontSee('Export Excel');
    }
}
