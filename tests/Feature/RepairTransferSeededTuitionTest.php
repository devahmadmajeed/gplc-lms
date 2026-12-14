<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use App\Services\RepairTransferSeededTuitionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class RepairTransferSeededTuitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_repair_aligns_wrong_seeded_discount_to_previous_semester(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $sem1 = LawTestData::batchLlb1SectionA();
        $sem2Template = LawTestData::batchLlb2SectionA();
        $sem2 = Batch::query()->create([
            'institute_id' => $sem1->institute_id,
            'academic_level_id' => $sem2Template->academic_level_id,
            'academic_year_id' => $sem2Template->academic_year_id,
            'name' => 'Repair Sem2 '.uniqid(),
            'is_active' => true,
        ]);
        $sem3 = Batch::query()->create([
            'institute_id' => $sem1->institute_id,
            'academic_level_id' => $sem2Template->academic_level_id,
            'academic_year_id' => $sem2Template->academic_year_id,
            'name' => 'Repair Sem3 '.uniqid(),
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('students.store'), [
            'batch_id' => $sem1->id,
            'roll_no' => 'RP-'.substr(uniqid('', true), -6),
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-RP-'.uniqid(),
            'full_name' => 'Repair Transfer Tuition Student',
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'tuition_preview' => '100000',
            'concession_preview' => '30000',
            'final_fee_preview' => '70000',
            'fund_rows' => [],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Repair Transfer Tuition Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $sem1->id,
            'student_id' => $student->id,
            'tuition_total' => '100000',
            'discount_amount' => '30000',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $this->post(route('students.bulk-semester-transfer.store'), [
            'from_batch_id' => $sem1->id,
            'to_batch_id' => $sem2->id,
            'effective_on' => '2026-02-01',
            'preserve_roll_numbers' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $sem2Enrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $sem2->id)
            ->where('status', 'active')
            ->firstOrFail();

        $this->post(route('fees.revise-discount.store'), [
            'student_id' => $student->id,
            'batch_id' => $sem2->id,
            'discount_mode' => 'percentage',
            'discount_value' => '50',
            'reason' => 'Sem2 50%',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post(route('students.bulk-semester-transfer.store'), [
            'from_batch_id' => $sem2->id,
            'to_batch_id' => $sem3->id,
            'effective_on' => '2026-08-01',
            'preserve_roll_numbers' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $sem3Enrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $sem3->id)
            ->where('status', 'active')
            ->firstOrFail();

        // Simulate the old bug: Sem3 still carries Sem1 30% package
        FeeCharge::query()
            ->where('enrollment_id', $sem3Enrollment->id)
            ->where('source', 'semester_installment')
            ->orderBy('id')
            ->get()
            ->each(function (FeeCharge $charge, int $idx): void {
                $amounts = [23334, 23333, 23333];
                $meta = is_array($charge->meta) ? $charge->meta : [];
                $meta['semester_fee_gross_cents'] = 10000000;
                $meta['semester_fee_discount_cents'] = 3000000;
                $meta['semester_fee_final_cents'] = 7000000;
                $charge->update([
                    'amount' => $amounts[$idx] ?? 23333,
                    'meta' => $meta,
                ]);
            });

        $result = app(RepairTransferSeededTuitionService::class)->repairBatch($sem3, false);
        $this->assertSame(1, $result['repaired']);

        $seeded = FeeCharge::query()
            ->where('enrollment_id', $sem3Enrollment->id)
            ->where('source', 'semester_installment')
            ->get();

        $meta = is_array($seeded->first()?->meta) ? $seeded->first()->meta : [];
        $this->assertSame(5000000, (int) ($meta['semester_fee_discount_cents'] ?? 0));
        $this->assertEqualsWithDelta(50000.0, (float) $seeded->sum(fn (FeeCharge $c) => (float) $c->amount), 1.0);
    }
}
