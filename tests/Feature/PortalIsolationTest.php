<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PortalIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_assignments_stay_teacher_when_admin_is_also_logged_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $teacher = User::factory()->teacher()->create(['name' => 'Portal Teacher']);

        Auth::guard('admin')->login($admin);
        Auth::guard('teacher')->login($teacher);

        $this->get(route('teacher.assignments.index'))
            ->assertOk()
            ->assertSee('All assignments', false)
            ->assertSee('teacher/assignments', false);
    }

    public function test_teacher_on_admin_assignments_url_is_redirected_to_teacher_namespace(): void
    {
        $this->seed(DatabaseSeeder::class);

        $teacher = User::factory()->teacher()->create(['name' => 'Namespace Teacher']);

        $this->actingAs($teacher, 'teacher')
            ->get(route('assignments.index'))
            ->assertRedirect(route('teacher.assignments.index'));
    }

    public function test_admin_on_teacher_assignments_url_is_redirected_to_admin_namespace(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->get(route('teacher.assignments.index'))
            ->assertRedirect(route('assignments.index'));
    }

    public function test_student_assignments_stay_student_when_admin_is_logged_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $student = User::factory()->student()->create();

        Auth::guard('admin')->login($admin);
        Auth::guard('student')->login($student);

        $this->get(route('student.assignments'))
            ->assertOk()
            ->assertSee('Assignments', false)
            ->assertDontSee('All assignments', false);
    }

    public function test_guest_on_admin_route_goes_to_admin_login_not_student_portal(): void
    {
        $this->seed(DatabaseSeeder::class);

        $student = User::factory()->student()->create();
        Auth::guard('student')->login($student);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_pages_send_no_store_cache_headers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin, 'admin')->get(route('dashboard'));

        $response->assertOk();
        $this->assertTrue(str_contains((string) $response->headers->get('Cache-Control'), 'no-store'));
    }

    public function test_logout_response_is_not_cacheable(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin, 'admin')->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertTrue(str_contains((string) $response->headers->get('Cache-Control'), 'no-store'));
    }
}
