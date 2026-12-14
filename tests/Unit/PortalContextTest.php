<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\PortalContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PortalContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_guard_on_admin_route_ignores_student_session(): void
    {
        $admin = User::factory()->create();
        $student = User::factory()->student()->create();

        Auth::guard('admin')->login($admin);
        Auth::guard('student')->login($student);

        $request = $this->requestNamed('dashboard');

        $this->assertSame('admin', PortalContext::activeGuard($request));
    }

    public function test_active_guard_on_teacher_route_ignores_student_session(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        Auth::guard('teacher')->login($teacher);
        Auth::guard('student')->login($student);

        $request = $this->requestNamed('teacher.dashboard');

        $this->assertSame('teacher', PortalContext::activeGuard($request));
    }

    public function test_teacher_dashboard_stays_teacher_when_student_is_also_logged_in(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($teacher, 'teacher');
        Auth::guard('student')->login($student);

        $this->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('Teacher', false)
            ->assertDontSee('Student portal', false);
    }

    public function test_teacher_assignments_route_stays_teacher_when_admin_is_also_logged_in(): void
    {
        $admin = User::factory()->create();
        $teacher = User::factory()->teacher()->create();

        Auth::guard('admin')->login($admin);
        Auth::guard('teacher')->login($teacher);

        $request = $this->requestNamed('teacher.assignments.index');

        $this->assertSame('teacher', PortalContext::activeGuard($request));
    }

    public function test_admin_assignments_route_stays_admin_when_teacher_is_also_logged_in(): void
    {
        $admin = User::factory()->create();
        $teacher = User::factory()->teacher()->create();

        Auth::guard('admin')->login($admin);
        Auth::guard('teacher')->login($teacher);

        $request = $this->requestNamed('assignments.index');

        $this->assertSame('admin', PortalContext::activeGuard($request));
    }

    public function test_staff_route_prefix_is_teacher_on_teacher_routes(): void
    {
        $request = $this->requestNamed('teacher.assignments.index');

        $this->assertSame('teacher.', PortalContext::staffRoutePrefix($request));
    }

    public function test_login_page_does_not_crash_when_portal_guards_are_missing_from_config(): void
    {
        config(['auth.guards' => ['web' => config('auth.guards.web') ?? [
            'driver' => 'session',
            'provider' => 'users',
        ]]]);

        $this->get(route('login'))
            ->assertOk();

        $this->assertFalse(PortalContext::anyAuthenticated());
    }

    private function requestNamed(string $name, array $sessionValues = []): Request
    {
        $request = Request::create('/test', 'GET');
        $session = app('session')->driver();
        if (! $session->isStarted()) {
            $session->start();
        }
        foreach ($sessionValues as $key => $value) {
            $session->put($key, $value);
        }
        $request->setLaravelSession($session);
        $route = new Route('GET', '/test', []);
        $route->name($name);
        $request->setRouteResolver(static fn () => $route);

        return $request;
    }
}
