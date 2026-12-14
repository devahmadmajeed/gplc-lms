<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Support\MoneyAmount;
use App\Support\PostedSemesterTuitionSummary;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Sets the target semester tuition discount on list (gross) fee and redistributes installment amounts.
 */
final class ReviseSemesterDiscountService
{
    /**
     * @return array{
     *     skipped?: bool,
     *     old_discount: float,
     *     new_discount: float,
     *     old_final: float,
     *     new_final: float,
     *     concession_pct: float,
     *     changed_charges: list<array{charge_id: int, before: float, after: float, delta: float}>
     * }
     */
    public function revise(
        Student $student,
        Batch $batch,
        StudentBatchEnrollment $enrollment,
        string $discountMode,
        float $discountValue,
        ?string $reason,
        ?int $userId,
    ): array {
        $cohort = PostedSemesterTuitionSummary::cohortForStudentBatch($student, (int) $batch->id, (int) $enrollment->id);
        if ($cohort === null) {
            throw ValidationException::withMessages([
                'student_id' => 'No posted semester tuition found for the selected placement.',
            ]);
        }

        /** @var Collection<int, FeeCharge> $charges */
        $charges = $cohort['charges'];
        if ($charges->isEmpty()) {
            throw ValidationException::withMessages([
                'student_id' => 'No tuition installments found for this semester.',
            ]);
        }

        $firstMeta = is_array($charges->first()?->meta) ? $charges->first()->meta : [];
        $grossCents = isset($firstMeta['semester_fee_gross_cents']) ? (int) $firstMeta['semester_fee_gross_cents'] : null;
        if ($grossCents === null || $grossCents <= 0) {
            $summaryGross = $cohort['summary']['gross'] ?? null;
            $grossCents = $summaryGross !== null
                ? (MoneyAmount::parseToCents((string) $summaryGross) ?? 0)
                : 0;
        }
        if ($grossCents <= 0) {
            throw ValidationException::withMessages([
                'student_id' => 'Semester list fee is missing; cannot revise discount.',
            ]);
        }

        $newDiscountCents = $discountMode === 'percentage'
            ? (int) round(($grossCents * $discountValue) / 100)
            : (MoneyAmount::parseToCents(MoneyAmount::formatMoneyInput($discountValue)) ?? 0);
        $newDiscountCents = max(0, min($newDiscountCents, $grossCents));
        if ($discountMode === 'amount' && $newDiscountCents <= 0) {
            throw ValidationException::withMessages([
                'discount_value' => 'Enter a valid discount amount.',
            ]);
        }
        $newFinalCents = $grossCents - $newDiscountCents;

        $currentAmountsCents = $charges->map(
            fn (FeeCharge $c): int => (int) round((float) $c->amount * 100)
        )->values()->all();
        $paidCents = $charges->map(
            fn (FeeCharge $c): int => (int) round((float) $c->paid_amount * 100)
        )->values()->all();
        $currentFinalCents = array_sum($currentAmountsCents);
        $oldDiscountCents = max(0, $grossCents - $currentFinalCents);

        if (abs($newFinalCents - $currentFinalCents) < 1) {
            $concessionPct = $grossCents > 0
                ? min(100.0, round(100 * $newDiscountCents / $grossCents, 2))
                : 0.0;

            return [
                'skipped' => true,
                'old_discount' => (float) MoneyAmount::centsToDecimal($oldDiscountCents),
                'new_discount' => (float) MoneyAmount::centsToDecimal($newDiscountCents),
                'old_final' => (float) MoneyAmount::centsToDecimal($currentFinalCents),
                'new_final' => (float) MoneyAmount::centsToDecimal($newFinalCents),
                'concession_pct' => $concessionPct,
                'changed_charges' => [],
            ];
        }

        $minPaidTotal = array_sum($paidCents);
        if ($newFinalCents < $minPaidTotal) {
            throw ValidationException::withMessages([
                'discount_value' => 'New final fee cannot be less than payments already received ('.MoneyAmount::formatMoneyDisplay($minPaidTotal / 100).').',
            ]);
        }

        $newAmountsCents = $this->redistributeAmountsCents($newFinalCents, $currentAmountsCents, $paidCents);

        $changedCharges = [];
        foreach ($charges->values() as $idx => $charge) {
            $beforeCents = $currentAmountsCents[$idx];
            $afterCents = $newAmountsCents[$idx];
            $before = MoneyAmount::centsToDecimal($beforeCents);
            $after = MoneyAmount::centsToDecimal($afterCents);
            $paid = (float) $charge->paid_amount;
            $newStatus = $paid >= (float) $after ? 'paid' : ($paid > 0 ? 'partial' : 'open');

            $meta = is_array($charge->meta) ? $charge->meta : [];
            $meta['semester_fee_gross_cents'] = $grossCents;
            $meta['semester_fee_discount_cents'] = $newDiscountCents;
            $meta['semester_fee_final_cents'] = $newFinalCents;

            if ($afterCents !== $beforeCents) {
                $meta['discount_revisions'][] = [
                    'at' => now()->toIso8601String(),
                    'mode' => $discountMode,
                    'reason' => $reason,
                    'amount_before' => $before,
                    'amount_after' => $after,
                    'target_discount_cents' => $newDiscountCents,
                    'target_final_cents' => $newFinalCents,
                    'by_user_id' => $userId,
                ];

                $changedCharges[] = [
                    'charge_id' => (int) $charge->id,
                    'before' => (float) $before,
                    'after' => (float) $after,
                    'delta' => round((float) $after - (float) $before, 2),
                ];
            }

            $charge->update([
                'amount' => MoneyAmount::centsToDecimal($afterCents),
                'status' => $newStatus,
                'meta' => $meta,
            ]);
        }

        if ($changedCharges !== []) {
            FeeLedgerEntry::query()->create([
                'institute_id' => (int) $student->institute_id,
                'student_id' => (int) $student->id,
                'enrollment_id' => (int) $enrollment->id,
                'occurred_at' => now(),
                'entry_type' => 'discount_revision',
                'description' => 'Semester discount revised for '.$batch->displayLabel(),
                'debit' => 0,
                'credit' => 0,
                'reference_type' => 'fee_charge',
                'reference_id' => $changedCharges[0]['charge_id'] ?? null,
                'meta' => [
                    'reason' => $reason,
                    'mode' => $discountMode,
                    'gross_cents' => $grossCents,
                    'old_discount_cents' => $oldDiscountCents,
                    'new_discount_cents' => $newDiscountCents,
                    'old_final_cents' => $currentFinalCents,
                    'new_final_cents' => $newFinalCents,
                    'applied_percentage' => $grossCents > 0
                        ? min(100.0, round(100 * $newDiscountCents / $grossCents, 2))
                        : 0,
                    'batch_id' => (int) $batch->id,
                    'changed_charges' => $changedCharges,
                ],
                'created_by_user_id' => $userId,
            ]);
        }

        $concessionPct = $grossCents > 0
            ? min(100.0, round(100 * $newDiscountCents / $grossCents, 2))
            : 0.0;

        return [
            'old_discount' => (float) MoneyAmount::centsToDecimal($oldDiscountCents),
            'new_discount' => (float) MoneyAmount::centsToDecimal($newDiscountCents),
            'old_final' => (float) MoneyAmount::centsToDecimal($currentFinalCents),
            'new_final' => (float) MoneyAmount::centsToDecimal($newFinalCents),
            'concession_pct' => $concessionPct,
            'changed_charges' => $changedCharges,
        ];
    }

    /**
     * @param  list<int>  $currentAmountsCents
     * @param  list<int>  $paidCents
     * @return list<int>
     */
    private function redistributeAmountsCents(int $targetTotalCents, array $currentAmountsCents, array $paidCents): array
    {
        $count = count($currentAmountsCents);
        $targetTotalCents = MoneyAmount::roundToWholeRupeesCents($targetTotalCents);

        $mins = [];
        $slack = [];
        for ($i = 0; $i < $count; $i++) {
            $mins[$i] = MoneyAmount::roundToWholeRupeesCents(max(0, $paidCents[$i] ?? 0));
            $current = MoneyAmount::roundToWholeRupeesCents($currentAmountsCents[$i] ?? 0);
            $slack[$i] = max(0, $current - $mins[$i]);
        }

        $minTotal = array_sum($mins);
        $remaining = max(0, $targetTotalCents - $minTotal);
        $result = $mins;

        if ($minTotal === 0) {
            return MoneyAmount::splitWholeRupees($targetTotalCents, $count);
        }

        if ($remaining === 0) {
            return $this->rebalanceInstallmentAmounts($result, $mins, $targetTotalCents);
        }

        $slackTotal = array_sum($slack);
        if ($slackTotal <= 0) {
            $parts = MoneyAmount::splitWholeRupees($remaining, $count);
            for ($i = 0; $i < $count; $i++) {
                $result[$i] += $parts[$i];
            }

            return $this->rebalanceInstallmentAmounts($result, $mins, $targetTotalCents);
        }

        $flexIndices = [];
        for ($i = 0; $i < $count; $i++) {
            if ($slack[$i] > 0) {
                $flexIndices[] = $i;
            }
        }

        $remainingRupees = intdiv($remaining, 100);
        $slackRupeesTotal = 0;
        foreach ($flexIndices as $i) {
            $slackRupeesTotal += intdiv($slack[$i], 100);
        }

        $usedRupees = 0;
        foreach ($flexIndices as $j => $i) {
            if ($j === count($flexIndices) - 1) {
                $shareRupees = $remainingRupees - $usedRupees;
            } else {
                $shareRupees = $slackRupeesTotal > 0
                    ? intdiv($remainingRupees * intdiv($slack[$i], 100), $slackRupeesTotal)
                    : intdiv($remainingRupees, count($flexIndices));
                $usedRupees += $shareRupees;
            }
            $result[$i] += $shareRupees * 100;
        }

        return $this->rebalanceInstallmentAmounts($result, $mins, $targetTotalCents);
    }

    /**
     * @param  list<int>  $result
     * @param  list<int>  $mins
     * @return list<int>
     */
    private function rebalanceInstallmentAmounts(array $result, array $mins, int $targetTotalCents): array
    {
        $count = count($result);
        for ($i = 0; $i < $count; $i++) {
            $result[$i] = MoneyAmount::roundToWholeRupeesCents($result[$i]);
            if ($result[$i] < ($mins[$i] ?? 0)) {
                $result[$i] = $mins[$i];
            }
        }

        $drift = $targetTotalCents - array_sum($result);
        $i = $count - 1;
        $guard = 0;
        while ($drift !== 0 && $count > 0 && $guard < $count * 100) {
            $guard++;
            $step = $drift > 0 ? 100 : -100;
            if ($step < 0 && $result[$i] - 100 < ($mins[$i] ?? 0)) {
                $i = ($i - 1 + $count) % $count;

                continue;
            }
            $result[$i] += $step;
            $drift -= $step;
            if ($drift !== 0) {
                $i = ($i - 1 + $count) % $count;
            }
        }

        return $result;
    }
}
