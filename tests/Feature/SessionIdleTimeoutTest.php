<?php

namespace Tests\Feature;

use App\Http\Middleware\EnforceIdleSessionTimeout;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SessionIdleTimeoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_session_ends_after_two_hours_idle(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin, 'admin');
        session([
            EnforceIdleSessionTimeout::SESSION_KEY => now()->subMinutes(121)->timestamp,
        ]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('session_expired', true)
            ->assertSessionHas('status');

        $this->assertFalse(Auth::guard('admin')->check());
    }

    public function test_active_session_is_not_expired_before_idle_limit(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin, 'admin');
        session([
            EnforceIdleSessionTimeout::SESSION_KEY => now()->subMinutes(30)->timestamp,
        ]);

        $this->get(route('dashboard'))
            ->assertOk();

        $this->assertTrue(Auth::guard('admin')->check());
    }

    public function test_teacher_idle_timeout_redirects_to_teacher_login(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher, 'teacher');
        session([
            EnforceIdleSessionTimeout::SESSION_KEY => now()->subMinutes(121)->timestamp,
        ]);

        $this->get(route('teacher.dashboard'))
            ->assertRedirect(route('login', ['portal' => 'teacher']))
            ->assertSessionHas('session_expired', true);
    }
}
