<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeBalanceSheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_balance_sheet_filters_totals_by_section(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batchA = LawTestData::batchLlb2SectionA();
        $batchB = LawTestData::batchLlb1SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batchA->id,
            'roll_no' => 'BS-A',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-BSA',
            'full_name' => 'Balance Sheet A',
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '30000',
            'fund_rows' => [['label' => 'Library fund', 'amount' => '500']],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $this->post(route('students.store'), [
            'batch_id' => $batchB->id,
            'roll_no' => 'BS-B',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-BSB',
            'full_name' => 'Balance Sheet B',
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '30000',
            'fund_rows' => [['label' => 'Library fund', 'amount' => '500']],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $studentA = Student::query()->where('full_name', 'Balance Sheet A')->firstOrFail();
        $studentB = Student::query()->where('full_name', 'Balance Sheet B')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batchA->id,
            'student_id' => $studentA->id,
            'tuition_total' => '5000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batchB->id,
            'student_id' => $studentB->id,
            'tuition_total' => '9000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $allCharges = (float) FeeCharge::query()->sum('amount');

        $this->get(route('fees.balance-sheet', [
            'batch_id' => $batchA->id,
            'from' => '2020-01-01',
            'to' => now()->addYear()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Total charges (filtered)', false)
            ->assertSee($batchA->displayLabel(), false);

        $filteredCharges = (float) FeeCharge::query()
            ->where(function ($q) use ($batchA): void {
                $q->where('batch_id', $batchA->id)
                    ->orWhereHas('enrollment', fn ($e) => $e->where('batch_id', $batchA->id));
            })
            ->sum('amount');

        $this->assertGreaterThan(0, $filteredCharges);
        $this->assertGreaterThan($filteredCharges, $allCharges);
    }
}
