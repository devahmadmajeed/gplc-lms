<?php

namespace App\Services;

use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Support\MoneyAmount;
use App\Support\StudentFeeCache;
use App\Support\StudentRoll;
use App\Support\StudentSearch;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class StudentFeePickerService
{
    public const SEARCH_LIMIT = 25;

    public const BROWSE_LIMIT = 50;

    /**
     * @return list<array<string, mixed>>
     */
    public function searchRows(
        int $instituteId,
        ?int $batchId,
        string $q,
        int $limit,
        bool $includeBatchId = false,
    ): array {
        $query = StudentBatchEnrollment::query()
            ->select('student_batch_enrollments.*')
            ->selectRaw('COALESCE(fee_outstanding.outstanding, 0) as outstanding_total')
            ->leftJoinSub(
                $this->outstandingSubquery($instituteId),
                'fee_outstanding',
                'fee_outstanding.student_id',
                '=',
                'student_batch_enrollments.student_id',
            );
        StudentSearch::joinActiveStudentsOnEnrollment($query, $instituteId)
            ->where('student_batch_enrollments.status', 'active')
            ->whereNull('student_batch_enrollments.left_on')
            ->with([
                'student:id,institute_id,full_name,admission_no',
                'batch:id,institute_id,academic_year_id,academic_level_id,semester_term,name',
                'batch.academicLevel',
                'batch.academicYear',
            ]);

        if ($batchId !== null) {
            $query->where('student_batch_enrollments.batch_id', $batchId);
        }

        if ($q !== '') {
            StudentSearch::applyToEnrollmentQuery($query, $q, joinedStudents: true);
        }

        return $query
            ->orderByRollNo()
            ->limit($limit)
            ->get()
            ->map(fn (StudentBatchEnrollment $enrollment): array => $this->enrollmentToRow($enrollment, $includeBatchId))
            ->values()
            ->all();
    }

    /**
     * Institute-wide student search for the operations workspace (active students, any enrollment).
     *
     * @return list<array<string, mixed>>
     */
    public function searchOperationsRows(int $instituteId, string $q, int $limit): array
    {
        $q = trim($q);
        if ($q === '' || mb_strlen($q) < StudentSearch::MIN_LENGTH) {
            return [];
        }

        $students = Student::query()
            ->select('students.*')
            ->selectRaw('COALESCE(fee_outstanding.outstanding, 0) as outstanding_total')
            ->leftJoinSub(
                $this->outstandingSubquery($instituteId),
                'fee_outstanding',
                'fee_outstanding.student_id',
                '=',
                'students.id',
            )
            ->where('students.institute_id', $instituteId)
            ->where('students.is_active', true);
        StudentSearch::applyToStudentQuery($students, $q, ['institute_id' => $instituteId]);
        $students = $students
            ->with([
                'currentEnrollment.batch.academicLevel',
                'currentEnrollment.batch.academicYear',
                'enrollments' => fn ($enrollmentQuery) => $enrollmentQuery
                    ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                    ->orderByDesc('enrolled_on')
                    ->limit(1)
                    ->with(['batch.academicLevel', 'batch.academicYear']),
            ])
            ->orderBy('students.full_name')
            ->limit($limit)
            ->get();

        return $students
            ->map(function (Student $student): array {
                $enrollment = $student->currentEnrollment ?? $student->enrollments->first();
                $outstanding = round((float) ($student->getAttribute('outstanding_total') ?? 0), 2);

                return [
                    'student_id' => $student->id,
                    'full_name' => $student->full_name,
                    'roll_no' => $enrollment?->roll_no ?? '',
                    'roll_display' => StudentRoll::display($enrollment?->roll_no ?? ''),
                    'admission_no' => $student->admission_no,
                    'section_label' => $enrollment?->batch?->displayLabel(),
                    'enrollment_status' => $enrollment?->status,
                    'outstanding' => $outstanding,
                    'outstanding_display' => MoneyAmount::formatMoneyDisplay($outstanding),
                ];
            })
            ->values()
            ->all();
    }

    public function outstandingTotal(int $instituteId, int $studentId): float
    {
        return StudentFeeCache::rememberOutstanding(
            $instituteId,
            $studentId,
            fn (): float => $this->computeOutstandingTotal($instituteId, $studentId),
        );
    }

    /**
     * @param  list<int>  $studentIds
     * @return array<int, float>
     */
    public function outstandingTotalsForStudents(int $instituteId, array $studentIds): array
    {
        $studentIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => (int) $id, $studentIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($studentIds === []) {
            return [];
        }

        if (count($studentIds) === 1) {
            $studentId = $studentIds[0];

            return [$studentId => $this->outstandingTotal($instituteId, $studentId)];
        }

        return $this->computeOutstandingTotalsBatch($instituteId, $studentIds);
    }

    private function computeOutstandingTotal(int $instituteId, int $studentId): float
    {
        return round((float) FeeCharge::query()
            ->where('institute_id', $instituteId)
            ->where('student_id', $studentId)
            ->whereIn('status', ['open', 'partial'])
            ->sum(DB::raw($this->pendingAmountSqlExpression())), 2);
    }

    /**
     * @param  list<int>  $studentIds
     * @return array<int, float>
     */
    private function computeOutstandingTotalsBatch(int $instituteId, array $studentIds): array
    {
        $rows = FeeCharge::query()
            ->select('student_id')
            ->selectRaw('SUM('.$this->pendingAmountSqlExpression().') as outstanding')
            ->where('institute_id', $instituteId)
            ->whereIn('student_id', $studentIds)
            ->whereIn('status', ['open', 'partial'])
            ->groupBy('student_id')
            ->pluck('outstanding', 'student_id');

        $totals = [];
        foreach ($studentIds as $studentId) {
            $totals[$studentId] = round((float) ($rows[$studentId] ?? 0), 2);
        }

        return $totals;
    }

    private function outstandingSubquery(int $instituteId): QueryBuilder
    {
        return FeeCharge::query()
            ->select('student_id')
            ->selectRaw('SUM('.$this->pendingAmountSqlExpression().') as outstanding')
            ->where('institute_id', $instituteId)
            ->whereIn('status', ['open', 'partial'])
            ->groupBy('student_id')
            ->toBase();
    }

    private function pendingAmountSqlExpression(): string
    {
        return 'CASE WHEN amount - paid_amount > 0 THEN amount - paid_amount ELSE 0 END';
    }

    /**
     * @return array<string, mixed>
     */
    private function enrollmentToRow(StudentBatchEnrollment $enrollment, bool $includeBatchId): array
    {
        $outstanding = round((float) ($enrollment->getAttribute('outstanding_total') ?? 0), 2);

        $row = [
            'student_id' => $enrollment->student_id,
            'full_name' => $enrollment->student?->full_name ?? '',
            'roll_no' => $enrollment->roll_no,
            'roll_display' => StudentRoll::display($enrollment->roll_no),
            'admission_no' => $enrollment->student?->admission_no,
            'section_label' => $enrollment->batch?->displayLabel(),
            'outstanding' => $outstanding,
            'outstanding_display' => MoneyAmount::formatMoneyDisplay($outstanding),
        ];

        if ($includeBatchId) {
            $row['batch_id'] = (int) $enrollment->batch_id;
        }

        return $row;
    }
}
