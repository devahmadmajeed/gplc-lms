<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PortalCredentials;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_assistant_with_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Main Admin']);

        $this->actingAs($admin)
            ->post(route('settings.users.store'), [
                'name' => 'Fee Desk Assistant',
                'email' => '',
                'role' => 'assistant',
                'password' => 'assist-pass-1',
                'permissions' => ['students', 'fees'],
            ])
            ->assertRedirect();

        $assistant = User::query()->where('name', 'Fee Desk Assistant')->firstOrFail();
        $this->assertSame('assistant', $assistant->role);
        $this->assertNull($assistant->email);
        $this->assertSame(['students', 'fees'], $assistant->permissions);
        $this->assertSame('assist-pass-1', $assistant->portal_password);
    }

    public function test_assistant_cannot_manage_staff_users(): void
    {
        $assistant = User::factory()->assistant()->create();

        $this->actingAs($assistant)
            ->get(route('settings.users.index'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_assistant_without_fees_permission_cannot_open_receipts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $assistant = User::factory()->assistant()->create([
            'name' => 'Students Only Assistant',
            'permissions' => ['students'],
        ]);
        PortalCredentials::applyPassword($assistant, 'assist-pass-2');
        $assistant->save();

        $this->actingAs($assistant)
            ->get(route('fees.receipts'))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($assistant)
            ->get(route('students.index'))
            ->assertOk();
    }

    public function test_assistant_can_sign_in_with_name(): void
    {
        $assistant = User::factory()->assistant()->create([
            'name' => 'Portal Assistant',
        ]);
        PortalCredentials::applyPassword($assistant, 'assist-pass-3');
        $assistant->save();

        $this->post(route('login.store'), [
            'name' => 'Portal Assistant',
            'password' => 'assist-pass-3',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($assistant);
    }
}
