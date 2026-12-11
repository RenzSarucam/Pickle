<?php

namespace Tests\Feature;

use App\Livewire\PlayerManager;
use App\Models\AttendanceLog;
use App\Models\Player;
use App\Models\PlayerQueue;
use App\Models\SessionPlayer;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\PlayerService;
use Livewire\Livewire;
use Tests\Support\DomainTestCase;

class PlayerRestoreTest extends DomainTestCase
{
    public function test_restore_keeps_player_identity_stars_photo_notes_and_attendance_history(): void
    {
        $session = $this->sessionWithPlayers(1, 1);
        $player = Player::first();
        $player->update(['nickname' => 'Original nickname', 'notes' => 'Keep these notes', 'profile_photo' => 'players/existing.jpg']);
        app(AttendanceService::class)->checkOut($session->id, $player->id, $this->actor);
        app(PlayerService::class)->archive($player->id, $this->actor);
        $before = $player->fresh()->getAttributes();
        $memberships = SessionPlayer::get()->toArray();
        $logs = AttendanceLog::get()->toArray();

        app(PlayerService::class)->restore($player->id, $this->actor);

        $this->assertTrue($player->fresh()->is_active);
        foreach ($before as $key => $value) {
            if (! in_array($key, ['is_active', 'updated_at'], true)) {
                $this->assertSame($value, $player->fresh()->getAttributes()[$key]);
            }
        }
        $this->assertSame($memberships, SessionPlayer::get()->toArray());
        $this->assertSame($logs, AttendanceLog::get()->toArray());
        $this->assertSame(0, PlayerQueue::count());
    }

    public function test_restore_without_attendance_does_not_check_in_or_enqueue(): void
    {
        $player = Player::factory()->create(['is_active' => false]);
        Livewire::test(PlayerManager::class)->set('status', 'archived')
            ->call('restore', $player->id)->assertHasNoErrors()->assertDispatched('toast')
            ->assertDontSee($player->full_name)->set('status', 'active')->assertSee($player->full_name);
        $this->assertTrue($player->fresh()->is_active);
        $this->assertSame(0, SessionPlayer::count());
        $this->assertSame(0, PlayerQueue::count());
    }

    public function test_repeated_restore_is_a_no_op_for_an_active_player(): void
    {
        $player = Player::factory()->create(['is_active' => false]);
        $service = app(PlayerService::class);
        $service->restore($player->id, $this->actor);
        $before = $player->fresh()->getAttributes();
        $this->travel(10)->seconds();
        $service->restore($player->id, $this->actor);
        $this->assertSame($before, $player->fresh()->getAttributes());
    }

    public function test_facilitator_has_no_restore_control_and_cannot_forge_the_action(): void
    {
        $player = Player::factory()->create(['is_active' => false]);
        $staff = User::factory()->create(['role' => 'facilitator', 'is_active' => true]);
        Livewire::actingAs($staff)->test(PlayerManager::class)->set('status', 'archived')
            ->assertDontSeeHtml('wire:click="restore(')->call('restore', $player->id)->assertForbidden();
        $this->assertFalse($player->fresh()->is_active);
    }

    public function test_restore_rechecks_admin_permission_after_page_render(): void
    {
        $player = Player::factory()->create(['is_active' => false]);
        $page = Livewire::test(PlayerManager::class)->set('status', 'archived');
        $this->actor->update(['role' => 'facilitator']);
        $page->call('restore', $player->id)->assertForbidden();
        $this->assertFalse($player->fresh()->is_active);
    }

    public function test_restore_rechecks_staff_active_state(): void
    {
        $player = Player::factory()->create(['is_active' => false]);
        $page = Livewire::test(PlayerManager::class);
        $this->actor->update(['is_active' => false]);
        $page->call('restore', $player->id)->assertForbidden();
        $this->assertFalse($player->fresh()->is_active);
    }

    public function test_restore_does_not_resurrect_a_soft_deleted_player(): void
    {
        $player = Player::factory()->create(['is_active' => false]);
        $player->delete();
        Livewire::test(PlayerManager::class)->call('restore', $player->id)->assertNotFound();
        $this->assertSoftDeleted($player);
        $this->assertFalse(Player::withTrashed()->findOrFail($player->id)->is_active);
    }

    public function test_missing_player_restore_is_rejected_without_changing_other_players(): void
    {
        $player = Player::factory()->create(['is_active' => false]);
        Livewire::test(PlayerManager::class)->call('restore', $player->id + 1000)->assertNotFound();
        $this->assertFalse($player->fresh()->is_active);
        $this->assertSame(1, Player::count());
    }

    public function test_admin_only_gets_restore_for_archived_cards(): void
    {
        $archived = Player::factory()->create(['is_active' => false]);
        $active = Player::factory()->create(['is_active' => true]);
        Livewire::test(PlayerManager::class)->set('status', 'all')
            ->assertSeeHtml('wire:click="restore('.$archived->id.')"')
            ->assertDontSeeHtml('wire:click="restore('.$active->id.')"');
    }
}
