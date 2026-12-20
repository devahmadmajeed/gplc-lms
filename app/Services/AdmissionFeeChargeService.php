<?php

namespace App\Services;

use App\Models\FeeCharge;
use App\Models\FeeFund;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\StudentBatchTransfer;
use App\Support\MoneyAmount;
use App\Support\StudentAdmissionFeeSnapshot;

/**
 * Turns admission wizard snapshot (funds + 3-way tuition split) into ledger {@see FeeCharge} rows
 * so the fee record due table matches what was agreed at admission.
 */
class AdmissionFeeChargeService
{
    public function __construct(
        private FeeLedgerService $ledger,
    ) {}

    /**
     * True when semester tuition is already posted as non-carry-forward lines on this enrollment.
     */
    public static function semesterTuitionBlocksAdmissionInstallmentSeed(StudentBatchEnrollment $enrollment): bool
    {
        $rows = FeeCharge::query()
            ->where('student_id', $enrollment->student_id)
            ->where('enrollment_id', $enrollment->id)
            ->whereIn('source', ['monthly_tuition', 'semester_installment', 'admission_installment'])
            ->get(['meta']);

        return $rows->contains(static function (FeeCharge $charge): bool {
            $meta = is_array($charge->meta) ? $charge->meta : [];

            return ! isset($meta['carried_forward_from_enrollment_id']);
        });
    }

    /**
     * @param  bool  $fundsOnly  When true, only post admission fund lines (skip tuition installments). Used when semester tuition is already on this enrollment.
     * @param  bool  $upsertExisting  When true, update unpaid existing lines on this enrollment (student profile edit).
     */
    public function syncAdmissionCharges(
        Student $student,
        StudentBatchEnrollment $enrollment,
        bool $fundsOnly = false,
        bool $upsertExisting = false,
        bool $refreshStudent = true,
    ): void {
        if ($refreshStudent) {
            $student->refresh();
        }
        $instituteId = (int) $student->institute_id;
        $batchId = (int) $enrollment->batch_id;

        $skipFundsOnTransferredEnrollment = StudentBatchTransfer::query()
            ->where('to_enrollment_id', $enrollment->id)
            ->exists();

        if (! $skipFundsOnTransferredEnrollment) {
            foreach ($student->admission_fund_rows ?? [] as $idx => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $fundId = isset($row['fee_fund_id']) ? (int) $row['fee_fund_id'] : 0;
                $label = trim((string) ($row['label'] ?? '')) ?: 'Semester fund';

                $fund = null;
                if ($fundId > 0) {
                    $fund = FeeFund::query()
                        ->where('institute_id', $instituteId)
                        ->whereKey($fundId)
                        ->first();
                }

                $cents = MoneyAmount::parseToCents($row['amount'] ?? '');
                if ($fund !== null && ($cents === null || $cents <= 0)) {
                    $cents = MoneyAmount::parseToCents(trim((string) ($fund->default_amount ?? ''))) ?? 0;
                }
                if ($cents === null || $cents <= 0) {
                    continue;
                }
                $amountStr = MoneyAmount::centsToDecimal($cents);

                if ($fund === null) {
                    $lineRef = 'enr:'.$enrollment->id.':fund:'.$idx;
                    $existing = $this->findFundCharge($student->id, $enrollment->id, $lineRef, null);
                    if ($existing !== null) {
                        if ($upsertExisting) {
                            $this->updateFundChargeIfAllowed($existing, $amountStr, $lineRef, $label);
                        }

                        continue;
                    }
                    $fund = FeeFund::query()->firstOrCreate(
                        ['institute_id' => $instituteId, 'name' => $label],
                        ['default_amount' => $amountStr, 'is_active' => true]
                    );
                    if ($this->admissionFundLineExists($student->id, $enrollment->id, $lineRef, (int) $fund->id)) {
                        if ($upsertExisting) {
                            $existing = $this->findFundCharge($student->id, $enrollment->id, $lineRef, (int) $fund->id);
                            if ($existing !== null) {
                                $this->updateFundChargeIfAllowed($existing, $amountStr, $lineRef, $fund->name);
                            }
                        }

                        continue;
                    }
                } else {
                    $lineRef = 'enr:'.$enrollment->id.':fund_id:'.$fund->id;
                    $existing = $this->findFundCharge($student->id, $enrollment->id, $lineRef, (int) $fund->id);
                    if ($existing !== null) {
                        if ($upsertExisting) {
                            $this->updateFundChargeIfAllowed($existing, $amountStr, $lineRef, $fund->name);
                        }

                        continue;
                    }
                }

                $title = $fund->name;
                $charge = FeeCharge::query()->create([
                    'institute_id' => $instituteId,
                    'student_id' => $student->id,
                    'enrollment_id' => $enrollment->id,
                    'batch_id' => $batchId,
                    'fee_package_id' => null,
                    'fee_fund_id' => $fund->id,
                    'source' => 'fund',
                    'title' => $title,
                    'due_on' => $enrollment->enrolled_on,
                    'amount' => $amountStr,
                    'paid_amount' => 0,
                    'status' => 'open',
                    'meta' => [
                        'admission_seed' => true,
                        'line_ref' => $lineRef,
                    ],
                ]);
                $this->ledger->postCharge($charge);
            }
        }

        if ($fundsOnly) {
            return;
        }

        $tuple = $this->resolveTuitionTupleForEnrollment($student, $enrollment);
        if ($tuple === null) {
            return;
        }

        [$grossCents, $discountCents, $finalCents] = $tuple;
        $installmentRows = $grossCents > 0 && $finalCents <= 0
            ? StudentAdmissionFeeSnapshot::fullWaiverInstallmentParts()
            : ($student->admission_installments ?? []);

        $this->postTuitionInstallmentLines(
            $student,
            $enrollment,
            $grossCents,
            $discountCents,
            $finalCents,
            $installmentRows,
            ['admission_seed' => true],
            $upsertExisting,
        );
    }

    /**
     * Ensures semester tuition installment lines exist on the ledger when package figures are known
     * (including 100% concession / zero final fee).
     */
    /**
     * @param  list<int>  $enrollmentIds
     * @return array<int, true>
     */
    public function enrollmentIdsWithInstallmentTuition(int $studentId, array $enrollmentIds): array
    {
        $enrollmentIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => (int) $id, $enrollmentIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($enrollmentIds === []) {
            return [];
        }

        return FeeCharge::query()
            ->where('student_id', $studentId)
            ->whereIn('enrollment_id', $enrollmentIds)
            ->whereIn('source', ['semester_installment', 'admission_installment'])
            ->whereNull('fee_fund_id')
            ->distinct()
            ->pluck('enrollment_id')
            ->mapWithKeys(static fn (mixed $id): array => [(int) $id => true])
            ->all();
    }

    public function ensureTuitionLedgerLines(Student $student, StudentBatchEnrollment $enrollment): void
    {
        if ($this->enrollmentHasInstallmentTuition($enrollment)) {
            return;
        }

        $tuple = $this->resolveTuitionTupleForEnrollment($student, $enrollment);
        if ($tuple === null) {
            return;
        }

        [$grossCents, $discountCents, $finalCents] = $tuple;
        if ($grossCents <= 0) {
            return;
        }

        $installmentRows = $finalCents <= 0
            ? StudentAdmissionFeeSnapshot::fullWaiverInstallmentParts()
            : (StudentAdmissionFeeSnapshot::splitInstallmentsThreeWayFromCents($finalCents) ?? []);

        if ($installmentRows === []) {
            return;
        }

        $this->postTuitionInstallmentLines(
            $student,
            $enrollment,
            $grossCents,
            $discountCents,
            $finalCents,
            $installmentRows,
            ['admission_seed' => (int) ($student->currentEnrollment?->id ?? 0) === (int) $enrollment->id],
            false,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $installmentRows
     * @param  array<string, mixed>  $extraMeta
     */
    private function postTuitionInstallmentLines(
        Student $student,
        StudentBatchEnrollment $enrollment,
        int $grossCents,
        int $discountCents,
        int $finalCents,
        array $installmentRows,
        array $extraMeta = [],
        bool $upsertExisting = false,
    ): void {
        $instituteId = (int) $student->institute_id;
        $batchId = (int) $enrollment->batch_id;
        $baseTitle = 'Semester tuition';
        $sharedMeta = array_merge([
            'semester_fee_base_title' => $baseTitle,
            'semester_fee_gross_cents' => $grossCents,
            'semester_fee_discount_cents' => $discountCents,
            'semester_fee_final_cents' => $finalCents,
        ], $extraMeta);

        foreach ($installmentRows as $idx => $row) {
            if (! is_array($row)) {
                continue;
            }
            $cents = MoneyAmount::parseToCents($row['amount'] ?? '');
            if ($cents === null || $cents < 0) {
                continue;
            }
            if ($cents === 0 && $finalCents > 0) {
                continue;
            }
            $amountStr = MoneyAmount::centsToDecimal($cents);
            $label = trim((string) ($row['label'] ?? '')) ?: 'Installment '.($idx + 1);
            $lineRef = 'enr:'.$enrollment->id.':inst:'.$idx;
            $existing = $this->findInstallmentCharge($student->id, $enrollment->id, $idx);
            if ($existing !== null) {
                if ($upsertExisting) {
                    $this->updateInstallmentChargeIfAllowed(
                        $existing,
                        $amountStr,
                        $baseTitle.' – '.$label,
                        array_merge($sharedMeta, [
                            'line_ref' => $lineRef,
                            'installment_index' => $idx,
                            'installment' => $label,
                            'installment_label' => $label,
                        ]),
                    );
                }

                continue;
            }

            $title = $baseTitle.' – '.$label;
            $charge = FeeCharge::query()->create([
                'institute_id' => $instituteId,
                'student_id' => $student->id,
                'enrollment_id' => $enrollment->id,
                'batch_id' => $batchId,
                'fee_package_id' => null,
                'fee_fund_id' => null,
                'source' => 'semester_installment',
                'title' => $title,
                'due_on' => $enrollment->enrolled_on,
                'amount' => $amountStr,
                'paid_amount' => 0,
                'status' => 'open',
                'meta' => array_merge($sharedMeta, [
                    'line_ref' => $lineRef,
                    'installment_index' => $idx,
                    'installment' => $label,
                    'installment_label' => $label,
                ]),
            ]);
            $this->ledger->postCharge($charge);
        }
    }

    private function enrollmentHasInstallmentTuition(StudentBatchEnrollment $enrollment): bool
    {
        return FeeCharge::query()
            ->where('student_id', $enrollment->student_id)
            ->where('enrollment_id', $enrollment->id)
            ->whereIn('source', ['semester_installment', 'admission_installment'])
            ->whereNull('fee_fund_id')
            ->exists();
    }

    /**
     * @return array{0: int, 1: int, 2: int}|null
     */
    private function resolveTuitionTupleForEnrollment(Student $student, StudentBatchEnrollment $enrollment): ?array
    {
        $charge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('enrollment_id', $enrollment->id)
            ->whereNull('fee_fund_id')
            ->whereIn('source', [
                'semester_installment',
                'admission_installment',
                'semester_fee',
                'monthly_tuition',
                'manual_batch_generate',
            ])
            ->orderByDesc('id')
            ->first();

        if ($charge !== null) {
            $meta = is_array($charge->meta) ? $charge->meta : [];
            $grossCents = isset($meta['semester_fee_gross_cents']) ? (int) $meta['semester_fee_gross_cents'] : null;
            $discountCents = isset($meta['semester_fee_discount_cents']) ? (int) $meta['semester_fee_discount_cents'] : null;
            $finalCents = isset($meta['semester_fee_final_cents']) ? (int) $meta['semester_fee_final_cents'] : null;

            if ($grossCents !== null || $discountCents !== null || $finalCents !== null) {
                if ($grossCents === null && $finalCents !== null) {
                    $grossCents = $finalCents + (int) ($discountCents ?? 0);
                }
                if ($finalCents === null && $grossCents !== null) {
                    $finalCents = max(0, $grossCents - (int) ($discountCents ?? 0));
                }

                return [
                    (int) ($grossCents ?? 0),
                    (int) ($discountCents ?? 0),
                    (int) ($finalCents ?? 0),
                ];
            }

            $amountCents = MoneyAmount::parseToCents((string) $charge->amount);
            if ($amountCents !== null && $amountCents >= 0) {
                return [$amountCents, 0, $amountCents];
            }
        }

        if ((int) ($student->currentEnrollment?->id ?? 0) !== (int) $enrollment->id) {
            return null;
        }

        $grossCents = MoneyAmount::parseToCents(trim((string) ($student->admission_tuition_total ?? '')));
        $discountCents = MoneyAmount::parseToCents(trim((string) ($student->admission_concession_amount ?? ''))) ?? 0;
        $finalCents = MoneyAmount::parseToCents(trim((string) ($student->admission_final_fee ?? '')));
        if ($grossCents === null && $finalCents !== null) {
            $grossCents = $finalCents + $discountCents;
        }
        if ($finalCents === null && $grossCents !== null) {
            $finalCents = max(0, $grossCents - $discountCents);
        }
        if ($grossCents === null || $grossCents <= 0) {
            return null;
        }
        if ($finalCents === null) {
            $finalCents = max(0, $grossCents - $discountCents);
        }

        return [$grossCents, $discountCents, $finalCents];
    }

    private function findInstallmentCharge(int $studentId, int $enrollmentId, int $installmentIndex): ?FeeCharge
    {
        $lineRef = 'enr:'.$enrollmentId.':inst:'.$installmentIndex;
        $byRef = FeeCharge::query()
            ->where('student_id', $studentId)
            ->where('enrollment_id', $enrollmentId)
            ->where('meta->line_ref', $lineRef)
            ->first();
        if ($byRef !== null) {
            return $byRef;
        }

        return FeeCharge::query()
            ->where('student_id', $studentId)
            ->where('enrollment_id', $enrollmentId)
            ->whereIn('source', ['semester_installment', 'admission_installment'])
            ->whereNull('fee_fund_id')
            ->where('meta->installment_index', $installmentIndex)
            ->orderByDesc('id')
            ->first();
    }

    private function findFundCharge(int $studentId, int $enrollmentId, string $lineRef, ?int $fundId): ?FeeCharge
    {
        $byRef = FeeCharge::query()
            ->where('student_id', $studentId)
            ->where('enrollment_id', $enrollmentId)
            ->where('meta->line_ref', $lineRef)
            ->first();
        if ($byRef !== null) {
            return $byRef;
        }

        if ($fundId !== null && $fundId > 0) {
            return FeeCharge::query()
                ->where('student_id', $studentId)
                ->where('enrollment_id', $enrollmentId)
                ->where('fee_fund_id', $fundId)
                ->where('source', 'fund')
                ->orderByDesc('id')
                ->first();
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function updateInstallmentChargeIfAllowed(
        FeeCharge $charge,
        string $amountStr,
        string $title,
        array $meta,
    ): void {
        if (! $this->chargeAmountEditable($charge)) {
            return;
        }

        $newAmount = (float) $amountStr;
        $charge->update([
            'title' => $title,
            'amount' => $amountStr,
            'currency' => 'gbp',
            'meta' => array_merge(is_array($charge->meta) ? $charge->meta : [], $meta),
            'status' => 'open',
        ]);
        $this->ledger->syncChargeAmount($charge->fresh(), $newAmount);
    }

    private function updateFundChargeIfAllowed(
        FeeCharge $charge,
        string $amountStr,
        string $lineRef,
        string $title,
    ): void {
        if (! $this->chargeAmountEditable($charge)) {
            return;
        }

        $newAmount = (float) $amountStr;
        $charge->update([
            'title' => $title,
            'amount' => $amountStr,
            'currency' => 'pkr',
            'meta' => array_merge(is_array($charge->meta) ? $charge->meta : [], [
                'admission_seed' => true,
                'line_ref' => $lineRef,
            ]),
            'status' => 'open',
        ]);
        $this->ledger->syncChargeAmount($charge->fresh(), $newAmount);
    }

    private function chargeAmountEditable(FeeCharge $charge): bool
    {
        if ((float) $charge->paid_amount > 0.009) {
            return false;
        }

        return ! $charge->allocations()
            ->whereHas('payment', fn ($payment) => $payment->whereNull('voided_at'))
            ->exists();
    }

    private function admissionFundLineExists(
        int $studentId,
        int $enrollmentId,
        string $lineRef,
        ?int $fundId = null,
    ): bool {
        return $this->findFundCharge($studentId, $enrollmentId, $lineRef, $fundId) !== null;
    }

    private function seedLineExists(int $studentId, int $enrollmentId, string $lineRef): bool
    {
        if (FeeCharge::query()
            ->where('student_id', $studentId)
            ->where('enrollment_id', $enrollmentId)
            ->where('meta->line_ref', $lineRef)
            ->exists()) {
            return true;
        }

        if (preg_match('/:inst:(\d+)$/', $lineRef, $matches) === 1) {
            return $this->findInstallmentCharge($studentId, $enrollmentId, (int) $matches[1]) !== null;
        }

        return false;
    }
}
