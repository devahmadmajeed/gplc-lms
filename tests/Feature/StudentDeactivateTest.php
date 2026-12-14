<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentDeactivateTest extends TestCase
{
    use RefreshDatabase;

    public function test_deactivate_marks_student_inactive_and_closes_enrollment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);

        $this->assertTrue($student->is_active);
        $this->assertNotNull($student->currentEnrollment);

        $response = $this->actingAs($user)->post(route('students.deactivate', $student));

        $response->assertRedirect(route('students.show', $student));
        $student->refresh();
        $this->assertFalse($student->is_active);
        $this->assertNull($student->currentEnrollment);

        $this->assertTrue(
            $student->enrollments()->where('status', 'withdrawn')->whereNotNull('left_on')->exists()
        );
    }

    public function test_activate_sets_student_active_again(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);

        $this->actingAs($user)->post(route('students.deactivate', $student));
        $student->refresh();
        $this->assertFalse($student->is_active);

        $response = $this->actingAs($user)->post(route('students.activate', $student));

        $response->assertRedirect(route('students.show', $student));
        $student->refresh();
        $this->assertTrue($student->is_active);
    }
}
