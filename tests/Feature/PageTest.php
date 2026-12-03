<?php

namespace Tests\Feature;

use App\Livewire\PlayerManager;
use App\Livewire\SessionCreator;
use App\Livewire\SettingsManager;
use App\Models\Player;
use App\Models\User;
use App\Services\CourtAssignmentService;
use Livewire\Livewire;
use Tests\Support\DomainTestCase;

class PageTest extends DomainTestCase
{
    public function test_all_staff_pages_render_with_real_empty_states(): void
    {
        foreach (['/', '/open-play', '/players', '/waiting-queue', '/leaderboard', '/statistics', '/game-history', '/session-history', '/settings', '/sessions/create'] as $url) {
            $this->get($url)->assertOk()->assertSee('Pickle');
        }
    }

    public function test_player_and_session_forms_perform_real_writes(): void
    {
        Livewire::test(PlayerManager::class)->set('fullName', 'Casey Court')->set('skillRating', 4)->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('players', ['full_name' => 'Casey Court', 'skill_rating' => 4]);
        Livewire::test(PlayerManager::class)->set('fullName', 'Invalid')->set('skillRating', 6)->call('save')->assertHasErrors('skill_rating');
        Livewire::test(SessionCreator::class)->set('name', 'Evening Geng')->set('sessionDate', '2026-12-06')->set('startTime', '17:00')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('open_play_sessions', ['name' => 'Evening Geng', 'duration_minutes' => 180, 'court_count' => 3]);
    }

    public function test_populated_dashboard_profiles_and_histories_render(): void
    {
        $s = $this->sessionWithPlayers();
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        foreach (['/', '/open-play', '/waiting-queue', '/players/'.Player::first()->id, '/session-history/'.$s->id] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_facilitator_cannot_manage_staff_or_correct_results(): void
    {
        $staff = User::factory()->create(['role' => 'facilitator', 'is_active' => true]);
        Livewire::actingAs($staff)->test(SettingsManager::class)->set('staffName', 'Intruder')->set('staffEmail', 'intruder@example.com')->set('staffPassword', 'secret123456')->call('saveStaff')->assertForbidden();
        $this->actingAs($staff)->get('/reports/leaderboard')->assertForbidden();
    }
}
