<?php

namespace Tests\Feature;

use App\Models\GameMatch;
use App\Models\OpenPlaySession;
use App\Models\User;
use App\Services\CourtAssignmentService;
use App\Services\MatchService;
use App\Services\OpenPlaySessionService;
use Tests\Support\DomainTestCase;

class SessionImageExportTest extends DomainTestCase
{
    public function test_session_image_uses_only_the_selected_historical_sessions_completed_games(): void
    {
        $session = $this->sessionWithPlayers(4, 1);
        app(CourtAssignmentService::class)->assign($session->id, $this->actor);
        $game = GameMatch::where('session_id', $session->id)->firstOrFail();
        app(MatchService::class)->start($game->id, $this->actor);
        app(MatchService::class)->complete($game->id, 11, 7, $this->actor);
        app(OpenPlaySessionService::class)->close($session->id, $this->actor);
        foreach ($session->memberships()->with('player')->get() as $membership) {
            $membership->player->update(['full_name' => 'Historical '.$membership->player->full_name]);
        }

        $other = $this->sessionWithPlayers(4, 1);
        app(CourtAssignmentService::class)->assign($other->id, $this->actor);
        $otherGame = GameMatch::where('session_id', $other->id)->firstOrFail();
        app(MatchService::class)->start($otherGame->id, $this->actor);
        app(MatchService::class)->complete($otherGame->id, 11, 3, $this->actor);

        $response = $this->getJson('/reports/sessions/'.$session->id.'/image?period=all_time&session_id='.$other->id)->assertOk();
        $this->assertCount(4, $response->json('players'));
        $this->assertSame([1], collect($response->json('players'))->pluck('games')->unique()->values()->all());
        $response->assertJsonFragment(['wins' => 1, 'win_points' => 11, 'loss_points' => 0]);
        $response->assertJsonFragment(['wins' => 0, 'win_points' => 0, 'loss_points' => 7]);
        $this->assertEqualsCanonicalizing(
            $game->participants()->with('player')->get()->pluck('player.full_name')->all(),
            collect($response->json('players'))->pluck('name')->all()
        );
        $response->assertJsonPath('filename', 'Pickle_Geng_Session_'.$session->id.'_Standings');
        $this->assertStringContainsString($session->name, $response->json('period'));
        $this->assertStringContainsString($session->session_date->format('M j, Y'), $response->json('period'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_session_png_matches_session_report_staff_permissions_and_checks_download_access_again(): void
    {
        $session = $this->sessionWithPlayers(4, 1);
        $url = '/reports/sessions/'.$session->id.'/image';
        $this->actor->update(['role' => 'facilitator']);
        $this->get('/session-history/'.$session->id)->assertOk()->assertSee('Export PNG')->assertSee('Export session XLSX');
        foreach (['GET', 'HEAD'] as $method) {
            $this->json($method, $url)->assertOk();
        }
        $this->getJson('/reports/leaderboard/image')->assertForbidden();
        User::whereKey($this->actor->id)->update(['is_active' => false]);
        $this->getJson($url)->assertForbidden();
        $this->actor->refresh();
        $this->json('HEAD', $url)->assertRedirect('/login');
        $this->getJson($url)->assertUnauthorized();
    }

    public function test_session_image_returns_empty_standings_and_rejects_unknown_sessions(): void
    {
        $session = $this->sessionWithPlayers(4, 1);
        $this->getJson('/reports/sessions/'.$session->id.'/image')->assertOk()->assertJsonCount(0, 'players');
        $this->getJson('/reports/sessions/'.(OpenPlaySession::max('id') + 100).'/image')->assertNotFound();
    }
}
