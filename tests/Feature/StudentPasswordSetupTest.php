<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PortalCredentials;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentPasswordSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_roll_number_password_blocks_the_lms_until_date_of_birth_matches(): void
    {
        $user = $this->studentWithPassword('A001', '2010-04-15');

        $this->actingAs($user)
            ->get(route('student.dashboard'))
            ->assertRedirect(route('student.password-setup'));

        $this->actingAs($user)
            ->get(route('student.courses'))
            ->assertRedirect(route('student.password-setup'));

        $this->actingAs($user)
            ->get(route('student.password-setup'))
            ->assertOk()
            ->assertSee('Your Date of Birth', false)
            ->assertSee('Change your password and continue.', false)
            ->assertDontSee('Dashboard', false);

        $this->actingAs($user)
            ->put(route('student.password-setup.update'), [
                'date_of_birth' => '2010-01-01',
                'password' => 'new-pass-99',
                'password_confirmation' => 'new-pass-99',
            ])
            ->assertSessionHasErrors('date_of_birth');

        $this->assertSame('A001', $user->fresh()->portal_password);

        $this->actingAs($user)
            ->put(route('student.password-setup.update'), [
                'date_of_birth' => '2010-04-15',
                'password' => 'A001',
                'password_confirmation' => 'A001',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->put(route('student.password-setup.update'), [
                'date_of_birth' => '15/04/2010',
                'password' => 'new-pass-99',
                'password_confirmation' => 'new-pass-99',
            ])
            ->assertRedirect(route('student.dashboard'));

        $user->refresh();
        $this->assertSame('new-pass-99', $user->portal_password);

        $this->actingAs($user)
            ->get(route('student.dashboard'))
            ->assertOk();
    }

    public function test_login_with_roll_password_opens_password_setup(): void
    {
        $user = $this->studentWithPassword('A001', '2010-04-15');

        $this->post(route('login.student.store'), [
            'roll_no' => 'PLC-A001',
            'password' => 'A001',
        ])
            ->assertRedirect(route('student.password-setup'));

        $this->assertAuthenticatedAs($user, 'student');
    }

    public function test_prefixed_roll_password_also_requires_setup(): void
    {
        $user = $this->studentWithPassword('PLC-A001', '2010-04-15');

        $this->actingAs($user)
            ->get(route('student.dashboard'))
            ->assertRedirect(route('student.password-setup'));
    }

    public function test_missing_date_of_birth_cannot_be_bypassed(): void
    {
        $user = $this->studentWithPassword('A001', null);

        $this->actingAs($user)
            ->get(route('student.password-setup'))
            ->assertOk()
            ->assertSee('not on file', false)
            ->assertDontSee('Use a password that is not your roll number.', false);

        $this->actingAs($user)
            ->put(route('student.password-setup.update'), [
                'date_of_birth' => '2010-04-15',
                'password' => 'new-pass-99',
                'password_confirmation' => 'new-pass-99',
            ])
            ->assertSessionHasErrors('date_of_birth');

        $this->assertSame('A001', $user->fresh()->portal_password);
    }

    public function test_student_who_already_changed_password_can_use_the_lms(): void
    {
        $user = $this->studentWithPassword('secret123', '2010-04-15');

        $this->actingAs($user)
            ->get(route('student.dashboard'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('student.password-setup'))
            ->assertRedirect(route('student.dashboard'));
    }

    public function test_hashed_roll_password_without_portal_copy_still_requires_setup(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $student->update(['date_of_birth' => '2010-04-15']);

        $user = User::factory()->student()->create([
            'name' => $student->full_name,
            'email' => 'hash-only-roll@test.test',
            'password' => 'A001',
            'portal_password' => null,
        ]);
        $student->update(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('student.profile'))
            ->assertRedirect(route('student.password-setup'));
    }

    private function studentWithPassword(string $password, ?string $dateOfBirth): User
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $student->update(['date_of_birth' => $dateOfBirth]);

        $user = User::factory()->student()->create([
            'name' => $student->full_name,
            'email' => 'setup-'.md5($password.$dateOfBirth).'@test.test',
        ]);
        PortalCredentials::applyPassword($user, $password);
        $user->save();
        $student->update(['user_id' => $user->id]);

        return $user;
    }
}
