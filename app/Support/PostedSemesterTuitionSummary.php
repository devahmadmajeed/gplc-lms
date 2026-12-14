<?php

namespace App\Support;

use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use Illuminate\Support\Collection;

/**
 * Builds read-only summaries of posted semester tuition (ledger FeeCharge rows: semester_installment and legacy admission_installment seeds)
 * for student profile UIs. Admission JSON snapshots are separate; this reflects what was actually posted.
 */
final class PostedSemesterTuitionSummary
{
    /**
     * @return list<array{
     *     enrollment_id: int,
     *     placement_label: string,
     *     batch_id: int|null,
     *     class_line: string,
     *     gross: ?float,
     *     discount: ?float,
     *     final: ?float,
     *     concession_pct: ?float,
     *     installments: list<array{title: string, amount: float, due_on: ?string}>
     * }>
     */
    public static function forStudent(Student $student): array
    {
        $student->load([
            'enrollments' => fn ($q) => $q->orderBy('enrolled_on')->orderBy('id')->with('student'),
            'enrollments.batch.academicLevel',
            'enrollments.batch.academicYear',
        ]);

        $blocks = [];
        foreach ($student->enrollments as $enrollment) {
            foreach (self::batchGroupedBlocks($enrollment) as $b) {
                $b['enrollment_id'] = $enrollment->id;
                $b['placement_label'] = self::placementLabel($enrollment);
                $blocks[] = $b;
            }
        }

        return $blocks;
    }

    /**
     * Summary and ledger rows for one placement (batch), using the same cohort selection as {@see forStudent()}.
     *
     * @return array{summary: array<string, mixed>, charges: Collection<int, FeeCharge>}|null
     */
    public static function cohortForStudentBatch(Student $student, int $batchId, ?int $enrollmentId = null): ?array
    {
        $student->load([
            'enrollments' => fn ($q) => $q->orderBy('enrolled_on')->orderBy('id')->with('student'),
            'enrollments.batch.academicLevel',
            'enrollments.batch.academicYear',
        ]);

        $enrollments = $student->enrollments;
        if ($enrollmentId !== null) {
            $enrollments = $enrollments->where('id', $enrollmentId);
        }

        foreach ($enrollments as $enrollment) {
            $cohort = self::cohortForEnrollment($enrollment, $batchId);
            if ($cohort !== null) {
                return $cohort;
            }
        }

        return null;
    }

    /**
     * Posted tuition cohort for one enrollment (never mixed with another semester's charges).
     *
     * @return array{summary: array<string, mixed>, charges: Collection<int, FeeCharge>}|null
     */
    public static function cohortForEnrollment(
        StudentBatchEnrollment $enrollment,
        ?int $batchId = null,
        ?Collection $prefetchedCharges = null,
    ): ?array {
        $enrollment->loadMissing(['student', 'batch.academicLevel', 'batch.academicYear']);

        $targetBatchId = $batchId ?? (int) ($enrollment->batch_id ?? 0);
        $batchCharges = self::installmentChargesForEnrollment($enrollment, $targetBatchId, $prefetchedCharges);

        if ($batchCharges->isEmpty()) {
            return null;
        }

        $activeCharges = self::activeInstallmentCharges($batchCharges);
        if ($activeCharges->isEmpty()) {
            return null;
        }

        $summary = self::tuitionBlockForChargeCohort($activeCharges, $enrollment);
        $summary['enrollment_id'] = $enrollment->id;
        $summary['placement_label'] = self::placementLabel($enrollment);

        return [
            'summary' => $summary,
            'charges' => $activeCharges->sortBy(static function (FeeCharge $c): string {
                $meta = is_array($c->meta) ? $c->meta : [];
                $idx = isset($meta['installment_index']) ? (int) $meta['installment_index'] : 999;

                return str_pad((string) $idx, 4, '0', STR_PAD_LEFT).'-'.str_pad((string) $c->id, 10, '0', STR_PAD_LEFT);
            })->values(),
        ];
    }

    /**
     * @return Collection<int, FeeCharge>
     */
    private static function installmentChargesForEnrollment(
        StudentBatchEnrollment $enrollment,
        int $targetBatchId,
        ?Collection $prefetchedCharges = null,
    ): Collection {
        if ($prefetchedCharges !== null) {
            $charges = $prefetchedCharges
                ->filter(static function (FeeCharge $charge) use ($enrollment): bool {
                    return (int) $charge->student_id === (int) $enrollment->student_id
                        && (int) ($charge->enrollment_id ?? 0) === (int) $enrollment->id
                        && in_array((string) $charge->source, ['semester_installment', 'admission_installment'], true)
                        && $charge->fee_fund_id === null;
                })
                ->sortBy(static fn (FeeCharge $charge): int => (int) $charge->id)
                ->values();

            if ($targetBatchId > 0) {
                $batchCharges = $charges->where('batch_id', $targetBatchId)->values();
                if ($batchCharges->isNotEmpty()) {
                    return $batchCharges;
                }
            }

            return $charges;
        }

        $query = FeeCharge::query()
            ->where('student_id', $enrollment->student_id)
            ->where('enrollment_id', $enrollment->id)
            ->where(function ($q): void {
                $q->where('source', 'semester_installment')
                    ->orWhere('source', 'admission_installment');
            })
            ->whereNull('fee_fund_id')
            ->orderBy('id');

        $batchCharges = $targetBatchId > 0
            ? (clone $query)->where('batch_id', $targetBatchId)->get()
            : $query->get();

        if ($batchCharges->isEmpty() && $targetBatchId > 0) {
            $batchCharges = $query->get();
        }

        return $batchCharges;
    }

    /**
     * One active row per installment slot (newest charge wins), so package summaries stay correct
     * after revise discount when a paid installment amount did not change but others did.
     *
     * @param  Collection<int, FeeCharge>  $batchCharges
     * @return Collection<int, FeeCharge>
     */
    private static function activeInstallmentCharges(Collection $batchCharges): Collection
    {
        /** @var array<int, FeeCharge> $byIndex */
        $byIndex = [];
        foreach ($batchCharges as $charge) {
            $meta = is_array($charge->meta) ? $charge->meta : [];
            $idx = isset($meta['installment_index']) && is_numeric($meta['installment_index'])
                ? (int) $meta['installment_index']
                : (int) $charge->id;
            $existing = $byIndex[$idx] ?? null;
            if ($existing === null || (int) $charge->id > (int) $existing->id) {
                $byIndex[$idx] = $charge;
            }
        }

        return collect($byIndex)->sortKeys()->values();
    }

    /**
     * @return list<array{
     *     batch_id: int|null,
     *     class_line: string,
     *     gross: ?float,
     *     discount: ?float,
     *     final: ?float,
     *     concession_pct: ?float,
     *     installments: list<array{title: string, amount: float, due_on: ?string}>
     * }>
     */
    private static function batchGroupedBlocks(StudentBatchEnrollment $enrollment): array
    {
        $charges = FeeCharge::query()
            ->where('student_id', $enrollment->student_id)
            ->where('enrollment_id', $enrollment->id)
            ->where(function ($q): void {
                $q->where('source', 'semester_installment')
                    ->orWhere('source', 'admission_installment');
            })
            ->whereNull('fee_fund_id')
            ->with(['batch.academicLevel', 'batch.academicYear'])
            ->orderBy('id')
            ->get();

        if ($charges->isEmpty()) {
            return [];
        }

        /** @var Collection<int, Collection<int, FeeCharge>> $byBatch */
        $byBatch = $charges->groupBy(fn (FeeCharge $c) => (int) ($c->batch_id ?? 0));
        $sortedBatchKeys = $byBatch->keys()->sortBy(fn ($batchKey) => $byBatch->get($batchKey)->min('id'))->values();

        $out = [];
        foreach ($sortedBatchKeys as $batchKey) {
            /** @var Collection<int, FeeCharge> $batchCharges */
            $batchCharges = $byBatch->get($batchKey);
            $activeCharges = self::activeInstallmentCharges($batchCharges);
            if ($activeCharges->isEmpty()) {
                continue;
            }

            $out[] = self::tuitionBlockForChargeCohort($activeCharges, $enrollment);
        }

        return $out;
    }

    /**
     * @param  Collection<int, FeeCharge>  $batchCharges
     * @return array{
     *     batch_id: int|null,
     *     class_line: string,
     *     gross: ?float,
     *     discount: ?float,
     *     final: ?float,
     *     concession_pct: ?float,
     *     installments: list<array{title: string, amount: float, due_on: ?string}>
     * }
     */
    private static function tuitionBlockForChargeCohort(Collection $batchCharges, StudentBatchEnrollment $enrollment): array
    {
        $tupleSource = $batchCharges->sortByDesc(fn (FeeCharge $c): int => (int) $c->id)->first();
        $first = $tupleSource ?? $batchCharges->first();
        $meta = is_array($first->meta) ? $first->meta : [];

        $grossCents = isset($meta['semester_fee_gross_cents']) ? (int) $meta['semester_fee_gross_cents'] : null;
        $discountCents = isset($meta['semester_fee_discount_cents']) ? (int) $meta['semester_fee_discount_cents'] : null;
        $finalCents = isset($meta['semester_fee_final_cents']) ? (int) $meta['semester_fee_final_cents'] : null;

        $snapshotStudent = self::enrollmentUsesAdmissionSnapshot($enrollment)
            ? $enrollment->student
            : null;

        [$grossCents, $discountCents, $finalCents] = self::normalizeSemesterFeeCents(
            $grossCents,
            $discountCents,
            $finalCents,
            $snapshotStudent,
        );

        $gross = $grossCents !== null && $grossCents >= 0 ? (float) MoneyAmount::centsToDecimal($grossCents) : null;
        $discount = $discountCents !== null && $discountCents > 0
            ? (float) MoneyAmount::centsToDecimal($discountCents)
            : null;
        $final = $finalCents !== null && $finalCents >= 0 ? (float) MoneyAmount::centsToDecimal($finalCents) : null;

        $pct = null;
        if ($grossCents !== null && $grossCents > 0 && $discountCents !== null && $discountCents > 0) {
            $pct = round(100 * $discountCents / $grossCents, 2);
        }

        $installments = [];
        foreach ($batchCharges as $c) {
            $m = is_array($c->meta) ? $c->meta : [];
            $label = trim((string) ($m['installment_label'] ?? $m['installment'] ?? $c->title ?? 'Installment'));
            $installments[] = [
                'title' => $label !== '' ? $label : 'Installment',
                'amount' => (float) $c->amount,
                'due_on' => $c->due_on !== null ? LmsDate::format($c->due_on) : null,
            ];
        }

        $installmentTotalCents = (int) round((float) $batchCharges->sum(fn (FeeCharge $c): float => (float) $c->amount) * 100);
        $hasPostedTuple = $grossCents !== null && $finalCents !== null && $discountCents !== null && $discountCents > 0;
        if (
            $grossCents !== null
            && $installmentTotalCents > 0
            && $grossCents > $installmentTotalCents
            && (! $hasPostedTuple || ($finalCents !== null && $installmentTotalCents < $finalCents - 100))
        ) {
            // Installments were cut below the posted semester final (e.g. Update fee discount) without
            // refreshing the semester fee tuple — derive concession from current installment totals.
            $discountCents = $grossCents - $installmentTotalCents;
            $finalCents = $installmentTotalCents;
            $gross = $grossCents >= 0 ? (float) MoneyAmount::centsToDecimal($grossCents) : null;
            $discount = $discountCents > 0 ? (float) MoneyAmount::centsToDecimal($discountCents) : null;
            $final = $finalCents >= 0 ? (float) MoneyAmount::centsToDecimal($finalCents) : null;
            $pct = $grossCents > 0 && $discountCents > 0
                ? round(100 * $discountCents / $grossCents, 2)
                : null;
        }

        $batch = $first->batch;
        $classLine = $batch instanceof Batch ? $batch->displayLabel() : '—';

        return [
            'batch_id' => $first->batch_id,
            'class_line' => $classLine,
            'gross' => $gross,
            'discount' => $discount,
            'final' => $final,
            'concession_pct' => $pct,
            'installments' => $installments,
        ];
    }

    private static function placementLabel(StudentBatchEnrollment $enrollment): string
    {
        $batch = $enrollment->batch;

        return $batch !== null ? $batch->displayLabel() : 'Enrollment #'.$enrollment->id;
    }

    /**
     * Fill missing semester fee tuple fields and derive concession when gross/final differ.
     *
     * @return array{0: ?int, 1: ?int, 2: ?int}
     */
    private static function enrollmentUsesAdmissionSnapshot(StudentBatchEnrollment $enrollment): bool
    {
        return (string) $enrollment->status === 'active' && $enrollment->left_on === null;
    }

    private static function normalizeSemesterFeeCents(
        ?int $grossCents,
        ?int $discountCents,
        ?int $finalCents,
        ?Student $snapshotStudent = null,
    ): array {
        if ($snapshotStudent !== null) {
            $g = MoneyAmount::parseToCents(trim((string) ($snapshotStudent->admission_tuition_total ?? '')));
            $d = MoneyAmount::parseToCents(trim((string) ($snapshotStudent->admission_concession_amount ?? ''))) ?? 0;
            $f = MoneyAmount::parseToCents(trim((string) ($snapshotStudent->admission_final_fee ?? '')));
            if ($g === null && $f !== null) {
                $g = $f + $d;
            }
            if ($f === null && $g !== null) {
                $f = max(0, $g - $d);
            }

            if ($grossCents === null && $discountCents === null && $finalCents === null) {
                $grossCents = $g;
                $discountCents = $d;
                $finalCents = $f;
            } else {
                $grossCents ??= $g;
                $finalCents ??= $f;
            }

            if ($grossCents !== null && $finalCents !== null && $grossCents === $finalCents && $d > 0 && $f !== null && $f < $grossCents) {
                $discountCents = $d;
                $finalCents = $f;
            }
        }

        if ($grossCents !== null && $finalCents !== null && $grossCents > $finalCents) {
            $derivedDiscount = $grossCents - $finalCents;
            if ($discountCents === null || $discountCents <= 0) {
                $discountCents = $derivedDiscount;
            }
        }

        if ($grossCents !== null && $discountCents !== null && $finalCents === null) {
            $finalCents = max(0, $grossCents - $discountCents);
        }

        if ($finalCents !== null && $discountCents !== null && $grossCents === null) {
            $grossCents = $finalCents + $discountCents;
        }

        if (($discountCents === null || $discountCents <= 0) && $snapshotStudent !== null) {
            $admissionDiscount = MoneyAmount::parseToCents(trim((string) ($snapshotStudent->admission_concession_amount ?? ''))) ?? 0;
            $admissionFinal = MoneyAmount::parseToCents(trim((string) ($snapshotStudent->admission_final_fee ?? '')));
            if ($admissionDiscount > 0) {
                $discountCents = $admissionDiscount;
                if ($grossCents !== null) {
                    if ($admissionFinal !== null && $admissionFinal < $grossCents) {
                        $finalCents = $admissionFinal;
                    } elseif ($finalCents === null || $finalCents >= $grossCents) {
                        $finalCents = max(0, $grossCents - $admissionDiscount);
                    }
                }
            }
        }

        return [$grossCents, $discountCents, $finalCents];
    }
}
