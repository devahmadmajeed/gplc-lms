<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeReceiptSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipts_students_search_returns_matches_for_roll_query(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = LawTestData::studentSectionA(1);

        $response = $this->getJson(route('fees.receipts.students', ['q' => 'A001']))
            ->assertOk()
            ->assertJsonFragment([
                'student_id' => $student->id,
                'full_name' => $student->full_name,
            ]);

        $row = collect($response->json())->firstWhere('student_id', $student->id);
        $this->assertIsArray($row);
        $this->assertArrayHasKey('outstanding', $row);
        $this->assertArrayHasKey('outstanding_display', $row);
    }

    public function test_receipts_students_search_requires_query_or_batch(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $this->getJson(route('fees.receipts.students'))
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_receipts_page_loads_without_loading_all_students(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $this->get(route('fees.receipts'))
            ->assertOk()
            ->assertDontSee('feeReceiptStudents', false);

        $student = LawTestData::studentSectionA(1);

        $this->get(route('fees.receipts', ['student_id' => $student->id]))
            ->assertOk()
            ->assertSee($student->full_name, false);
    }
}
