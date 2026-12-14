<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Support\PostedSemesterTuitionSummary;
use App\Support\StudentSearch;
use App\Support\StudentRoll;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Lets fee/funds post against a future batch before whole-class promotion, without making two "active" placements.
 * Uses enrollment {@see StudentBatchEnrollment::$status} = {@see self::STATUS_ADVANCE}.
 */
final class StudentAdvanceEnrollmentService
{
    public const STATUS_ADVANCE = 'advance';

    /**
     * Active or advance enrollment for this student in the batch (not left, not transferred).
     */
    public function firstBillableInBatch(int $studentId, int $batchId): ?StudentBatchEnrollment
    {
        return StudentBatchEnrollment::query()
            ->where('student_id', $studentId)
            ->where('batch_id', $batchId)
            ->whereIn('status', ['active', self::STATUS_ADVANCE])
            ->whereNull('left_on')
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();
    }

    /** Prior-semester row after promotion (still tied to the old batch). */
    public function transferredEnrollmentInBatch(int $studentId, int $batchId): ?StudentBatchEnrollment
    {
        return StudentBatchEnrollment::query()
            ->where('student_id', $studentId)
            ->where('batch_id', $batchId)
            ->where('status', 'transferred')
            ->orderByDesc('id')
            ->first();
    }

    /** Active/advance first, then transferred — for posting tuition on a past semester placement. */
    public function enrollmentForFeePosting(int $studentId, int $batchId): ?StudentBatchEnrollment
    {
        return $this->firstBillableInBatch($studentId, $batchId)
            ?? $this->transferredEnrollmentInBatch($studentId, $batchId);
    }

    /**
     * Enrollment row that owns the posted semester tuition cohort for a batch.
     * Prefers a caller-supplied enrollment when it has charges; otherwise scans ledger rows
     * (covers transferred prior semesters where an empty advance row would win otherwise).
     */
    public function enrollmentForTuitionCohort(Student $student, int $batchId, ?int $preferredEnrollmentId = null): ?StudentBatchEnrollment
    {
        if ($preferredEnrollmentId !== null && $preferredEnrollmentId > 0) {
            $preferred = StudentBatchEnrollment::query()
                ->where('student_id', $student->id)
                ->whereKey($preferredEnrollmentId)
                ->first();
            if ($preferred !== null && PostedSemesterTuitionSummary::cohortForEnrollment($preferred, $batchId) !== null) {
                return $preferred;
            }
        }

        $chargeEnrollmentIds = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $batchId)
            ->where(function ($q): void {
                $q->where('source', 'semester_installment')
                    ->orWhere('source', 'admission_installment');
            })
            ->whereNull('fee_fund_id')
            ->orderBy('enrollment_id')
            ->pluck('enrollment_id')
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values();

        foreach ($chargeEnrollmentIds as $enrollmentId) {
            $enrollment = StudentBatchEnrollment::query()
                ->where('student_id', $student->id)
                ->whereKey($enrollmentId)
                ->first();
            if ($enrollment !== null && PostedSemesterTuitionSummary::cohortForEnrollment($enrollment, $batchId) !== null) {
                return $enrollment;
            }
        }

        $fallback = $this->enrollmentForFeePosting((int) $student->id, $batchId);
        if ($fallback !== null && PostedSemesterTuitionSummary::cohortForEnrollment($fallback, $batchId) !== null) {
            return $fallback;
        }

        return null;
    }

    /**
     * @return Collection<int, StudentBatchEnrollment>
     */
    public function enrollmentsForBulkFeePosting(Batch $batch, bool $includeTransferred): Collection
    {
        $query = StudentBatchEnrollment::query()
            ->select('student_batch_enrollments.*')
            ->where('student_batch_enrollments.batch_id', $batch->id);
        StudentSearch::joinActiveStudentsOnEnrollment($query, (int) $batch->institute_id);

        if ($includeTransferred) {
            $query->where(function ($statusQuery): void {
                $statusQuery
                    ->where(function ($active): void {
                        $active->where('status', 'active')->whereNull('left_on');
                    })
                    ->orWhere('status', 'transferred');
            });
        } else {
            $query->where('status', 'active')->whereNull('left_on');
        }

        return $query
            ->with('student:id,institute_id,full_name')
            ->orderByRollNo()
            ->get();
    }

    /**
     * First billable row, or a new {@see self::STATUS_ADVANCE} row for posting fees/funds before the class is promoted.
     */
    public function firstOrCreateAdvanceBillableEnrollment(Student $student, Batch $targetBatch): StudentBatchEnrollment
    {
        $existing = $this->firstBillableInBatch((int) $student->id, (int) $targetBatch->id);
        if ($existing !== null) {
            return $existing;
        }

        $roll = $this->reserveUniqueRollForAdvance((int) $targetBatch->id, $student);

        return StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $targetBatch->id,
            'roll_no' => $roll,
            'enrolled_on' => now()->toDateString(),
            'status' => self::STATUS_ADVANCE,
        ]);
    }

    /**
     * When promoting a whole class (or single transfer), reuse an advance row in the target batch if present;
     * otherwise create a normal active enrollment row.
     *
     * @return StudentBatchEnrollment The active enrollment the student should have in {@see $toBatch} after transfer.
     */
    public function promoteToActiveEnrollmentForTransfer(
        Student $student,
        Batch $toBatch,
        string $normalizedRoll,
        CarbonInterface|string $enrolledOn,
    ): StudentBatchEnrollment {
        $advance = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $toBatch->id)
            ->where('status', self::STATUS_ADVANCE)
            ->whereNull('left_on')
            ->first();

        if ($advance !== null) {
            $advance->update([
                'status' => 'active',
                'roll_no' => $normalizedRoll,
                'enrolled_on' => is_string($enrolledOn) ? $enrolledOn : $enrolledOn->toDateString(),
            ]);

            return $advance->fresh();
        }

        $activeOther = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $toBatch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->first();
        if ($activeOther !== null) {
            return $activeOther;
        }

        return StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $toBatch->id,
            'roll_no' => $normalizedRoll,
            'enrolled_on' => is_string($enrolledOn) ? $enrolledOn : $enrolledOn->toDateString(),
            'status' => 'active',
        ]);
    }

    private function reserveUniqueRollForAdvance(int $batchId, Student $student): string
    {
        $student->loadMissing('currentEnrollment');
        $base = StudentRoll::normalize((string) ($student->currentEnrollment?->roll_no ?? ''));
        if ($base === '') {
            $base = 'S'.$student->id;
        }
        $roll = $base;
        $n = 0;
        while (
            StudentBatchEnrollment::query()->where('batch_id', $batchId)->where('roll_no', $roll)->exists()
        ) {
            $n++;
            $roll = 'ADV-'.$student->id.'-'.$n;
            if ($n > 500) {
                $roll = 'ADV-'.$student->id.'-'.Str::lower(Str::random(6));
                break;
            }
        }

        return $roll;
    }
}
