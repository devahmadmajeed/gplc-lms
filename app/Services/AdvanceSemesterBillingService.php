<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\FeeFund;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Support\MoneyAmount;
use App\Support\PostedSemesterTuitionSummary;
use App\Support\StudentAdmissionFeeSnapshot;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Advance semester billing from Receive fees: list next classes, post tuition/funds
 * onto an advance enrollment, and skip re-posting when the ledger already exists.
 */
final class AdvanceSemesterBillingService
{
    public function __construct(
        private StudentAdvanceEnrollmentService $advanceEnrollments,
        private SemesterTransferTuitionService $semesterTransferTuition,
        private FeeLedgerService $ledger,
    ) {}

    /**
     * Future section batches the student can bill in advance (same section name preferred).
     *
     * @return list<array{batch_id: int, label: string, level_sort: int, has_tuition: bool, has_open_dues: bool, is_advance_placement: bool}>
     */
    public function nextSemesterOptions(Student $student, int $limit = 7): array
    {
        $student->loadMissing(['currentEnrollment.batch.academicLevel', 'currentEnrollment.batch.academicYear']);
        $current = $student->currentEnrollment;
        $currentBatch = $current?->batch;
        if ($current === null || $currentBatch === null) {
            return [];
        }

        $currentSort = (int) ($currentBatch->academicLevel?->sort_order ?? 0);
        $sectionName = trim((string) $currentBatch->name);
        $instituteId = (int) $student->institute_id;

        // Include inactive future classes too — advance fees can be taken before that semester is “opened”.
        $candidates = Batch::query()
            ->where('institute_id', $instituteId)
            ->whereKeyNot($currentBatch->id)
            ->with(['academicLevel', 'academicYear'])
            ->get()
            ->filter(function (Batch $batch) use ($currentSort): bool {
                $sort = (int) ($batch->academicLevel?->sort_order ?? 0);

                return $sort > $currentSort;
            })
            ->sort(function (Batch $a, Batch $b) use ($sectionName): int {
                // Prefer active classes, then matching section name, then level order.
                $aActive = $a->is_active ? 0 : 1;
                $bActive = $b->is_active ? 0 : 1;
                if ($aActive !== $bActive) {
                    return $aActive <=> $bActive;
                }
                $aSame = trim((string) $a->name) === $sectionName ? 0 : 1;
                $bSame = trim((string) $b->name) === $sectionName ? 0 : 1;
                if ($aSame !== $bSame) {
                    return $aSame <=> $bSame;
                }
                $sortCmp = ((int) ($a->academicLevel?->sort_order ?? 0)) <=> ((int) ($b->academicLevel?->sort_order ?? 0));
                if ($sortCmp !== 0) {
                    return $sortCmp;
                }

                return ((int) $a->id) <=> ((int) $b->id);
            })
            ->values();

        // One batch per academic level (prefer active + matching section).
        $byLevel = [];
        foreach ($candidates as $batch) {
            $levelId = (int) $batch->academic_level_id;
            if ($levelId <= 0 || isset($byLevel[$levelId])) {
                continue;
            }
            $byLevel[$levelId] = $batch;
            if (count($byLevel) >= $limit) {
                break;
            }
        }

        $options = [];
        foreach ($byLevel as $batch) {
            $enrollment = $this->advanceEnrollments->firstBillableInBatch((int) $student->id, (int) $batch->id);
            $hasTuition = $enrollment !== null
                && PostedSemesterTuitionSummary::cohortForEnrollment($enrollment, (int) $batch->id) !== null;
            $hasOpenDues = false;
            if ($enrollment !== null) {
                $hasOpenDues = FeeCharge::query()
                    ->where('student_id', $student->id)
                    ->where('enrollment_id', $enrollment->id)
                    ->whereIn('status', ['open', 'partial'])
                    ->exists();
            }

            $label = $batch->displayLabel();
            if (! $batch->is_active) {
                $label .= ' (class not activated yet)';
            }

            $options[] = [
                'batch_id' => (int) $batch->id,
                'label' => $label,
                'level_sort' => (int) ($batch->academicLevel?->sort_order ?? 0),
                'has_tuition' => $hasTuition,
                'has_open_dues' => $hasOpenDues,
                'is_advance_placement' => $enrollment !== null
                    && (string) $enrollment->status === StudentAdvanceEnrollmentService::STATUS_ADVANCE,
                'batch_is_active' => (bool) $batch->is_active,
            ];
        }

        return $options;
    }

    /**
     * Suggested tuition for advance posting (previous / current semester ledger).
     *
     * @return array{gross: int, discount: int, final: int}|null
     */
    public function suggestedTuitionCents(Student $student): ?array
    {
        $current = $student->currentEnrollment;
        if ($current === null) {
            return null;
        }

        return $this->semesterTransferTuition->resolveTuitionCents($student, $current);
    }

    /**
     * Post advance tuition installments and optional funds for a future batch.
     * Idempotent for tuition: if a cohort already exists, tuition is not recreated.
     *
     * @param  list<array{fee_fund_id: int, amount?: string|float|null}>  $fundRows
     * @return array{
     *     enrollment: StudentBatchEnrollment,
     *     tuition_lines_created: int,
     *     fund_lines_created: int,
     *     tuition_skipped: bool
     * }
     */
    public function prepareAdvanceBilling(
        Student $student,
        Batch $targetBatch,
        bool $postTuition,
        array $fundRows = [],
        CarbonInterface|string|null $dueOn = null,
    ): array {
        $student->loadMissing(['currentEnrollment.batch.academicLevel']);
        $targetBatch->loadMissing('academicLevel');
        $current = $student->currentEnrollment;
        if ($current === null) {
            throw new \InvalidArgumentException('Student has no active class to bill forward from.');
        }
        if ((int) $current->batch_id === (int) $targetBatch->id) {
            throw new \InvalidArgumentException('Choose a future semester, not the current class.');
        }

        $currentSort = (int) ($current->batch?->academicLevel?->sort_order ?? 0);
        $targetSort = (int) ($targetBatch->academicLevel?->sort_order ?? 0);
        if ($targetSort <= $currentSort) {
            throw new \InvalidArgumentException('Choose a later semester than the student’s current class.');
        }

        $dueOnStr = $dueOn === null
            ? null
            : (is_string($dueOn) ? $dueOn : $dueOn->toDateString());

        return DB::transaction(function () use ($student, $targetBatch, $postTuition, $fundRows, $dueOnStr, $current): array {
            $enrollment = $this->advanceEnrollments->firstOrCreateAdvanceBillableEnrollment($student, $targetBatch);
            $tuitionCreated = 0;
            $tuitionSkipped = false;

            if ($postTuition) {
                $existing = PostedSemesterTuitionSummary::cohortForEnrollment($enrollment, (int) $targetBatch->id);
                if ($existing !== null) {
                    $tuitionSkipped = true;
                } else {
                    $tuition = $this->semesterTransferTuition->resolveTuitionCents($student, $current);
                    if ($tuition !== null && $tuition['final'] > 0) {
                        $tuitionCreated = $this->postTuitionInstallments(
                            $student,
                            $enrollment,
                            $targetBatch,
                            $tuition,
                            $dueOnStr,
                        );
                    }
                }
            }

            $fundCreated = $this->postFundRows($student, $enrollment, $targetBatch, $fundRows, $dueOnStr);

            return [
                'enrollment' => $enrollment->fresh(),
                'tuition_lines_created' => $tuitionCreated,
                'fund_lines_created' => $fundCreated,
                'tuition_skipped' => $tuitionSkipped,
            ];
        });
    }

    /**
     * @param  array{gross: int, discount: int, final: int}  $tuition
     */
    private function postTuitionInstallments(
        Student $student,
        StudentBatchEnrollment $enrollment,
        Batch $batch,
        array $tuition,
        ?string $dueOn,
    ): int {
        $parts = StudentAdmissionFeeSnapshot::splitInstallmentsThreeWayFromCents($tuition['final']);
        if ($parts === null || $parts === []) {
            return 0;
        }

        $posted = 0;
        $baseTitle = 'Semester tuition';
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
                'institute_id' => (int) $student->institute_id,
                'student_id' => $student->id,
                'enrollment_id' => $enrollment->id,
                'batch_id' => $batch->id,
                'fee_package_id' => null,
                'source' => 'semester_installment',
                'title' => $baseTitle.' – '.$instLabel,
                'due_on' => $dueOn,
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
                    'advance_semester_billing' => true,
                    'seeded_from_enrollment_id' => $student->currentEnrollment?->id,
                ],
            ]);
            $this->ledger->postCharge($charge);
            $posted++;
        }

        return $posted;
    }

    /**
     * @param  list<array{fee_fund_id: int, amount?: string|float|null}>  $fundRows
     */
    private function postFundRows(
        Student $student,
        StudentBatchEnrollment $enrollment,
        Batch $batch,
        array $fundRows,
        ?string $dueOn,
    ): int {
        $posted = 0;
        $instituteId = (int) $student->institute_id;

        foreach ($fundRows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $fundId = (int) ($row['fee_fund_id'] ?? 0);
            if ($fundId <= 0) {
                continue;
            }
            $fund = FeeFund::query()
                ->where('institute_id', $instituteId)
                ->whereKey($fundId)
                ->where('is_active', true)
                ->first();
            if ($fund === null) {
                continue;
            }

            $alreadyOpen = FeeCharge::query()
                ->where('student_id', $student->id)
                ->where('enrollment_id', $enrollment->id)
                ->where('fee_fund_id', $fund->id)
                ->whereIn('status', ['open', 'partial'])
                ->exists();
            if ($alreadyOpen) {
                continue;
            }

            $amount = $row['amount'] ?? null;
            $cents = MoneyAmount::parseToCents($amount);
            if ($cents === null || $cents <= 0) {
                $cents = MoneyAmount::parseToCents(trim((string) ($fund->default_amount ?? '')));
            }
            if ($cents === null || $cents <= 0) {
                continue;
            }

            $charge = FeeCharge::query()->create([
                'institute_id' => $instituteId,
                'student_id' => $student->id,
                'enrollment_id' => $enrollment->id,
                'batch_id' => $batch->id,
                'fee_fund_id' => $fund->id,
                'source' => 'fund',
                'title' => $fund->name,
                'due_on' => $dueOn,
                'amount' => MoneyAmount::centsToDecimal($cents),
                'paid_amount' => 0,
                'status' => 'open',
                'meta' => [
                    'advance_semester_billing' => true,
                ],
            ]);
            $this->ledger->postCharge($charge);
            $posted++;
        }

        return $posted;
    }
}
