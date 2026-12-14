<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class PortalLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_student_login(): void
    {
        $this->get('/')
            ->assertRedirect(route('login.student'));
    }

    public function test_teacher_login_screen_loads(): void
    {
        $this->get(route('login.teacher'))
            ->assertOk()
            ->assertSee('Sign in', false)
            ->assertDontSee('Student login', false)
            ->assertDontSee('Teacher login', false);
    }

    public function test_student_login_screen_loads(): void
    {
        $this->get(route('login.student'))
            ->assertOk()
            ->assertSee('Sign in', false)
            ->assertSee('Roll number', false)
            ->assertSee('Required prefix', false)
            ->assertDontSee('Student login', false)
            ->assertDontSee('Teacher login', false);
    }

    public function test_teacher_can_sign_in_via_teacher_login_only(): void
    {
        $user = User::factory()->teacher()->create([
            'name' => 'Teacher Login Test',
            'email' => 't@test.test',
            'password' => 'secret123',
        ]);

        $this->post(route('login.teacher.store'), [
            'name' => 'Teacher Login Test',
            'password' => 'secret123',
        ])
            ->assertRedirect(route('teacher.dashboard'));

        $this->assertAuthenticatedAs($user, 'teacher');
    }

    public function test_teacher_rejected_on_admin_login(): void
    {
        User::factory()->teacher()->create([
            'name' => 'Teacher Login Test',
            'email' => 't@test.test',
            'password' => 'secret123',
        ]);

        $this->post(route('login.store'), [
            'name' => 'Teacher Login Test',
            'password' => 'secret123',
        ])
            ->assertSessionHasErrors('name');

        $this->assertGuest('admin');
    }

    public function test_student_can_sign_in_via_student_login_with_roll_number(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $user = User::factory()->student()->create([
            'email' => 'sara@example.test',
            'password' => 'secret123',
            'name' => $student->full_name,
        ]);
        $student->update(['user_id' => $user->id]);

        $this->post(route('login.student.store'), [
            'roll_no' => 'PLC-A001',
            'password' => 'secret123',
        ])
            ->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($user, 'student');
    }

    public function test_student_login_requires_roll_prefix(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $user = User::factory()->student()->create([
            'email' => 'sara@example.test',
            'password' => 'secret123',
            'name' => $student->full_name,
        ]);
        $student->update(['user_id' => $user->id]);

        $this->post(route('login.student.store'), [
            'roll_no' => 'A001',
            'password' => 'secret123',
        ])
            ->assertSessionHasErrors('roll_no');

        $this->assertGuest('student');
    }

    public function test_student_can_sign_in_when_batch_is_marked_inactive(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $user = User::factory()->student()->create([
            'email' => 'sara@example.test',
            'password' => 'secret123',
            'name' => $student->full_name,
        ]);
        $student->update(['user_id' => $user->id]);

        $enrollment = $student->fresh()->currentEnrollment;
        $this->assertNotNull($enrollment);
        $enrollment->batch->update(['is_active' => false]);

        $this->post(route('login.student.store'), [
            'roll_no' => 'PLC-A001',
            'password' => 'secret123',
        ])
            ->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($user, 'student');
    }

    public function test_student_can_sign_in_with_plc_roll_prefix(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $user = User::factory()->student()->create([
            'email' => 'sara@example.test',
            'password' => 'secret123',
            'name' => $student->full_name,
        ]);
        $student->update(['user_id' => $user->id]);

        $this->post(route('login.student.store'), [
            'roll_no' => 'PLC-A001',
            'password' => 'secret123',
        ])
            ->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($user, 'student');
    }

    public function test_guest_trying_student_dashboard_redirects_to_student_login(): void
    {
        $this->get(route('student.dashboard'))
            ->assertRedirect(route('login.student'));
    }

    public function test_guest_trying_teacher_dashboard_redirects_to_teacher_login(): void
    {
        $this->get(route('teacher.dashboard'))
            ->assertRedirect(route('login.teacher'));
    }

    public function test_all_three_portals_can_be_authenticated_in_same_session(): void
    {
        $admin = User::factory()->create([
            'name' => 'Portal Admin',
            'password' => 'secret123',
        ]);
        $teacher = User::factory()->teacher()->create([
            'name' => 'Portal Teacher',
            'password' => 'secret123',
        ]);

        $this->post(route('login.store'), [
            'name' => 'Portal Admin',
            'password' => 'secret123',
        ])->assertRedirect(route('dashboard'));

        $this->post(route('login.teacher.store'), [
            'name' => 'Portal Teacher',
            'password' => 'secret123',
        ])->assertRedirect(route('teacher.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertAuthenticatedAs($teacher, 'teacher');
    }

    public function test_teacher_login_redirects_to_teacher_dashboard_not_student_after_visiting_home(): void
    {
        $user = User::factory()->teacher()->create([
            'name' => 'Teacher Redirect Test',
            'password' => 'secret123',
        ]);

        $this->get('/')->assertRedirect(route('login.student'));
        $this->get(route('login.teacher'))->assertOk();

        $this->post(route('login.teacher.store'), [
            'name' => 'Teacher Redirect Test',
            'password' => 'secret123',
        ])
            ->assertRedirect(route('teacher.dashboard'));

        $this->assertAuthenticatedAs($user, 'teacher');
    }

    public function test_teacher_dashboard_renders_without_institute_row(): void
    {
        $user = User::factory()->teacher()->create();
        $this->assertSame('teacher', $user->fresh()->role);

        $response = $this->actingAs($user)->get(route('teacher.dashboard'));
        $response->assertOk();
    }

    public function test_teacher_profile_page_renders_when_authenticated(): void
    {
        $user = User::factory()->teacher()->create(['name' => 'Profile Test Teacher']);

        $this->actingAs($user)
            ->get(route('teacher.profile'))
            ->assertOk()
            ->assertSee('Profile Test Teacher', false)
            ->assertSee('My profile', false);
    }
}
