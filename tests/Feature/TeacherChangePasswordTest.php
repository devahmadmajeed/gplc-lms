<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PortalCredentials;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_change_password(): void
    {
        $user = User::factory()->teacher()->create();
        PortalCredentials::applyPassword($user, 'old-pass');
        $user->save();

        $this->actingAs($user)
            ->put(route('teacher.change-password.update'), [
                'current_password' => 'old-pass',
                'password' => 'new-pass-99',
            ])
            ->assertRedirect(route('teacher.change-password'));

        $user->refresh();
        $this->assertSame('new-pass-99', $user->portal_password);
    }

    public function test_student_cannot_access_teacher_change_password(): void
    {
        $user = User::factory()->student()->create();

        $this->actingAs($user)
            ->get(route('teacher.change-password'))
            ->assertRedirect();
    }
}
