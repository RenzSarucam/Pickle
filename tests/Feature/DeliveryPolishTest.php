<?php

namespace Tests\Feature;

use App\Livewire\PlayerManager;
use App\Livewire\QueuePage;
use App\Models\Player;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DomainTestCase;

class DeliveryPolishTest extends DomainTestCase
{
    public function test_rejected_photo_edits_do_not_leave_public_files(): void
    {
        Storage::fake('public');
        $player = Player::create(['full_name' => 'Original player', 'skill_rating' => 3]);
        $facilitator = User::factory()->create(['role' => 'facilitator', 'is_active' => true]);
        Livewire::actingAs($facilitator)->test(PlayerManager::class)
            ->set('editingId', $player->id)->set('fullName', 'Unauthorized edit')
            ->set('photo', UploadedFile::fake()->image('photo.png', 100, 100))->call('save')->assertForbidden();
        $this->assertCount(0, Storage::disk('public')->allFiles('players'));
    }

    public function test_invalid_player_registration_cleans_up_its_uploaded_photo(): void
    {
        Storage::fake('public');
        Livewire::test(PlayerManager::class)->set('fullName', '')
            ->set('photo', UploadedFile::fake()->image('photo.png', 100, 100))->call('save')->assertHasErrors('full_name');
        $this->assertCount(0, Storage::disk('public')->allFiles('players'));
    }

    public function test_standalone_queue_follows_a_session_started_after_page_mount(): void
    {
        $page = Livewire::test(QueuePage::class)->assertSee('No live session.');
        $this->sessionWithPlayers(1, 1);
        $page->call('$refresh')->assertSee('Player 1');
    }
}
