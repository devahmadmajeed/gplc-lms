<?php

namespace Tests\Unit;

use App\Models\FeeCharge;
use App\Services\StudentProfileExportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentProfileExportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_values_for_student_falls_back_to_latest_semester_tuple_for_tuition_columns(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);

        $student->update([
            'admission_tuition_total' => null,
            'admission_concession_amount' => null,
            'admission_final_fee' => null,
        ]);

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $enrollment->id,
            'batch_id' => (int) $enrollment->batch_id,
            'fee_package_id' => null,
            'fee_fund_id' => null,
            'source' => 'semester_installment',
            'title' => 'Semester tuition - Semester installment 1',
            'due_on' => now()->toDateString(),
            'amount' => '3333.00',
            'paid_amount' => 0,
            'status' => 'open',
            'meta' => [
                'semester_fee_gross_cents' => 1200000,
                'semester_fee_discount_cents' => 200000,
                'semester_fee_final_cents' => 1000000,
                'installment_index' => 0,
                'installment_label' => 'Semester installment 1',
                'installment' => 'Semester installment 1',
            ],
        ]);

        $svc = app(StudentProfileExportService::class);
        $values = $svc->valuesForStudent($student->fresh());

        $this->assertSame('12000.00', $values['admission_tuition_total']);
        $this->assertSame('2000.00', $values['admission_concession_amount']);
        $this->assertSame('10000.00', $values['admission_final_fee']);
    }
}
