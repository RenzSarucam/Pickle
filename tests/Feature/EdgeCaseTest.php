<?php

namespace Tests\Feature;

use App\Livewire\CourtCard;
use App\Livewire\SettingsManager;
use App\Livewire\ThemeToggle;
use App\Models\GameMatch;
use App\Models\User;
use App\Services\CourtAssignmentService;
use App\Services\MatchService;
use App\Services\OpenPlaySessionService;
use App\Services\StaffAccountService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DomainTestCase;

class EdgeCaseTest extends DomainTestCase
{
    public function test_scheduled_start_converts_exact_manila_minute_to_utc(): void
    {
        $this->travelTo(Carbon::parse('2026-12-03 01:12:37', 'UTC'));
        $s = app(OpenPlaySessionService::class)->create(['name' => 'Exact start', 'session_date' => '2026-12-06', 'start_time' => '17:00'], $this->actor);
        $this->assertSame('2026-12-06 09:00:00', $s->scheduled_start_at->format('Y-m-d H:i:s'));
    }

    public function test_score_form_rejects_decimals_and_ties_then_saves_valid_result(): void
    {
        $s = $this->sessionWithPlayers(4, 1);
        app(CourtAssignmentService::class)->assign($s->id, $this->actor);
        $g = GameMatch::first();
        app(MatchService::class)->start($g->id, $this->actor);
        Livewire::test(CourtCard::class, ['courtId' => $g->court_id])->set('scoreA', '11.5')->set('scoreB', '7')->call('score')->assertHasErrors('scoreA');
        Livewire::test(CourtCard::class, ['courtId' => $g->court_id])->set('scoreA', '11')->set('scoreB', '11')->call('score')->assertHasErrors('score');
        Livewire::test(CourtCard::class, ['courtId' => $g->court_id])->set('scoreA', '11')->set('scoreB', '7')->call('score')->assertHasNoErrors();
        $this->assertSame('completed', $g->fresh()->status);
    }

    public function test_cross_court_swaps_and_ongoing_participants_freeze(): void
    {
        $s = $this->sessionWithPlayers(8, 2);
        $assign = app(CourtAssignmentService::class);
        $assign->assign($s->id, $this->actor);
        $games = GameMatch::get();
        $a = $games[0]->participants()->first();
        $b = $games[1]->participants()->first();
        $assign->swap($a->id, $b->player_id, $this->actor);
        $this->assertTrue($games[0]->participants()->where('player_id', $b->player_id)->exists());
        app(MatchService::class)->start($games[0]->id, $this->actor);
        $frozen = $games[0]->participants()->first();
        $this->expectException(ValidationException::class);
        $assign->swap($frozen->id, $a->player_id, $this->actor);
    }

    public function test_safe_upload_staff_password_and_preferences(): void
    {
        Storage::fake('public');
        Livewire::test(SettingsManager::class)->set('logo', UploadedFile::fake()->create('bad.svg', 10, 'image/svg+xml'))->call('saveLogo')->assertHasErrors('logo');
        Livewire::test(SettingsManager::class)->set('logo', UploadedFile::fake()->image('logo.png', 100, 100))->call('saveLogo')->assertHasNoErrors();
        $staff = app(StaffAccountService::class)->save(null, ['name' => 'Facilitator', 'email' => 'facilitator@example.test', 'password' => 'longpassword123'], $this->actor);
        $this->assertTrue(Hash::check('longpassword123', $staff->password));
        Livewire::test(ThemeToggle::class)->call('saveTheme', 'light')->assertHasNoErrors();
        $this->assertDatabaseHas('user_preferences', ['user_id' => $this->actor->id, 'theme' => 'light']);
    }

    public function test_cli_admin_is_interactive_and_hashes_password(): void
    {
        $this->artisan('pickle:admin')->expectsQuestion('Name', 'Initial Administrator')->expectsQuestion('Email', 'initial@example.test')->expectsQuestion('Password (at least 12 characters)', 'longpassword123')->assertSuccessful();
        $user = User::where('email', 'initial@example.test')->firstOrFail();
        $this->assertSame('admin', $user->role);
        $this->assertTrue(Hash::check('longpassword123', $user->password));
    }

    public function test_login_throttles_repeated_invalid_credentials(): void
    {
        auth()->logout();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'missing@example.test', 'password' => 'invalid'])->assertSessionHasErrors('email');
        }
        $this->post('/login',['email' => 'missing@example.test', 'password' => 'invalid'])->assertSessionHasErrors(['email' => 'Too many attempts. Try again in a minute.']);
        $this->assertGuest();
    }
}
