<?php

namespace Tests\Feature;

use App\Livewire\PlayerManager;
use App\Models\Player;
use App\Models\SessionPlayer;
use App\Models\User;
use App\Services\AttendanceService;
use Livewire\Livewire;
use Tests\Support\DomainTestCase;

class PlayerArchiveDialogTest extends DomainTestCase
{
    public function test_selecting_and_canceling_never_archives_the_player(): void
    {
        $player = Player::factory()->create();
        Livewire::test(PlayerManager::class)->call('beginArchive', $player->id)
            ->assertSet('showArchive', true)->assertSee($player->full_name)
            ->set('showArchive', false)->call('confirmArchive')->assertNotDispatched('toast');
        $this->assertTrue($player->fresh()->is_active);
    }

    public function test_confirmation_archives_the_selected_player_and_preserves_attendance_history(): void
    {
        $session = $this->sessionWithPlayers(1, 1);
        $player = Player::first();
        app(AttendanceService::class)->checkOut($session->id, $player->id, $this->actor);
        Livewire::test(PlayerManager::class)->call('beginArchive', $player->id)
            ->call('confirmArchive')->assertHasNoErrors()->assertSet('showArchive', false)
            ->assertSet('archivePlayerId', null)->assertDispatched('toast');
        $this->assertFalse($player->fresh()->is_active);
        $this->assertSame('checked_out', SessionPlayer::where('player_id', $player->id)->sole()->status);
    }

    public function test_attendance_added_after_opening_is_rejected_inside_the_dialog(): void
    {
        $session = $this->sessionWithPlayers(1, 1);
        $player = Player::factory()->create();
        $dialog = Livewire::test(PlayerManager::class)->call('beginArchive', $player->id);
        app(AttendanceService::class)->checkIn($session->id, [$player->id], $this->actor);
        $dialog->call('confirmArchive')->assertSet('showArchive', true)
            ->assertHasErrors('archive')->assertSee('Check this player out before archiving.')
            ->assertNotDispatched('toast');
        $this->assertTrue($player->fresh()->is_active);
    }

    public function test_facilitator_cannot_open_archive_confirmation(): void
    {
        $player = Player::factory()->create();
        $facilitator = User::factory()->create(['role' => 'facilitator', 'is_active' => true]);
        Livewire::actingAs($facilitator)->test(PlayerManager::class)
            ->call('beginArchive', $player->id)->assertForbidden();
        $this->assertTrue($player->fresh()->is_active);
    }

    public function test_confirmation_rechecks_revoked_admin_permissions(): void
    {
        $player = Player::factory()->create();
        $dialog = Livewire::test(PlayerManager::class)->call('beginArchive', $player->id);
        $this->actor->update(['role' => 'facilitator']);
        $dialog->call('confirmArchive')->assertForbidden();
        $this->assertTrue($player->fresh()->is_active);
    }

    public function test_confirmation_rechecks_inactive_staff(): void
    {
        $player = Player::factory()->create();
        $dialog = Livewire::test(PlayerManager::class)->call('beginArchive', $player->id);
        $this->actor->update(['is_active' => false]);
        $dialog->call('confirmArchive')->assertForbidden();
        $this->assertTrue($player->fresh()->is_active);
    }

    public function test_confirmation_without_selection_has_no_side_effects(): void
    {
        $player = Player::factory()->create();
        Livewire::test(PlayerManager::class)->call('confirmArchive')->assertNotDispatched('toast');
        $this->assertTrue($player->fresh()->is_active);
    }
}
