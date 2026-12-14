<?php

namespace Tests\Unit;

use App\Models\FeeCharge;
use App\Services\StudentFeePickerService;
use App\Support\StudentFeeCache;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentFeeCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_outstanding_total_is_fresh_after_charge_changes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);

        $service = app(StudentFeePickerService::class);
        $this->assertSame(0.0, $service->outstandingTotal((int) $student->institute_id, (int) $student->id));

        FeeCharge::query()->create([
            'institute_id' => $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'title' => 'Tuition',
            'amount' => 5000,
            'paid_amount' => 1000,
            'status' => 'partial',
            'due_on' => now()->toDateString(),
            'source' => 'test',
        ]);

        $this->assertSame(4000.0, $service->outstandingTotal((int) $student->institute_id, (int) $student->id));

        FeeCharge::query()
            ->where('student_id', $student->id)
            ->firstOrFail()
            ->update(['paid_amount' => 2500]);

        $this->assertSame(2500.0, $service->outstandingTotal((int) $student->institute_id, (int) $student->id));
    }

    public function test_search_rows_reflect_updated_outstanding_after_payment_change(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);

        $charge = FeeCharge::query()->create([
            'institute_id' => $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'title' => 'Tuition',
            'amount' => 5000,
            'paid_amount' => 0,
            'status' => 'open',
            'due_on' => now()->toDateString(),
            'source' => 'test',
        ]);

        $service = app(StudentFeePickerService::class);
        $rows = $service->searchRows((int) $student->institute_id, null, 'A001', 10, false);
        $row = collect($rows)->firstWhere('student_id', $student->id);
        $this->assertSame(5000.0, $row['outstanding']);

        $charge->update(['paid_amount' => 2000, 'status' => 'partial']);

        $rows = $service->searchRows((int) $student->institute_id, null, 'A001', 10, false);
        $row = collect($rows)->firstWhere('student_id', $student->id);
        $this->assertSame(3000.0, $row['outstanding']);
    }

    public function test_bump_only_runs_after_transaction_commits(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);

        $service = app(StudentFeePickerService::class);
        $this->assertSame(0.0, $service->outstandingTotal((int) $student->institute_id, (int) $student->id));

        DB::transaction(function () use ($student, $enrollment): void {
            FeeCharge::query()->create([
                'institute_id' => $student->institute_id,
                'student_id' => $student->id,
                'enrollment_id' => $enrollment->id,
                'title' => 'Tuition',
                'amount' => 3000,
                'paid_amount' => 0,
                'status' => 'open',
                'due_on' => now()->toDateString(),
                'source' => 'test',
            ]);

            $this->assertSame(0, StudentFeeCache::version((int) $student->id));
        });

        $this->assertGreaterThan(0, StudentFeeCache::version((int) $student->id));
        $this->assertSame(3000.0, $service->outstandingTotal((int) $student->institute_id, (int) $student->id));
    }

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }
}
