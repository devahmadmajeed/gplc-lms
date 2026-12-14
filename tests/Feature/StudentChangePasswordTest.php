<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PortalCredentials;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_password_change_sets_portal_password_when_it_was_missing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);

        $user = User::factory()->student()->create([
            'name' => $student->full_name,
            'email' => 'missing-portal@test.test',
            'password' => 'old-pass',
            'portal_password' => null,
        ]);
        $student->update(['user_id' => $user->id]);

        $this->actingAs($user)
            ->put(route('student.change-password.update'), [
                'current_password' => 'old-pass',
                'password' => 'fresh-pass',
            ])
            ->assertRedirect(route('student.change-password'));

        $this->assertSame('fresh-pass', $user->fresh()->portal_password);
    }

    public function test_student_password_change_updates_portal_password_visible_to_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $student = LawTestData::studentSectionA(1);

        $user = User::factory()->student()->create([
            'name' => $student->full_name,
            'email' => 'change-pass@test.test',
        ]);
        PortalCredentials::applyPassword($user, 'old-pass');
        $user->save();
        $student->update(['user_id' => $user->id]);

        $this->actingAs($user)
            ->put(route('student.change-password.update'), [
                'current_password' => 'old-pass',
                'password' => 'new-pass-42',
            ])
            ->assertRedirect(route('student.change-password'));

        $user->refresh();
        $this->assertSame('new-pass-42', $user->portal_password);

        $this->actingAs($admin)
            ->get(route('students.accounts.index'))
            ->assertOk()
            ->assertSee('new-pass-42', false);
    }
}
