<?php

namespace Tests\Unit;

use App\Models\FeeCharge;
use App\Services\StudentFeePickerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentFeePickerServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_rows_include_outstanding_total_from_database(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);

        FeeCharge::query()->create([
            'institute_id' => $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'title' => 'Test tuition',
            'amount' => 5000,
            'paid_amount' => 1000,
            'status' => 'partial',
            'due_on' => now()->toDateString(),
            'source' => 'test',
        ]);

        $service = app(StudentFeePickerService::class);
        $rows = $service->searchRows((int) $student->institute_id, null, 'A001', 10, false);
        $row = collect($rows)->firstWhere('student_id', $student->id);

        $this->assertIsArray($row);
        $this->assertSame(4000.0, $row['outstanding']);
        $this->assertSame('4,000', $row['outstanding_display']);
    }

    public function test_search_operations_rows_include_outstanding_total_from_join(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);

        FeeCharge::query()->create([
            'institute_id' => $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'title' => 'Test tuition',
            'amount' => 5000,
            'paid_amount' => 1000,
            'status' => 'partial',
            'due_on' => now()->toDateString(),
            'source' => 'test',
        ]);

        $service = app(StudentFeePickerService::class);
        $rows = $service->searchOperationsRows((int) $student->institute_id, $student->full_name, 10);
        $row = collect($rows)->firstWhere('student_id', $student->id);

        $this->assertIsArray($row);
        $this->assertSame(4000.0, $row['outstanding']);
        $this->assertSame('4,000', $row['outstanding_display']);
    }

    public function test_outstanding_total_uses_sql_sum_not_collection_load(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);

        FeeCharge::query()->create([
            'institute_id' => $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'title' => 'Line A',
            'amount' => 3000,
            'paid_amount' => 0,
            'status' => 'open',
            'due_on' => now()->toDateString(),
            'source' => 'test',
        ]);
        FeeCharge::query()->create([
            'institute_id' => $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'title' => 'Line B',
            'amount' => 2000,
            'paid_amount' => 500,
            'status' => 'partial',
            'due_on' => now()->toDateString(),
            'source' => 'test',
        ]);

        $service = app(StudentFeePickerService::class);
        $total = $service->outstandingTotal((int) $student->institute_id, (int) $student->id);

        $this->assertSame(4500.0, $total);
    }
}
