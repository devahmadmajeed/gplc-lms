<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeUpdatePrefillTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_fee_prefill_returns_posted_tuition_summary(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'UPD-1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-UPD1',
            'full_name' => 'Update Prefill Student',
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
            'fund_rows' => [
                ['label' => 'Library fund', 'amount' => '500'],
            ],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Update Prefill Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '12000',
            'discount_amount' => '2000',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $this->getJson(route('fees.update.student-prefill', [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
        ]))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'gross_display' => '12,000',
                'discount_display' => '2,000',
                'final_display' => '10,000',
                'total_tuition_display' => '12,000',
                'remaining_tuition_display' => '10,000',
            ])
            ->assertJsonCount(3, 'installments');

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->where(function ($q): void {
                $q->whereNull('meta->admission_seed')
                    ->orWhere('meta->admission_seed', false);
            })
            ->orderBy('id')
            ->get();
        $this->assertCount(3, $charges);
        $charges[0]->update(['paid_amount' => $charges[0]->amount, 'status' => 'paid']);

        $this->getJson(route('fees.update.student-prefill', [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
        ]))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'total_tuition_display' => '12,000',
                'remaining_tuition_display' => '6,667',
            ]);
    }

    public function test_update_fee_percentage_uses_total_tuition_not_remaining(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'UPD-2',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-UPD2',
            'full_name' => 'Update Percent Student',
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
            'fund_rows' => [],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Update Percent Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '12000',
            'discount_amount' => '2000',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->where(function ($q): void {
                $q->whereNull('meta->admission_seed')
                    ->orWhere('meta->admission_seed', false);
            })
            ->orderBy('id')
            ->get();
        $charges[0]->update(['paid_amount' => $charges[0]->amount, 'status' => 'paid']);

        $this->post(route('fees.update.store'), [
            'academic_year_id' => $batch->academic_year_id,
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'discount_mode' => 'percentage',
            'discount_value' => '10',
            'reason' => 'Merit',
        ])->assertRedirect();

        $entry = FeeLedgerEntry::query()
            ->where('student_id', $student->id)
            ->where('entry_type', 'discount_adjustment')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(1200.0, (float) $entry->meta['applied_amount']);
        $this->assertSame(10.0, (float) $entry->meta['applied_percentage']);

        $semesterCharges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->where(function ($q): void {
                $q->whereNull('meta->admission_seed')
                    ->orWhere('meta->admission_seed', false);
            })
            ->get();

        $this->assertSame(8800.0, round((float) $semesterCharges->sum('amount'), 2));
    }

    public function test_update_fee_percentage_uses_gross_not_post_admission_final(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'UPD-3',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-UPD3',
            'full_name' => 'Gross Base Student',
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
            'fund_rows' => [],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Gross Base Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '95000',
            'discount_amount' => '9500',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $this->getJson(route('fees.update.student-prefill', [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
        ]))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'gross_display' => '95,000',
                'final_display' => '85,500',
                'total_tuition_display' => '95,000',
                'remaining_tuition_display' => '85,500',
            ]);

        $this->post(route('fees.update.store'), [
            'academic_year_id' => $batch->academic_year_id,
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'discount_mode' => 'percentage',
            'discount_value' => '10',
            'reason' => 'Additional concession',
        ])->assertRedirect();

        $entry = FeeLedgerEntry::query()
            ->where('student_id', $student->id)
            ->where('entry_type', 'discount_adjustment')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(9500.0, (float) $entry->meta['applied_amount']);
        $this->assertSame(10.0, (float) $entry->meta['applied_percentage']);
    }
}
