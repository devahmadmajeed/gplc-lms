<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentBulkSemesterTransferTuitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_transfer_keeps_prior_semester_ledger_and_seeds_tuition_on_new_enrollment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $fromBatch = LawTestData::batchLlb1SectionA();
        $sem2Template = LawTestData::batchLlb2SectionA();

        $toBatch = Batch::query()->create([
            'institute_id' => $fromBatch->institute_id,
            'academic_level_id' => $sem2Template->academic_level_id,
            'academic_year_id' => $sem2Template->academic_year_id,
            'name' => 'Transfer tuition target '.uniqid(),
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('students.store'), [
            'batch_id' => $fromBatch->id,
            'roll_no' => 'TU-'.substr(uniqid('', true), -6),
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-TU-'.uniqid(),
            'full_name' => 'Bulk Tuition Transfer Student',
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

        $student = Student::query()->where('full_name', 'Bulk Tuition Transfer Student')->firstOrFail();

        $fromEnrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $fromBatch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();

        $this->actingAs($user)->post(route('fees.generate.store'), [
            'batch_id' => $fromBatch->id,
            'student_id' => $student->id,
            'tuition_total' => '30000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $chargesOnSem1Before = FeeCharge::query()->where('enrollment_id', $fromEnrollment->id)->count();
        $this->assertGreaterThan(0, $chargesOnSem1Before);

        $this->actingAs($user)->post(route('students.bulk-semester-transfer.store'), [
            'from_batch_id' => $fromBatch->id,
            'to_batch_id' => $toBatch->id,
            'effective_on' => '2026-02-01',
            'preserve_roll_numbers' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $fromEnrollment->refresh();
        $this->assertSame('transferred', (string) $fromEnrollment->status);

        $this->assertSame(
            $chargesOnSem1Before,
            FeeCharge::query()->where('enrollment_id', $fromEnrollment->id)->count(),
            'Prior semester charges must remain on the old enrollment.'
        );

        $toEnrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $toBatch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();

        $newTuition = FeeCharge::query()
            ->where('enrollment_id', $toEnrollment->id)
            ->where('source', 'semester_installment')
            ->where('meta->semester_transfer_fee', true)
            ->get();

        $this->assertCount(3, $newTuition, 'New semester should get three tuition installment lines.');

        $this->assertEquals($toBatch->id, $student->fresh()->currentEnrollment->batch_id);
    }

    public function test_bulk_transfer_seeds_discount_from_previous_semester_not_admission_snapshot(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $fromBatch = LawTestData::batchLlb1SectionA();
        $sem2Template = LawTestData::batchLlb2SectionA();

        $toBatch = Batch::query()->create([
            'institute_id' => $fromBatch->institute_id,
            'academic_level_id' => $sem2Template->academic_level_id,
            'academic_year_id' => $sem2Template->academic_year_id,
            'name' => 'Transfer discount target '.uniqid(),
            'is_active' => true,
        ]);

        // Admission snapshot = 50% of 30,000
        $this->actingAs($user)->post(route('students.store'), [
            'batch_id' => $fromBatch->id,
            'roll_no' => 'TD-'.substr(uniqid('', true), -6),
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-TD-'.uniqid(),
            'full_name' => 'Prior Semester Discount Transfer Student',
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'tuition_preview' => '30000',
            'concession_preview' => '15000',
            'final_fee_preview' => '15000',
            'fund_rows' => [],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Prior Semester Discount Transfer Student')->firstOrFail();

        $fromEnrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $fromBatch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();

        // Previous semester posted at 70% discount (different from admission 50%)
        $this->actingAs($user)->post(route('fees.generate.store'), [
            'batch_id' => $fromBatch->id,
            'student_id' => $student->id,
            'tuition_total' => '30000',
            'discount_amount' => '21000',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($user)->post(route('students.bulk-semester-transfer.store'), [
            'from_batch_id' => $fromBatch->id,
            'to_batch_id' => $toBatch->id,
            'effective_on' => '2026-02-01',
            'preserve_roll_numbers' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $toEnrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $toBatch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();

        $seeded = FeeCharge::query()
            ->where('enrollment_id', $toEnrollment->id)
            ->where('source', 'semester_installment')
            ->where('meta->semester_transfer_fee', true)
            ->get();

        $this->assertCount(3, $seeded);
        $meta = is_array($seeded->first()?->meta) ? $seeded->first()->meta : [];
        $this->assertSame(3000000, (int) ($meta['semester_fee_gross_cents'] ?? 0));
        $this->assertSame(2100000, (int) ($meta['semester_fee_discount_cents'] ?? 0), 'Discount must follow previous semester (70%), not admission (50%).');
        $this->assertSame(900000, (int) ($meta['semester_fee_final_cents'] ?? 0));
        $this->assertEquals(9000.0, (float) $seeded->sum(fn (FeeCharge $c) => (float) $c->amount));
    }

    public function test_second_to_third_semester_uses_second_semester_discount_not_first(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $sem1Batch = LawTestData::batchLlb1SectionA();
        $sem2Template = LawTestData::batchLlb2SectionA();
        $sem2Batch = Batch::query()->create([
            'institute_id' => $sem1Batch->institute_id,
            'academic_level_id' => $sem2Template->academic_level_id,
            'academic_year_id' => $sem2Template->academic_year_id,
            'name' => 'Hop Sem2 '.uniqid(),
            'is_active' => true,
        ]);
        $sem3Batch = Batch::query()->create([
            'institute_id' => $sem1Batch->institute_id,
            'academic_level_id' => $sem2Template->academic_level_id,
            'academic_year_id' => $sem2Template->academic_year_id,
            'name' => 'Hop Sem3 '.uniqid(),
            'is_active' => true,
        ]);

        // Admission / Sem 1 = 30% of 100,000
        $this->actingAs($user)->post(route('students.store'), [
            'batch_id' => $sem1Batch->id,
            'roll_no' => 'HOP-'.substr(uniqid('', true), -6),
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-HOP-'.uniqid(),
            'full_name' => 'Hop Discount Transfer Student',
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

        $student = Student::query()->where('full_name', 'Hop Discount Transfer Student')->firstOrFail();

        $this->actingAs($user)->post(route('fees.generate.store'), [
            'batch_id' => $sem1Batch->id,
            'student_id' => $student->id,
            'tuition_total' => '100000',
            'discount_amount' => '30000',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Promote Sem1 → Sem2 (seeds Sem2 from Sem1 = 30%)
        $this->actingAs($user)->post(route('students.bulk-semester-transfer.store'), [
            'from_batch_id' => $sem1Batch->id,
            'to_batch_id' => $sem2Batch->id,
            'effective_on' => '2026-02-01',
            'preserve_roll_numbers' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $sem2Enrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $sem2Batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();

        // Change Sem2 ledger to 50% (this is what Sem3 must follow)
        $this->actingAs($user)->post(route('fees.revise-discount.store'), [
            'student_id' => $student->id,
            'batch_id' => $sem2Batch->id,
            'discount_mode' => 'percentage',
            'discount_value' => '50',
            'reason' => 'Sem2 scholarship 50%',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertNotNull($sem2Enrollment->fresh());

        // Leave admission snapshot intentionally at Sem1 30% to prove we do not use it
        $student->forceFill([
            'admission_tuition_total' => 100000,
            'admission_concession_amount' => 30000,
            'admission_final_fee' => 70000,
        ])->save();

        $this->actingAs($user)->post(route('students.bulk-semester-transfer.store'), [
            'from_batch_id' => $sem2Batch->id,
            'to_batch_id' => $sem3Batch->id,
            'effective_on' => '2026-08-01',
            'preserve_roll_numbers' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $sem3Enrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $sem3Batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();

        $seeded = FeeCharge::query()
            ->where('enrollment_id', $sem3Enrollment->id)
            ->where('source', 'semester_installment')
            ->where('meta->semester_transfer_fee', true)
            ->get();

        $this->assertCount(3, $seeded);
        $meta = is_array($seeded->first()?->meta) ? $seeded->first()->meta : [];
        $this->assertSame(10000000, (int) ($meta['semester_fee_gross_cents'] ?? 0));
        $this->assertSame(5000000, (int) ($meta['semester_fee_discount_cents'] ?? 0), 'Sem3 must use Sem2 50% discount, not Sem1/admission 30%.');
        $this->assertSame(5000000, (int) ($meta['semester_fee_final_cents'] ?? 0));
        $this->assertEquals(50000.0, (float) $seeded->sum(fn (FeeCharge $c) => (float) $c->amount));

        $student->refresh();
        $this->assertEquals(50000.0, (float) $student->admission_final_fee, 'Admission snapshot should sync to previous semester package.');
    }
}
