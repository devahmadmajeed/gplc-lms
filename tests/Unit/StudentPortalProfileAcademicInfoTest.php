<?php

namespace Tests\Unit;

use App\Models\FeeCharge;
use App\Models\FeePayment;
use App\Models\FeePaymentAllocation;
use App\Support\StudentPortalProfileAcademicInfo;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentPortalProfileAcademicInfoTest extends TestCase
{
    use RefreshDatabase;

    public function test_builds_academic_summary_from_first_and_current_enrollment(): void
    {
        $this->seed(DatabaseSeeder::class);

        $student = LawTestData::studentSectionA(1);
        $student->load([
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
            'enrollments.batch.academicLevel',
            'enrollments.batch.academicYear',
        ]);

        $firstBatch = LawTestData::batchLlb1SectionA();
        $firstBatch->update([
            'semester_term' => 'fall',
            'semester_starts_on' => '2025-09-01',
        ]);

        $enrollment = $student->enrollments()->orderBy('enrolled_on')->orderBy('id')->firstOrFail();
        $enrollment->update(['enrolled_on' => '2025-09-01']);

        $info = StudentPortalProfileAcademicInfo::forStudent($student->fresh([
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
            'enrollments.batch.academicLevel',
            'enrollments.batch.academicYear',
        ]));

        $this->assertSame('Fall 2025', $info['session']);
        $this->assertSame('LLB', $info['program']);
        $this->assertSame('—', $info['date_of_joining']);
        $this->assertSame('Morning', $info['timing']);
        $this->assertSame('I', $info['current_semester']);
        $this->assertSame('4 Years', $info['years_of_education']);
    }

    public function test_date_of_joining_uses_first_receipt_for_first_semester_installment_one(): void
    {
        $this->seed(DatabaseSeeder::class);

        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->enrollments()->orderBy('enrolled_on')->orderBy('id')->firstOrFail();

        $charge = FeeCharge::query()->create([
            'institute_id' => $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'batch_id' => $enrollment->batch_id,
            'source' => 'semester_installment',
            'title' => 'Semester installment 1',
            'amount' => '10000',
            'paid_amount' => '5000',
            'status' => 'partial',
            'meta' => ['installment_index' => 0],
        ]);

        $payment = FeePayment::query()->create([
            'institute_id' => $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'receipt_no' => '10001',
            'paid_on' => '2025-10-20',
            'amount' => '5000',
            'method' => 'cash',
        ]);

        FeePaymentAllocation::query()->create([
            'payment_id' => $payment->id,
            'charge_id' => $charge->id,
            'amount' => '5000',
        ]);

        $info = StudentPortalProfileAcademicInfo::forStudent($student->fresh([
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
            'enrollments.batch.academicLevel',
            'enrollments.batch.academicYear',
        ]));

        $this->assertSame('20 October 2025', $info['date_of_joining']);
    }
}
