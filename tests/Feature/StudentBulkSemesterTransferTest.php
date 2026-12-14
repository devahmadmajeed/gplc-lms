<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentBulkSemesterTransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_transfer_moves_all_active_students_in_source_batch(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $fromBatch = LawTestData::batchLlb1SectionA();

        $toBatch = LawTestData::batchLlb2SectionA();

        $countBefore = StudentBatchEnrollment::query()
            ->where('batch_id', $fromBatch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->count();

        $this->assertGreaterThanOrEqual(2, $countBefore);

        $response = $this->actingAs($user)->post(route('students.bulk-semester-transfer.store'), [
            'from_batch_id' => $fromBatch->id,
            'to_batch_id' => $toBatch->id,
            'effective_on' => '2025-12-15',
            'preserve_roll_numbers' => '1',
            'reason' => 'Promote cohort to LLB Semester 2',
        ]);

        $response->assertRedirect(route('students.index', ['status' => 'active']));
        $response->assertSessionHas('status');

        $this->assertSame(
            0,
            StudentBatchEnrollment::query()
                ->where('batch_id', $fromBatch->id)
                ->where('status', 'active')
                ->whereNull('left_on')
                ->count()
        );

        $this->assertSame(
            $countBefore,
            StudentBatchEnrollment::query()
                ->where('batch_id', $toBatch->id)
                ->where('status', 'active')
                ->whereNull('left_on')
                ->count()
        );

        foreach ([LawTestData::studentSectionA(1), LawTestData::studentSectionA(2)] as $student) {
            $this->assertEquals($toBatch->id, $student->fresh()->currentEnrollment->batch_id);
        }
    }

    public function test_bulk_transfer_rejects_roll_conflict_when_preserving(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $fromBatch = LawTestData::batchLlb1SectionA();

        $toBatch = Batch::query()->create([
            'institute_id' => $fromBatch->institute_id,
            'academic_level_id' => $fromBatch->academic_level_id,
            'academic_year_id' => $fromBatch->academic_year_id,
            'name' => 'Temp target '.uniqid(),
            'is_active' => true,
        ]);

        $blocker = Student::query()->create([
            'institute_id' => $fromBatch->institute_id,
            'full_name' => 'Roll Blocker',
            'father_name' => 'X',
            'email' => null,
            'gender' => 'unspecified',
            'student_mobile' => null,
            'parent_mobile' => null,
            'is_active' => true,
        ]);

        StudentBatchEnrollment::query()->create([
            'student_id' => $blocker->id,
            'batch_id' => $toBatch->id,
            'roll_no' => 'A001',
            'enrolled_on' => '2025-08-01',
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->post(route('students.bulk-semester-transfer.store'), [
            'from_batch_id' => $fromBatch->id,
            'to_batch_id' => $toBatch->id,
            'effective_on' => '2025-12-15',
            'preserve_roll_numbers' => '1',
        ]);

        $response->assertSessionHasErrors('to_batch_id');
    }
}
