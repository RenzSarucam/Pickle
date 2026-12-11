<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AppRelease;
use Tests\Support\DomainTestCase;

class ReleaseUpdateTest extends DomainTestCase
{
    private string $releasePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->releasePath = base_path('.runtime/release-test-'.bin2hex(random_bytes(8)).'.json');
    }

    protected function tearDown(): void
    {
        if (is_file($this->releasePath)) {
            unlink($this->releasePath);
        }
        parent::tearDown();
    }

    public function test_release_endpoint_reads_the_current_deployment_and_prevents_caching(): void
    {
        $this->app->instance(AppRelease::class, new AppRelease($this->releasePath));
        file_put_contents($this->releasePath, json_encode(['version' => str_repeat('a', 32)]));
        $response = $this->getJson('/app/release')->assertOk()->assertExactJson(['version' => str_repeat('a', 32)]);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('no-store', $response->headers->get('Vercel-CDN-Cache-Control'));
        file_put_contents($this->releasePath, json_encode(['version' => str_repeat('b', 32)]));
        $this->getJson('/app/release')->assertOk()->assertExactJson(['version' => str_repeat('b', 32)]);
        $this->get('/')->assertOk()->assertSee('name="pickle-release" content="'.str_repeat('b', 32).'"', false);
    }

    public function test_only_current_active_staff_can_poll_and_guests_do_not_receive_the_banner(): void
    {
        $this->actor->update(['role' => 'facilitator']);
        $this->getJson('/app/release')->assertOk();
        User::whereKey($this->actor->id)->update(['is_active' => false]);
        $this->getJson('/app/release')->assertForbidden();
        $this->post('/logout')->assertRedirect('/login');
        $this->getJson('/app/release')->assertUnauthorized();
        $this->get('/login')->assertOk()->assertDontSee('id="app-update-banner"', false);
    }

    public function test_missing_or_invalid_build_metadata_does_not_announce_an_update(): void
    {
        $this->app->instance(AppRelease::class, new AppRelease($this->releasePath));
        $this->getJson('/app/release')->assertOk()->assertExactJson(['version' => null]);
        foreach (['broken json', '{"version":"untrusted value"}', '{"version":123}'] as $contents) {
            file_put_contents($this->releasePath, $contents);
            $this->getJson('/app/release')->assertOk()->assertExactJson(['version' => null]);
        }
    }
}
