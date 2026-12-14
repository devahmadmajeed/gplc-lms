<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_requires_staff(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->get(route('profile.edit'))
            ->assertRedirect(route('teacher.dashboard'));
    }

    public function test_assistant_can_open_profile(): void
    {
        $assistant = User::factory()->assistant()->create(['name' => 'Desk Assistant']);

        $this->actingAs($assistant)
            ->get(route('profile.edit'))
            ->assertOk();
    }

    public function test_profile_page_renders_for_admin(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'name' => 'Site Admin',
        ]);

        $this->actingAs($admin)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('My profile', false)
            ->assertSee('admin@example.test', false);
    }

    public function test_admin_can_update_profile_and_password(): void
    {
        $admin = User::factory()->create([
            'email' => 'old@example.test',
            'password' => Hash::make('old-secret-8'),
        ]);

        $this->actingAs($admin)
            ->put(route('profile.update'), [
                'name' => 'Updated Name',
                'email' => 'new@example.test',
                'password' => 'new-secret-9',
            ])
            ->assertRedirect(route('profile.edit'));

        $admin->refresh();
        $this->assertSame('Updated Name', $admin->name);
        $this->assertSame('new@example.test', $admin->email);
        $this->assertTrue(Hash::check('new-secret-9', $admin->password));
    }

    public function test_admin_can_clear_optional_email_on_profile(): void
    {
        $admin = User::factory()->create([
            'email' => 'keep@example.test',
            'password' => Hash::make('old-secret-8'),
        ]);

        $this->actingAs($admin)
            ->put(route('profile.update'), [
                'name' => $admin->name,
                'email' => '',
                'password' => '',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertNull($admin->fresh()->email);
    }
}
