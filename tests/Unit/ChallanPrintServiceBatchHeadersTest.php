<?php

namespace Tests\Unit;

use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Services\ChallanPrintService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class ChallanPrintServiceBatchHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_batch_headers_always_seven_rows_with_exam_fee_last(): void
    {
        $this->seed(DatabaseSeeder::class);
        $service = new ChallanPrintService;
        $batch = LawTestData::batchLlb1SectionA();
        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);

        $lines = $service->batchHeaderLinesForEnrollment($enrollment, $batch);

        $this->assertCount(7, $lines);
        $this->assertSame(ChallanPrintService::BATCH_HEADER_LABELS, array_column($lines, 'label'));
        $this->assertSame('Exam Fee', $lines[array_key_last($lines)]['label']);
        $this->assertContains(0, array_column($lines, 'amount'));
    }

    public function test_tuition_head_sums_prior_installments_and_current_first_only(): void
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

        $lines = collect($service->batchHeaderLinesForEnrollment($currentEnrollment, $batch))->keyBy('label');
        $tuition = $lines->get('Tuition Fee')['amount'];

        $this->assertSame(8000, $tuition);
    }

    public function test_batch_tuition_includes_installments_up_to_selected_number(): void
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

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $currentEnrollment->id,
            'batch_id' => (int) $batch->id,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Installment 3',
            'due_on' => now()->toDateString(),
            'amount' => '2000.00',
            'paid_amount' => 0,
            'status' => 'open',
            'meta' => ['installment_index' => 2],
        ]);

        $linesInst2 = collect($service->batchHeaderLinesForEnrollment($currentEnrollment, $batch, 2))->keyBy('label');
        $this->assertSame(7000, $linesInst2->get('Tuition Fee')['amount']);

        $linesInst3 = collect($service->batchHeaderLinesForEnrollment($currentEnrollment, $batch, 3))->keyBy('label');
        $this->assertSame(14000, $linesInst3->get('Tuition Fee')['amount']);
    }
}
