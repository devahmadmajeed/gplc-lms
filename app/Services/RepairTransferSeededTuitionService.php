<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\StudentBatchTransfer;
use App\Support\MoneyAmount;
use App\Support\PostedSemesterTuitionSummary;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fixes current-semester tuition that was seeded from an older package (e.g. 1st semester)
 * so it matches the immediate previous semester's posted discount / final fee.
 */
final class RepairTransferSeededTuitionService
{
    public function __construct(
        private SemesterTransferTuitionService $semesterTransferTuition,
        private ReviseSemesterDiscountService $reviseDiscount,
    ) {}

    /**
     * @return array{
     *     checked: int,
     *     repaired: int,
     *     skipped: int,
     *     failed: list<array{student_id: int, name: string, error: string}>
     * }
     */
    public function repairBatch(Batch $batch, bool $dryRun = false): array
    {
        $enrollments = StudentBatchEnrollment::query()
            ->with('student')
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->get();

        $checked = 0;
        $repaired = 0;
        $skipped = 0;
        $failed = [];

        foreach ($enrollments as $toEnrollment) {
            $checked++;
            $student = $toEnrollment->student;
            if ($student === null) {
                $skipped++;

                continue;
            }

            try {
                $result = $this->repairEnrollment($student, $batch, $toEnrollment, $dryRun);
                if ($result === 'repaired') {
                    $repaired++;
                } else {
                    $skipped++;
                }
            } catch (\Throwable $e) {
                $failed[] = [
                    'student_id' => (int) $student->id,
                    'name' => (string) $student->full_name,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return compact('checked', 'repaired', 'skipped', 'failed');
    }

    /**
     * @return 'repaired'|'skipped'
     */
    public function repairEnrollment(
        Student $student,
        Batch $batch,
        StudentBatchEnrollment $toEnrollment,
        bool $dryRun = false,
    ): string {
        $transfer = StudentBatchTransfer::query()
            ->where('student_id', $student->id)
            ->where('to_enrollment_id', $toEnrollment->id)
            ->orderByDesc('id')
            ->first();

        if ($transfer === null) {
            return 'skipped';
        }

        $fromEnrollment = StudentBatchEnrollment::query()->find($transfer->from_enrollment_id);
        if ($fromEnrollment === null) {
            return 'skipped';
        }

        $prior = $this->semesterTransferTuition->resolveTuitionCents($student, $fromEnrollment);
        if ($prior === null || $prior['final'] <= 0) {
            return 'skipped';
        }

        $cohort = PostedSemesterTuitionSummary::cohortForEnrollment($toEnrollment, (int) $batch->id);
        if ($cohort === null) {
            if ($dryRun) {
                return 'repaired';
            }

            DB::transaction(function () use ($student, $fromEnrollment, $toEnrollment, $batch): void {
                $this->semesterTransferTuition->seedTuitionForNewEnrollment(
                    $student,
                    $fromEnrollment,
                    $toEnrollment,
                    $batch,
                );
            });

            return 'repaired';
        }

        /** @var \Illuminate\Support\Collection<int, FeeCharge> $charges */
        $charges = $cohort['charges'];
        $currentFinal = (int) round((float) $charges->sum(static fn (FeeCharge $c): float => (float) $c->amount) * 100);
        $latest = $charges->sortByDesc(static fn (FeeCharge $c): int => (int) $c->id)->first();
        $meta = is_array($latest?->meta) ? $latest->meta : [];
        $currentDiscount = isset($meta['semester_fee_discount_cents'])
            ? (int) $meta['semester_fee_discount_cents']
            : null;
        if ($currentDiscount === null) {
            $gross = isset($meta['semester_fee_gross_cents']) ? (int) $meta['semester_fee_gross_cents'] : null;
            $currentDiscount = $gross !== null ? max(0, $gross - $currentFinal) : 0;
        }

        if ($currentFinal === $prior['final'] && (int) $currentDiscount === $prior['discount']) {
            return 'skipped';
        }

        if ($dryRun) {
            return 'repaired';
        }

        $grossCents = isset($meta['semester_fee_gross_cents']) ? (int) $meta['semester_fee_gross_cents'] : $prior['gross'];
        if ($grossCents <= 0) {
            $grossCents = $prior['gross'];
        }

        $targetDiscountCents = min($prior['discount'], $grossCents);
        $discountValue = (float) MoneyAmount::centsToDecimal($targetDiscountCents);

        try {
            $this->reviseDiscount->revise(
                $student,
                $batch,
                $toEnrollment,
                'amount',
                $discountValue,
                'Repair: align transfer-seeded tuition with previous semester discount',
                null,
            );
        } catch (ValidationException $e) {
            throw new \RuntimeException(collect($e->errors())->flatten()->implode(' '));
        }

        $student->forceFill([
            'admission_tuition_total' => MoneyAmount::centsToDecimal($prior['gross']),
            'admission_concession_amount' => MoneyAmount::centsToDecimal($prior['discount']),
            'admission_final_fee' => MoneyAmount::centsToDecimal($prior['final']),
        ])->save();

        return 'repaired';
    }
}
