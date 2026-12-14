<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PortalCredentials;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class PortalPasswordVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_edit_shows_stored_portal_password_to_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $teacher = User::factory()->teacher()->create(['name' => 'Visible Teacher']);
        PortalCredentials::applyPassword($teacher, 'teach-pass-99');
        $teacher->save();

        $this->actingAs($admin)
            ->get(route('teachers.edit', $teacher))
            ->assertOk()
            ->assertSee('teach-pass-99', false)
            ->assertSee('Visible Teacher', false);
    }

    public function test_student_profile_shows_stored_portal_password_to_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $student = LawTestData::studentSectionA(1);

        $user = User::factory()->student()->create([
            'name' => $student->full_name,
            'email' => 'portal-vis@test.test',
        ]);
        PortalCredentials::applyPassword($user, 'student-pass-88');
        $user->save();
        $student->update(['user_id' => $user->id]);

        $this->actingAs($admin)
            ->get(route('students.show', $student))
            ->assertOk()
            ->assertSee('student-pass-88', false);
    }
}
