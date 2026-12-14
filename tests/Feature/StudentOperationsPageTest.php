<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentOperationsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_operations_page_loads_for_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('students.operations'))
            ->assertOk()
            ->assertSee('Student workspace')
            ->assertSee('Find student');
    }

    public function test_operations_page_shows_student_hub(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);

        $this->actingAs($admin)
            ->get(route('students.operations', ['student_id' => $student->id]))
            ->assertOk()
            ->assertSee($student->full_name)
            ->assertSee('Quick actions')
            ->assertSee('Package details');
    }

    public function test_operations_search_returns_matching_students(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);

        $response = $this->actingAs($admin)
            ->getJson(route('students.operations.search', ['q' => $student->full_name]));

        $response->assertOk();
        $response->assertJsonFragment([
            'student_id' => $student->id,
            'full_name' => $student->full_name,
        ]);
    }
}
