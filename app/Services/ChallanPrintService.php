<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\FeeCharge;
use App\Support\FeeChargeLabel;
use App\Support\MoneyAmount;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;

/**
 * Builds challan line items for printing only (no persistence).
 */
final class ChallanPrintService
{
    /** @var list<string> */
    public const BATCH_HEADER_LABELS = [
        'Registration Fee',
        'Tuition Fee',
        'College Fund',
        'University Fee Share',
        'Pakistan Bar Council Fee',
        'Fine',
        'Exam Fee',
    ];

    /** @var list<string> */
    public const STUDENT_AUTO_LABELS = [
        'Registration Fee',
        'Tuition Fee',
        'College Fund',
        'PU Fee',
        'Pakistan Bar Council Fee',
        'Fine',
        'Exam Fee',
    ];

    /** @var array<string, list<string>> */
    private const HEAD_NEEDLES = [
        'Registration Fee' => ['registeration', 'registration'],
        'College Fund' => ['college fund', 'college fee'],
        'University Fee Share' => ['pu fees', 'pu fee', 'pu ', 'university fee share', 'university fee', 'university share'],
        'Pakistan Bar Council Fee' => ['pakistan bar', 'bar council', 'pbc '],
        'Fine' => ['fine', 'late fee'],
        'Exam Fee' => ['exam fee', 'examination fee'],
    ];

    /** @var array<string, string> */
    private const STUDENT_HEAD_DISPLAY = [
        'University Fee Share' => 'PU Fee',
    ];

    public function semesterLabelFromBatch(Batch $batch): string
    {
        return $batch->displayLabel();
    }

    public function challanNumberFromEnrollment(StudentBatchEnrollment $enrollment): string
    {
        $roll = trim((string) $enrollment->roll_no);

        return $roll !== '' ? $roll : 'ADM-'.$enrollment->student_id;
    }

    /**
     * @return list<array{label: string, amount: int}>
     */
    public function individualLinesFromForm(array $data): array
    {
        $map = [
            'Registration Fee' => $data['registration_fee'] ?? 0,
            'Tuition Fee' => $data['tuition_fee'] ?? 0,
            'College Fund' => $data['college_fund'] ?? 0,
            'PU Fee' => $data['pu_fee'] ?? 0,
            'Pakistan Bar Council Fee' => $data['pakistan_bar_fee'] ?? 0,
            'Fine' => $data['fine'] ?? 0,
            'Exam Fee' => $data['exam_fee'] ?? 0,
        ];
        $out = [];
        foreach ($map as $label => $raw) {
            $out[] = ['label' => $label, 'amount' => $this->wholeRupeesFromInput($raw)];
        }

        return $out;
    }

    /**
     * Batch challans: fixed heads; prior-semester unpaid + current semester dues per head.
     * Tuition on the current semester includes pending installments 1..$installmentUpTo.
     * The 2nd installment challan is half of the total unpaid tuition, in whole rupees.
     * Exam Fee sums all pending exam charges (any semester) and is always the last row.
     *
     * @return list<array{label: string, amount: int}>
     */
    public function batchHeaderLinesForEnrollment(
        StudentBatchEnrollment $enrollment,
        Batch $batch,
        int $installmentUpTo = 1,
    ): array {
        $installmentUpTo = max(1, min(3, $installmentUpTo));
        $enrollment->loadMissing('student');
        $student = $enrollment->student;
        if (! $student) {
            return $this->emptyBatchHeaderLines();
        }

        $amounts = array_fill_keys(self::BATCH_HEADER_LABELS, 0);

        foreach (self::BATCH_HEADER_LABELS as $head) {
            if ($head === 'Exam Fee') {
                continue;
            }
            if ($head === 'Tuition Fee' && $installmentUpTo === 2) {
                $amounts[$head] = $this->halfRupees(
                    $this->previousSemestersAmountForHead($student, $enrollment, $head)
                    + $this->currentSemesterTuitionRemaining($student, $enrollment),
                );

                continue;
            }
            $amounts[$head] = $this->previousSemestersAmountForHead($student, $enrollment, $head)
                + $this->currentSemesterAmountForHead($student, $enrollment, $head, $installmentUpTo);
        }

        $amounts['Exam Fee'] = $this->pendingExamFeeForBatchChallan($student, $enrollment);

        $lines = [];
        foreach (self::BATCH_HEADER_LABELS as $label) {
            $lines[] = ['label' => $label, 'amount' => max(0, (int) $amounts[$label])];
        }

        return $lines;
    }

    /**
     * @deprecated Use {@see batchHeaderLinesForEnrollment} for batch print.
     *
     * @return list<array{label: string, amount: int}>
     */
    public function batchLinesForEnrollment(
        StudentBatchEnrollment $enrollment,
        Batch $batch,
        int $installmentUpTo = 1,
    ): array {
        return $this->batchHeaderLinesForEnrollment($enrollment, $batch, $installmentUpTo);
    }

    public function totalForLines(array $lines): int
    {
        $total = 0;
        foreach ($lines as $row) {
            $total += MoneyAmount::wholeRupees($row['amount'] ?? 0);
        }

        return $total;
    }

    /**
     * Student portal: auto challan from ledger (print-only).
     * Tuition = all pending installments on prior semesters + installments 1..N on the selected semester.
     * For the 2nd installment, tuition is half of that total remaining, in whole rupees.
     * Funds = all pending non-tuition charges (any semester). Exam Fee is always the last row.
     *
     * @return list<array{label: string, amount: int}>
     */
    public function studentAutoLines(
        Student $student,
        StudentBatchEnrollment $selectedEnrollment,
        int $installmentUpTo = 1,
    ): array {
        $installmentUpTo = max(1, min(3, $installmentUpTo));

        $amounts = array_fill_keys(self::STUDENT_AUTO_LABELS, 0);
        $amounts['Tuition Fee'] = $this->studentAutoTuitionAmount($student, $selectedEnrollment, $installmentUpTo);

        foreach ($this->allPendingFundAmountsByHead($student) as $head => $amt) {
            $label = self::STUDENT_HEAD_DISPLAY[$head] ?? $head;
            if (! array_key_exists($label, $amounts)) {
                continue;
            }
            $amounts[$label] += $amt;
        }

        $lines = [];
        foreach (self::STUDENT_AUTO_LABELS as $label) {
            $lines[] = ['label' => $label, 'amount' => max(0, (int) $amounts[$label])];
        }

        return $lines;
    }

    private function studentAutoTuitionAmount(
        Student $student,
        StudentBatchEnrollment $selectedEnrollment,
        int $installmentUpTo,
    ): int {
        $enrollmentIds = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->orderBy('enrolled_on')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $selectedId = (int) $selectedEnrollment->id;
        $selectedIndex = array_search($selectedId, $enrollmentIds, true);
        $currentCap = $installmentUpTo === 2 ? null : $installmentUpTo;
        if ($selectedIndex === false) {
            $onlyCurrent = $this->pendingTuitionInstallmentsForEnrollment($student, $selectedId, $currentCap);

            return $installmentUpTo === 2 ? $this->halfRupees($onlyCurrent) : $onlyCurrent;
        }

        $total = 0;
        for ($i = 0; $i < $selectedIndex; $i++) {
            $total += $this->pendingTuitionInstallmentsForEnrollment($student, $enrollmentIds[$i], null);
        }
        $total += $this->pendingTuitionInstallmentsForEnrollment($student, $selectedId, $currentCap);

        return $installmentUpTo === 2 ? $this->halfRupees($total) : $total;
    }

    private function pendingTuitionInstallmentsForEnrollment(
        Student $student,
        int $enrollmentId,
        ?int $upToInstallment,
    ): int {
        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('enrollment_id', $enrollmentId)
            ->whereIn('status', ['open', 'partial'])
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();

        $total = 0;
        foreach ($charges as $charge) {
            if (! $this->isTuitionInstallmentCharge($charge)) {
                continue;
            }
            $instNum = $this->installmentNumberFromCharge($charge);
            if ($instNum === null) {
                $total += $this->remainingOnCharge($charge);

                continue;
            }
            if ($upToInstallment === null || $instNum <= $upToInstallment) {
                $total += $this->remainingOnCharge($charge);
            }
        }

        return $total;
    }

    /**
     * Whole-rupee half used for the 2nd installment challan.
     * The extra rupee stays on this challan, same as an installment split: 10003 → 5002 now, 5001 left.
     */
    private function halfRupees(int $amount): int
    {
        if ($amount <= 0) {
            return 0;
        }

        return intdiv($amount + 1, 2);
    }

    /**
     * @return array<string, int>
     */
    private function allPendingFundAmountsByHead(Student $student): array
    {
        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ['open', 'partial'])
            ->with('fund')
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();

        $amounts = [];
        foreach ($charges as $charge) {
            if ($this->isTuitionInstallmentCharge($charge)) {
                continue;
            }
            $head = $this->challanHeadForCharge($charge);
            if ($head === null || $head === 'Tuition Fee') {
                continue;
            }
            $amounts[$head] = ($amounts[$head] ?? 0) + $this->remainingOnCharge($charge);
        }

        return $amounts;
    }

    private function installmentNumberFromCharge(FeeCharge $charge): ?int
    {
        $meta = is_array($charge->meta) ? $charge->meta : [];
        foreach (['installment_label', 'installment'] as $key) {
            if (! empty($meta[$key]) && preg_match('/installment\s*(\d+)/i', (string) $meta[$key], $m) === 1) {
                return (int) $m[1];
            }
        }

        $title = (string) ($charge->title ?? '');
        if ($title !== '' && preg_match('/installment\s*(\d+)/i', $title, $m) === 1) {
            return (int) $m[1];
        }

        $short = FeeChargeLabel::tuitionInstallmentShortLabel($charge);
        if ($short !== null && preg_match('/installment\s*(\d+)/i', $short, $m) === 1) {
            return (int) $m[1];
        }

        if (isset($meta['installment_index']) && is_numeric($meta['installment_index'])) {
            return (int) $meta['installment_index'] + 1;
        }

        $haystack = $this->chargeLabelHaystack($charge);
        if (preg_match('/installment\s*(\d+)/i', $haystack, $m) === 1) {
            return (int) $m[1];
        }

        return null;
    }

    /**
     * @return list<array{label: string, amount: float}>
     */
    private function emptyBatchHeaderLines(): array
    {
        $lines = [];
        foreach (self::BATCH_HEADER_LABELS as $label) {
            $lines[] = ['label' => $label, 'amount' => 0];
        }

        return $lines;
    }

    private function pendingExamFeeForBatchChallan(Student $student, StudentBatchEnrollment $enrollment): int
    {
        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ['open', 'partial'])
            ->with('fund')
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();

        $total = 0;
        foreach ($charges as $charge) {
            if ($this->challanHeadForCharge($charge) === 'Exam Fee') {
                $total += $this->remainingOnCharge($charge);
            }
        }

        if ($total > 0) {
            return $total;
        }

        if (! $this->studentHasAnyChargeForHead($student, 'Exam Fee')) {
            return $this->admissionAmountForHead($student, 'Exam Fee');
        }

        return 0;
    }

    private function studentHasAnyChargeForHead(Student $student, string $head): bool
    {
        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->with('fund')
            ->get();

        foreach ($charges as $charge) {
            if ($this->challanHeadForCharge($charge) === $head) {
                return true;
            }
        }

        return false;
    }

    private function previousSemestersAmountForHead(
        Student $student,
        StudentBatchEnrollment $currentEnrollment,
        string $head,
    ): int {
        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('enrollment_id', '!=', $currentEnrollment->id)
            ->whereIn('status', ['open', 'partial'])
            ->with('fund')
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();

        $total = 0;
        foreach ($charges as $charge) {
            if ($this->challanHeadForCharge($charge) !== $head) {
                continue;
            }
            if ($head === 'Tuition Fee' && ! $this->isTuitionInstallmentCharge($charge)) {
                continue;
            }
            $total += $this->remainingOnCharge($charge);
        }

        return $total;
    }

    private function currentSemesterAmountForHead(
        Student $student,
        StudentBatchEnrollment $enrollment,
        string $head,
        int $installmentUpTo = 1,
    ): int {
        if ($head === 'Tuition Fee') {
            return $this->currentSemesterTuitionUpToInstallment($student, $enrollment, $installmentUpTo);
        }

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('enrollment_id', $enrollment->id)
            ->whereIn('status', ['open', 'partial'])
            ->with('fund')
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();

        foreach ($charges as $charge) {
            if ($this->challanHeadForCharge($charge) !== $head) {
                continue;
            }
            if ($head === 'Fine') {
                return $this->remainingOnCharge($charge);
            }

            return $this->remainingOnCharge($charge);
        }

        if ($this->enrollmentHasChargeForHead($enrollment, $head)) {
            return 0.0;
        }

        return $this->admissionAmountForHead($student, $head);
    }

    private function currentSemesterTuitionUpToInstallment(
        Student $student,
        StudentBatchEnrollment $enrollment,
        int $installmentUpTo,
    ): int {
        $installmentUpTo = max(1, min(3, $installmentUpTo));
        $fromCharges = $this->pendingTuitionInstallmentsForEnrollment(
            $student,
            (int) $enrollment->id,
            $installmentUpTo,
        );
        if ($fromCharges > 0) {
            return $fromCharges;
        }

        if ($this->enrollmentHasAnyTuitionInstallmentCharge($enrollment)) {
            return 0;
        }

        return $this->admissionTuitionUpToInstallment($student, $installmentUpTo);
    }

    /** All unpaid tuition installments on this semester, or the full admission split when none are posted. */
    private function currentSemesterTuitionRemaining(Student $student, StudentBatchEnrollment $enrollment): int
    {
        $fromCharges = $this->pendingTuitionInstallmentsForEnrollment($student, (int) $enrollment->id, null);
        if ($fromCharges > 0) {
            return $fromCharges;
        }

        if ($this->enrollmentHasAnyTuitionInstallmentCharge($enrollment)) {
            return 0;
        }

        return $this->admissionTuitionUpToInstallment($student, 3);
    }

    private function enrollmentHasAnyTuitionInstallmentCharge(StudentBatchEnrollment $enrollment): bool
    {
        return FeeCharge::query()
            ->where('student_id', $enrollment->student_id)
            ->where('enrollment_id', $enrollment->id)
            ->where(function ($query): void {
                $query->where('source', 'semester_installment')
                    ->orWhere('source', 'admission_installment');
            })
            ->exists();
    }

    private function admissionTuitionUpToInstallment(Student $student, int $upTo): int
    {
        $upTo = max(1, min(3, $upTo));
        $rows = $student->admission_installments;
        if (! is_array($rows) || $rows === []) {
            return $upTo === 1 ? $this->firstInstallmentAmountFromAdmission($student) : 0;
        }

        $total = 0;
        $seen = 0;
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $seen++;
            if ($seen > $upTo) {
                break;
            }
            $total += $this->wholeRupeesFromInput($row['amount'] ?? 0);
        }

        return $total;
    }

    private function remainingOnCharge(FeeCharge $charge): int
    {
        $amountRupees = MoneyAmount::wholeRupees($charge->amount);
        $paidRupees = MoneyAmount::wholeRupees($charge->paid_amount);

        return max(0, $amountRupees - $paidRupees);
    }

    private function challanHeadForCharge(FeeCharge $charge): ?string
    {
        if ($this->isFineCharge($charge)) {
            return 'Fine';
        }

        if ($this->isTuitionInstallmentCharge($charge)) {
            return 'Tuition Fee';
        }

        $haystack = $this->chargeLabelHaystack($charge);

        foreach (self::HEAD_NEEDLES as $head => $needles) {
            if ($head === 'Fine') {
                continue;
            }
            foreach ($needles as $needle) {
                if ($needle !== '' && str_contains($haystack, $needle)) {
                    return $head;
                }
            }
        }

        return null;
    }

    private function chargeLabelHaystack(FeeCharge $charge): string
    {
        $parts = [
            strtolower(trim((string) $charge->title)),
            strtolower(trim((string) $charge->source)),
            strtolower(trim((string) $charge->fund?->name)),
        ];
        $meta = is_array($charge->meta) ? $charge->meta : [];
        if (! empty($meta['installment_label'])) {
            $parts[] = strtolower((string) $meta['installment_label']);
        }

        return implode(' ', array_filter($parts));
    }

    private function isFineCharge(FeeCharge $charge): bool
    {
        $haystack = $this->chargeLabelHaystack($charge);

        return str_contains($haystack, 'fine') || str_contains($haystack, 'late fee');
    }

    private function isTuitionInstallmentCharge(FeeCharge $charge): bool
    {
        if ($charge->fee_fund_id !== null) {
            return false;
        }
        $src = (string) $charge->source;

        return $src === 'semester_installment'
            || $src === 'admission_installment'
            || (str_contains($src, 'installment') && ! str_contains($src, 'fund'));
    }

    private function enrollmentHasChargeForHead(StudentBatchEnrollment $enrollment, string $head): bool
    {
        $charges = FeeCharge::query()
            ->where('student_id', $enrollment->student_id)
            ->where('enrollment_id', $enrollment->id)
            ->with('fund')
            ->get();

        foreach ($charges as $charge) {
            if ($this->challanHeadForCharge($charge) === $head) {
                return true;
            }
        }

        return false;
    }

    private function admissionAmountForHead(Student $student, string $head): int
    {
        $needles = self::HEAD_NEEDLES[$head] ?? [];

        return $this->admissionFundAmountFromLabels($student, $needles);
    }

    private function firstInstallmentAmountFromAdmission(Student $student): int
    {
        $rows = $student->admission_installments;
        if (! is_array($rows) || $rows === []) {
            return 0;
        }
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $label = strtolower((string) ($row['label'] ?? ''));
            if (str_contains($label, 'installment 1')) {
                return $this->wholeRupeesFromInput($row['amount'] ?? 0);
            }
        }
        $first = $rows[0] ?? null;

        return is_array($first) ? $this->wholeRupeesFromInput($first['amount'] ?? 0) : 0;
    }

    /**
     * @param  array<int, string>  $lowerNeedles
     */
    private function admissionFundAmountFromLabels(Student $student, array $lowerNeedles): int
    {
        foreach ($student->admission_fund_rows ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $label = strtolower(trim((string) ($row['label'] ?? '')));
            foreach ($lowerNeedles as $n) {
                if ($label !== '' && str_contains($label, $n)) {
                    return $this->wholeRupeesFromInput($row['amount'] ?? 0);
                }
            }
        }

        return 0;
    }

    private function wholeRupeesFromInput(mixed $raw): int
    {
        return MoneyAmount::wholeRupees($raw);
    }
}
