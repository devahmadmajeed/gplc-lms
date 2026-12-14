<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ChallanPrintService;
use App\Support\MoneyAmount;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeChallansTest extends TestCase
{
    use RefreshDatabase;

    public function test_challans_students_search_works_without_batch_when_query_present(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = LawTestData::studentSectionA(1);
        $batch = LawTestData::batchLlb1SectionA();

        $this->getJson(route('fees.challans.students', ['q' => 'A001']))
            ->assertOk()
            ->assertJsonFragment([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
            ]);

        $this->getJson(route('fees.challans.students'))
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_individual_challan_print_preserves_whole_rupee_amounts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = LawTestData::studentSectionA(1);
        $batch = LawTestData::batchLlb1SectionA();

        $response = $this->post(route('fees.challans.print-individual'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'registration_fee' => '15000',
            'tuition_fee' => '0',
            'college_fund' => '0',
            'pu_fee' => '0',
            'pakistan_bar_fee' => '0',
            'fine' => '0',
            'exam_fee' => '0',
            'due_on' => '2026-06-15',
        ]);

        $response->assertOk();
        $response->assertSee('15,000', false);
        $response->assertDontSee('14,999', false);
    }

    public function test_individual_lines_from_form_use_integer_rupees(): void
    {
        $service = new ChallanPrintService;
        $lines = $service->individualLinesFromForm([
            'registration_fee' => '15000',
            'tuition_fee' => 0,
            'college_fund' => 0,
            'pu_fee' => 0,
            'pakistan_bar_fee' => 0,
            'fine' => 0,
            'exam_fee' => 0,
        ]);

        $registration = collect($lines)->firstWhere('label', 'Registration Fee');
        $this->assertSame(15000, $registration['amount']);
        $this->assertSame('15,000', MoneyAmount::formatMoneyDisplay($registration['amount']));
        $this->assertSame(15000, $service->totalForLines($lines));
    }
}
