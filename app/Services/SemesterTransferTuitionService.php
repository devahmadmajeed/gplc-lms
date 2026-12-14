<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Support\MoneyAmount;
use App\Support\PostedSemesterTuitionSummary;
use App\Support\StudentAdmissionFeeSnapshot;
use Carbon\CarbonInterface;

/**
 * On semester promotion: keep the prior enrollment ledger in place and post three tuition installments on the new enrollment.
 *
 * New-semester amounts (including discount) always come from the immediate previous semester's posted tuition ledger.
 * Admission fee snapshot is used only when that previous semester has no posted tuition at all.
 */
final class SemesterTransferTuitionService
{
    public function __construct(
        private FeeLedgerService $ledger,
    ) {}

    /**
     * Post semester tuition installments on the target enrollment after a batch/semester transfer.
     *
     * @return int Number of installment charge rows created
     */
    public function seedTuitionForNewEnrollment(
        Student $student,
        StudentBatchEnrollment $fromEnrollment,
        StudentBatchEnrollment $toEnrollment,
        Batch $toBatch,
        CarbonInterface|string|null $dueOn = null,
    ): int {
        if (! config('lms.auto_seed_tuition_on_semester_transfer', true)) {
            return 0;
        }

        // Advance billing / generate-fee already posted tuition on this enrollment — keep it.
        if (PostedSemesterTuitionSummary::cohortForEnrollment($toEnrollment, (int) $toBatch->id) !== null) {
            return 0;
        }

        if (AdmissionFeeChargeService::semesterTuitionBlocksAdmissionInstallmentSeed($toEnrollment)) {
            return 0;
        }

        $tuition = $this->resolveTuitionCents($student, $fromEnrollment);
        if ($tuition === null || $tuition['final'] <= 0) {
            return 0;
        }

        $parts = StudentAdmissionFeeSnapshot::splitInstallmentsThreeWayFromCents($tuition['final']);
        if ($parts === null || $parts === []) {
            return 0;
        }

        // Keep admission snapshot aligned with the semester we are leaving, so active-semester UIs
        // do not keep showing an older (e.g. 1st semester) concession after promotion.
        $this->syncAdmissionSnapshotFromTuition($student, $tuition);

        $instituteId = (int) $student->institute_id;
        $baseTitle = 'Semester tuition';
        $dueOnStr = $dueOn === null
            ? null
            : (is_string($dueOn) ? $dueOn : $dueOn->toDateString());
        $posted = 0;

        foreach ($parts as $idx => $part) {
            if (! is_array($part)) {
                continue;
            }
            $instLabel = trim((string) ($part['label'] ?? '')) ?: 'Installment '.($idx + 1);
            $partCents = MoneyAmount::parseToCents(trim((string) ($part['amount'] ?? '')));
            if ($partCents === null || $partCents <= 0) {
                continue;
            }

            $charge = FeeCharge::query()->create([
                'institute_id' => $instituteId,
                'student_id' => $student->id,
                'enrollment_id' => $toEnrollment->id,
                'batch_id' => $toBatch->id,
                'fee_package_id' => null,
                'source' => 'semester_installment',
                'title' => $baseTitle.' – '.$instLabel,
                'due_on' => $dueOnStr,
                'amount' => MoneyAmount::centsToDecimal($partCents),
                'paid_amount' => 0,
                'status' => 'open',
                'meta' => [
                    'semester_fee_base_title' => $baseTitle,
                    'semester_fee_gross_cents' => $tuition['gross'],
                    'semester_fee_discount_cents' => $tuition['discount'],
                    'semester_fee_final_cents' => $tuition['final'],
                    'installment_index' => $idx,
                    'installment_label' => $instLabel,
                    'installment' => $instLabel,
                    'semester_transfer_fee' => true,
                    'seeded_from_enrollment_id' => $fromEnrollment->id,
                ],
            ]);
            $this->ledger->postCharge($charge);
            $posted++;
        }

        return $posted;
    }

    /**
     * Resolve gross / discount / final from the previous semester enrollment ledger only.
     *
     * @return array{gross: int, discount: int, final: int}|null
     */
    public function resolveTuitionCents(Student $student, StudentBatchEnrollment $fromEnrollment): ?array
    {
        $fromPrior = $this->tuitionCentsFromPriorEnrollmentCharges($fromEnrollment);
        if ($fromPrior !== null) {
            return $fromPrior;
        }

        return $this->tuitionCentsFromAdmissionSnapshot($student);
    }

    /**
     * @param  array{gross: int, discount: int, final: int}  $tuition
     */
    private function syncAdmissionSnapshotFromTuition(Student $student, array $tuition): void
    {
        $student->forceFill([
            'admission_tuition_total' => MoneyAmount::centsToDecimal($tuition['gross']),
            'admission_concession_amount' => MoneyAmount::centsToDecimal($tuition['discount']),
            'admission_final_fee' => MoneyAmount::centsToDecimal($tuition['final']),
        ])->save();
    }

    /**
     * @return array{gross: int, discount: int, final: int}|null
     */
    private function tuitionCentsFromAdmissionSnapshot(Student $student): ?array
    {
        $grossCents = MoneyAmount::parseToCents(trim((string) ($student->admission_tuition_total ?? '')));
        $discountCents = MoneyAmount::parseToCents(trim((string) ($student->admission_concession_amount ?? ''))) ?? 0;
        $finalCents = MoneyAmount::parseToCents(trim((string) ($student->admission_final_fee ?? '')));

        if ($grossCents === null && $finalCents !== null) {
            $grossCents = $finalCents + $discountCents;
        }
        if ($finalCents === null && $grossCents !== null) {
            $finalCents = max(0, $grossCents - $discountCents);
        }

        if ($grossCents === null && $finalCents === null) {
            return null;
        }

        return [
            'gross' => max(0, (int) ($grossCents ?? 0)),
            'discount' => max(0, $discountCents),
            'final' => max(0, (int) ($finalCents ?? 0)),
        ];
    }

    /**
     * Read the previous semester's posted tuition cohort (what was actually charged), not admission JSON.
     *
     * @return array{gross: int, discount: int, final: int}|null
     */
    private function tuitionCentsFromPriorEnrollmentCharges(StudentBatchEnrollment $fromEnrollment): ?array
    {
        $fromEnrollment->loadMissing(['student', 'batch']);

        $cohort = PostedSemesterTuitionSummary::cohortForEnrollment($fromEnrollment);
        if ($cohort !== null) {
            /** @var \Illuminate\Support\Collection<int, FeeCharge> $charges */
            $charges = $cohort['charges'];
            $summary = $cohort['summary'];

            $finalFromAmounts = (int) round((float) $charges->sum(static fn (FeeCharge $c): float => (float) $c->amount) * 100);
            $grossFromSummary = isset($summary['gross']) && $summary['gross'] !== null
                ? (MoneyAmount::parseToCents(MoneyAmount::formatMoneyInput((float) $summary['gross'])) ?? null)
                : null;
            $discountFromSummary = isset($summary['discount']) && $summary['discount'] !== null
                ? (MoneyAmount::parseToCents(MoneyAmount::formatMoneyInput((float) $summary['discount'])) ?? 0)
                : null;
            $finalFromSummary = isset($summary['final']) && $summary['final'] !== null
                ? (MoneyAmount::parseToCents(MoneyAmount::formatMoneyInput((float) $summary['final'])) ?? null)
                : null;

            $meta = $this->latestSemesterFeeMeta($charges);

            $gross = $grossFromSummary
                ?? (isset($meta['semester_fee_gross_cents']) ? (int) $meta['semester_fee_gross_cents'] : null);
            $discount = $discountFromSummary
                ?? (isset($meta['semester_fee_discount_cents']) ? (int) $meta['semester_fee_discount_cents'] : null);
            $final = $finalFromAmounts > 0
                ? $finalFromAmounts
                : ($finalFromSummary ?? (isset($meta['semester_fee_final_cents']) ? (int) $meta['semester_fee_final_cents'] : null));

            if ($gross === null && $final !== null && $discount !== null) {
                $gross = $final + max(0, $discount);
            }
            if ($gross === null && $final !== null) {
                $gross = $final;
            }
            if ($final === null && $gross !== null && $discount !== null) {
                $final = max(0, $gross - max(0, $discount));
            }
            if ($discount === null && $gross !== null && $final !== null) {
                $discount = max(0, $gross - $final);
            }

            if ($gross !== null && $final !== null) {
                return [
                    'gross' => max(0, (int) $gross),
                    'discount' => max(0, (int) ($discount ?? max(0, (int) $gross - (int) $final))),
                    'final' => max(0, (int) $final),
                ];
            }
        }

        // Fallback: raw charge meta on this enrollment only (never another semester).
        $row = FeeCharge::query()
            ->where('enrollment_id', $fromEnrollment->id)
            ->where('source', 'semester_installment')
            ->whereNull('fee_fund_id')
            ->whereNotNull('meta->semester_fee_final_cents')
            ->orderByDesc('id')
            ->first(['meta']);

        if ($row === null) {
            return null;
        }

        $meta = is_array($row->meta) ? $row->meta : [];
        $gross = isset($meta['semester_fee_gross_cents']) ? (int) $meta['semester_fee_gross_cents'] : null;
        $discount = isset($meta['semester_fee_discount_cents']) ? (int) $meta['semester_fee_discount_cents'] : 0;
        $final = isset($meta['semester_fee_final_cents']) ? (int) $meta['semester_fee_final_cents'] : null;

        if ($gross === null && $final === null) {
            return null;
        }
        if ($gross === null && $final !== null) {
            $gross = $final + $discount;
        }
        if ($final === null && $gross !== null) {
            $final = max(0, $gross - $discount);
        }

        return [
            'gross' => max(0, (int) $gross),
            'discount' => max(0, $discount),
            'final' => max(0, (int) $final),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, FeeCharge>  $charges
     * @return array<string, mixed>
     */
    private function latestSemesterFeeMeta($charges): array
    {
        $latest = $charges->sortByDesc(static fn (FeeCharge $c): int => (int) $c->id)->first();
        if ($latest === null) {
            return [];
        }

        return is_array($latest->meta) ? $latest->meta : [];
    }
}
