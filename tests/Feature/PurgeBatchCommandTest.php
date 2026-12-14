<?php

namespace Tests\Feature;

use App\Models\AcademicLevel;
use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\FeePayment;
use App\Models\FeePaymentAllocation;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PurgeBatchCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_purge_batch_by_match_removes_only_that_batch_and_orphan_student(): void
    {
        $this->seed(DatabaseSeeder::class);

        $template = Batch::query()->with('academicYear')->firstOrFail();
        $level = AcademicLevel::query()->create([
            'institute_id' => $template->institute_id,
            'name' => 'LLB Semester 2 Purge Test',
            'sort_order' => 999,
        ]);
        $badBatch = Batch::query()->create([
            'institute_id' => $template->institute_id,
            'academic_level_id' => $level->id,
            'academic_year_id' => $template->academic_year_id,
            'semester_term' => 'fall',
            'name' => 'Section A',
            'max_students' => 40,
            'is_active' => false,
        ]);

        $student = Student::query()->create([
            'institute_id' => $template->institute_id,
            'user_id' => null,
            'admission_no' => 'ADM-PURGE-1',
            'full_name' => 'Purge Only Student',
            'father_name' => 'Father',
            'email' => null,
            'gender' => 'unspecified',
            'student_mobile' => null,
            'parent_mobile' => null,
            'is_active' => true,
        ]);
        StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $badBatch->id,
            'roll_no' => 'P-1',
            'enrolled_on' => '2025-09-01',
            'left_on' => null,
            'status' => 'active',
        ]);

        FeeCharge::query()->create([
            'institute_id' => $template->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => StudentBatchEnrollment::query()->where('batch_id', $badBatch->id)->firstOrFail()->id,
            'batch_id' => $badBatch->id,
            'fee_package_id' => null,
            'fee_fund_id' => null,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – test',
            'due_on' => null,
            'amount' => '100.00',
            'paid_amount' => '0',
            'status' => 'open',
            'meta' => ['bulk_semester_fee' => true],
        ]);

        $goodBatchCount = Batch::query()->count();

        $exit = Artisan::call('lms:purge-batch', [
            '--year' => $template->academicYear->title,
            '--level' => 'LLB Semester 2 Purge Test',
            '--section' => 'Section A',
            '--delete-orphan-students' => true,
            '--force' => true,
            '--no-interaction' => true,
        ]);

        $this->assertSame(0, $exit);
        $this->assertNull(Batch::query()->find($badBatch->id));
        $this->assertNull(Student::query()->find($student->id));
        $this->assertSame($goodBatchCount - 1, Batch::query()->count());
        $this->assertGreaterThan(0, Batch::query()->where('name', 'Section A')->where('id', '!=', $badBatch->id)->count());
    }

    public function test_purge_batch_removes_receipts_with_null_enrollment_when_allocations_only_hit_batch_charges(): void
    {
        $this->seed(DatabaseSeeder::class);

        $template = Batch::query()->with('academicYear')->firstOrFail();
        $level = AcademicLevel::query()->create([
            'institute_id' => $template->institute_id,
            'name' => 'LLB Semester 2 Receipt Purge',
            'sort_order' => 998,
        ]);
        $badBatch = Batch::query()->create([
            'institute_id' => $template->institute_id,
            'academic_level_id' => $level->id,
            'academic_year_id' => $template->academic_year_id,
            'semester_term' => 'fall',
            'name' => 'Section B',
            'max_students' => 40,
            'is_active' => false,
        ]);

        $student = Student::query()->create([
            'institute_id' => $template->institute_id,
            'user_id' => null,
            'admission_no' => 'ADM-RCP-PURGE',
            'full_name' => 'Receipt Purge Student',
            'father_name' => 'Father',
            'email' => null,
            'gender' => 'unspecified',
            'student_mobile' => null,
            'parent_mobile' => null,
            'is_active' => true,
        ]);
        $enrollment = StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $badBatch->id,
            'roll_no' => 'R-1',
            'enrolled_on' => '2025-09-01',
            'left_on' => null,
            'status' => 'active',
        ]);

        $charge = FeeCharge::query()->create([
            'institute_id' => $template->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'batch_id' => $badBatch->id,
            'fee_package_id' => null,
            'fee_fund_id' => null,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – receipt purge',
            'due_on' => null,
            'amount' => '500.00',
            'paid_amount' => '100.00',
            'status' => 'partial',
            'meta' => ['bulk_semester_fee' => true],
        ]);

        $payment = FeePayment::query()->create([
            'institute_id' => $template->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => null,
            'receipt_no' => 'RCP-PURGE-99901',
            'paid_on' => '2025-10-01',
            'amount' => '100.00',
            'method' => 'cash',
            'notes' => 'Null enrollment receipt',
        ]);
        FeePaymentAllocation::query()->create([
            'payment_id' => $payment->id,
            'charge_id' => $charge->id,
            'amount' => '100.00',
        ]);

        $exit = Artisan::call('lms:purge-batch', [
            '--year' => $template->academicYear->title,
            '--level' => 'LLB Semester 2 Receipt Purge',
            '--section' => 'Section B',
            '--delete-orphan-students' => true,
            '--force' => true,
            '--no-interaction' => true,
        ]);

        $this->assertSame(0, $exit);
        $this->assertNull(FeePayment::query()->where('receipt_no', 'RCP-PURGE-99901')->first());
    }

    public function test_purge_batch_dry_run_does_not_delete(): void
    {
        $this->seed(DatabaseSeeder::class);
        $b = Batch::query()->firstOrFail();
        $before = Batch::query()->count();

        $exit = Artisan::call('lms:purge-batch', [
            'batch_id' => (string) $b->id,
            '--dry-run' => true,
        ]);

        $this->assertSame(0, $exit);
        $this->assertSame($before, Batch::query()->count());
        $this->assertNotNull(Batch::query()->find($b->id));
    }
}
