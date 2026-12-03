<?php

namespace Tests\Feature;

use App\Livewire\PlayerManager;
use App\Livewire\SettingsManager;
use App\Models\Player;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DomainTestCase;

class ServerlessDeploymentTest extends DomainTestCase
{
    public function test_scheduler_cleans_only_expired_shared_temporary_uploads(): void
    {
        Storage::fake('shared-uploads');
        $disk = Storage::disk('shared-uploads');
        config(['services.scheduler.secret' => 'test-scheduler-secret', 'livewire.temporary_file_upload.disk' => 'shared-uploads']);
        foreach (['livewire-tmp/stale.png', 'livewire-tmp/recent.png', 'players/permanent.png'] as $path) {
            $disk->put($path, 'test bytes');
        }
        touch($disk->path('livewire-tmp/stale.png'), now()->subDays(2)->timestamp);
        touch($disk->path('players/permanent.png'), now()->subDays(2)->timestamp);
        Cache::flush();
        $this->withToken('test-scheduler-secret')->postJson('/internal/reconcile')->assertOk();
        $disk->assertMissing('livewire-tmp/stale.png');
        $disk->assertExists('livewire-tmp/recent.png');
        $disk->assertExists('players/permanent.png');
    }

    public function test_scheduler_rejects_missing_invalid_and_unconfigured_secrets(): void
    {
        config(['services.scheduler.secret' => 'test-scheduler-secret']);
        $this->postJson('/internal/reconcile')->assertUnauthorized();
        $this->withToken('incorrect')->postJson('/internal/reconcile')->assertUnauthorized();
        config(['services.scheduler.secret' => '']);
        $this->withToken('test-scheduler-secret')->postJson('/internal/reconcile')->assertServiceUnavailable();
    }

    public function test_scheduler_closes_overdue_sessions_without_a_staff_login(): void
    {
        $session = $this->sessionWithPlayers(4, 1);
        $this->travelTo($session->scheduled_end_at->copy()->addMinute());
        config(['services.scheduler.secret' => 'test-scheduler-secret']);
        auth()->logout();
        $this->withToken('test-scheduler-secret')->postJson('/internal/reconcile')->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('completed', $session->fresh()->status);
    }

    public function test_cloud_media_uses_the_selected_disk_and_signed_urls(): void
    {
        Storage::fake('cloud-media');
        config(['filesystems.media_disk' => 'cloud-media', 'filesystems.media_signed_urls' => true]);
        Storage::disk('cloud-media')->buildTemporaryUrlsUsing(fn ($path, $expires) => 'https://media.example.test/'.$path.'?signed=1');
        Livewire::test(PlayerManager::class)->set('fullName', 'Cloud player')
            ->set('photo', UploadedFile::fake()->image('photo.png', 100, 100))->call('save')->assertHasNoErrors();
        $player = Player::where('full_name', 'Cloud player')->firstOrFail();
        Storage::disk('cloud-media')->assertExists($player->profile_photo);
        $this->get('/players')->assertSee('https://media.example.test/'.$player->profile_photo.'?signed=1', false);
        Livewire::test(SettingsManager::class)->set('logo', UploadedFile::fake()->image('logo.png', 100, 100))->call('saveLogo')->assertHasNoErrors();
        $logo = Setting::where('key', 'logo')->value('value');
        Storage::disk('cloud-media')->assertExists($logo);
        $this->get('/')->assertSee('https://media.example.test/'.$logo.'?signed=1', false);
    }
}
