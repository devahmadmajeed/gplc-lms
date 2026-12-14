<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_loads_for_guests(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Sign in', false);
        $response->assertSee('Teacher login', false);
        $response->assertSee('Student login', false);
    }

    public function test_valid_credentials_redirect_to_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@test.test',
            'password' => 'secret123',
        ]);

        $response = $this->post(route('login.store'), [
            'name' => $user->name,
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user, 'admin');
    }

    public function test_dashboard_requires_authentication(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }
}
