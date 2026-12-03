<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_login_and_logout(): void
    {
        foreach (['admin', 'facilitator'] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
            $this->assertAuthenticatedAs($user);
            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_guests_inactive_and_invalid_credentials_are_rejected(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
        $user = User::factory()->create(['is_active' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_staff_lose_existing_access(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $this->actingAs($user)->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_json_sign_in_returns_intended_destination_and_regenerates_session(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->withSession(['url.intended' => '/players']);
        $oldSessionId = session()->getId();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->assertExactJson(['redirect' => url('/players')]);
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_json_sign_in_rejects_credentials_and_throttles_repeated_attempts(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', ['email' => $user->email, 'password' => 'incorrect'])
                ->assertUnprocessable()->assertJsonValidationErrors('email');
        }
        $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertStatus(429)->assertJsonValidationErrors('email');
        $this->assertGuest();
    }
}
