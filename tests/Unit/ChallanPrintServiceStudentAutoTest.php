<?php

namespace Tests\Unit;

use App\Models\FeeCharge;
use App\Models\StudentBatchEnrollment;
use App\Services\ChallanPrintService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class ChallanPrintServiceStudentAutoTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_auto_tuition_includes_prior_semesters_and_selected_installments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $service = new ChallanPrintService;
        $batch = LawTestData::batchLlb2SectionA();
        $student = LawTestData::studentSectionA(1);
        $priorEnrollment = $student->enrollments()->orderBy('id')->first();
        $this->assertNotNull($priorEnrollment);

        $student->update(['currentEnrollment' => null]);
        StudentBatchEnrollment::query()->where('student_id', $student->id)->update(['status' => 'left', 'left_on' => now()]);
        $priorEnrollment->update(['status' => 'active', 'left_on' => null, 'batch_id' => LawTestData::batchLlb1SectionA()->id]);

        $currentEnrollment = StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'roll_no' => 'A001',
            'enrolled_on' => now()->toDateString(),
            'status' => 'active',
        ]);

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $priorEnrollment->id,
            'batch_id' => (int) $priorEnrollment->batch_id,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Installment 2',
            'due_on' => now()->toDateString(),
            'amount' => '5000.00',
            'paid_amount' => 0,
            'status' => 'open',
            'meta' => ['installment_index' => 1],
        ]);

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $currentEnrollment->id,
            'batch_id' => (int) $batch->id,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Installment 1',
            'due_on' => now()->toDateString(),
            'amount' => '3000.00',
            'paid_amount' => 0,
            'status' => 'open',
            'meta' => ['installment_index' => 0],
        ]);

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $currentEnrollment->id,
            'batch_id' => (int) $batch->id,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Installment 2',
            'due_on' => now()->toDateString(),
            'amount' => '4000.00',
            'paid_amount' => 0,
            'status' => 'open',
            'meta' => ['installment_index' => 1],
        ]);

        $lines = collect($service->studentAutoLines($student, $currentEnrollment, 1))->keyBy('label');
        $tuition = $lines->get('Tuition Fee')['amount'];

        $this->assertSame(8000, $tuition);
    }

    public function test_second_installment_challan_halves_later_remaining_tuition(): void
    {
        $this->seed(DatabaseSeeder::class);
        $service = new ChallanPrintService;
        $batch = LawTestData::batchLlb2SectionA();
        $student = LawTestData::studentSectionA(1);
        $priorEnrollment = $student->enrollments()->orderBy('id')->first();
        $this->assertNotNull($priorEnrollment);

        StudentBatchEnrollment::query()->where('student_id', $student->id)->update(['status' => 'left', 'left_on' => now()]);
        $priorEnrollment->update(['status' => 'active', 'left_on' => null, 'batch_id' => LawTestData::batchLlb1SectionA()->id]);

        $currentEnrollment = StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'roll_no' => 'A001',
            'enrolled_on' => now()->toDateString(),
            'status' => 'active',
        ]);

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $priorEnrollment->id,
            'batch_id' => (int) $priorEnrollment->batch_id,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Installment 1',
            'due_on' => now()->toDateString(),
            'amount' => '5000.00',
            'paid_amount' => 0,
            'status' => 'open',
            'meta' => ['installment_index' => 0],
        ]);

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $currentEnrollment->id,
            'batch_id' => (int) $batch->id,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Installment 1',
            'due_on' => now()->toDateString(),
            'amount' => '3000.00',
            'paid_amount' => '1000.00',
            'status' => 'partial',
            'meta' => ['installment_index' => 0],
        ]);

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $currentEnrollment->id,
            'batch_id' => (int) $batch->id,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Installment 2',
            'due_on' => now()->toDateString(),
            'amount' => '4000.00',
            'paid_amount' => '1000.00',
            'status' => 'partial',
            'meta' => ['installment_index' => 1],
        ]);

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $currentEnrollment->id,
            'batch_id' => (int) $batch->id,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Installment 3',
            'due_on' => now()->toDateString(),
            'amount' => '2001.00',
            'paid_amount' => 0,
            'status' => 'open',
            'meta' => ['installment_index' => 2],
        ]);

        $second = collect($service->studentAutoLines($student, $currentEnrollment, 2))->keyBy('label');
        $third = collect($service->studentAutoLines($student, $currentEnrollment, 3))->keyBy('label');

        // Total remaining 12001. Half is 6001 now; 6000 stays.
        $this->assertSame(6001, $second->get('Tuition Fee')['amount']);
        $this->assertSame(12001, $third->get('Tuition Fee')['amount']);
    }

    public function test_student_auto_lines_put_exam_fee_last(): void
    {
        $service = new ChallanPrintService;
        $labels = ChallanPrintService::STUDENT_AUTO_LABELS;

        $this->assertSame('Exam Fee', $labels[array_key_last($labels)]);
    }
}
