<?php

namespace App\Support;

use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use Illuminate\Database\Eloquent\Builder;

/**
 * Fast, consistent student text matching for live search across the LMS.
 *
 * Prefer enrollment joins + indexed columns over whereHas() correlated subqueries.
 */
final class StudentSearch
{
    public const MIN_LENGTH = 2;

    public static function trimmed(string $q): string
    {
        return trim($q);
    }

    public static function isQueryable(string $q): bool
    {
        return mb_strlen(self::trimmed($q)) >= self::MIN_LENGTH;
    }

    public static function likePattern(string $q): string
    {
        return '%'.addcslashes(self::trimmed($q), '%_\\').'%';
    }

    public static function normalizedRoll(string $q): string
    {
        return StudentRoll::normalize(self::trimmed($q));
    }

    /**
     * @param  list<int>|null  $batchIds
     */
    public static function rollMatchStudentIdsSubquery(
        string $q,
        ?array $batchIds = null,
        ?int $instituteId = null,
    ): Builder {
        $like = self::likePattern($q);
        $normRoll = self::normalizedRoll($q);

        return StudentBatchEnrollment::query()
            ->select('student_id')
            ->when(
                $instituteId !== null,
                fn (Builder $query): Builder => $query->whereIn(
                    'student_id',
                    Student::query()->select('id')->where('institute_id', $instituteId),
                ),
            )
            ->when(
                $batchIds !== null && $batchIds !== [],
                fn (Builder $query): Builder => $query->whereIn('batch_id', $batchIds),
            )
            ->where(function (Builder $enrollment) use ($like, $normRoll): void {
                $enrollment->where('roll_no', 'like', $like);
                if ($normRoll !== '') {
                    $enrollment->orWhere('roll_no', $normRoll);
                }
            });
    }

    /**
     * Match on a Student query: name/admission (+ optional cnic/phones) or roll via subquery.
     *
     * @param  array{
     *     include_cnic?: bool,
     *     include_phones?: bool,
     *     batch_ids?: list<int>|null,
     *     institute_id?: int|null,
     * }  $options
     */
    public static function applyToStudentQuery(Builder $query, string $q, array $options = []): void
    {
        $q = self::trimmed($q);
        if ($q === '' || ! self::isQueryable($q)) {
            return;
        }

        $like = self::likePattern($q);
        $instituteId = isset($options['institute_id']) ? (int) $options['institute_id'] : null;
        $batchIds = $options['batch_ids'] ?? null;
        $rollSubquery = self::rollMatchStudentIdsSubquery($q, $batchIds, $instituteId);

        $query->where(function (Builder $w) use ($q, $like, $rollSubquery, $options): void {
            $w->where('full_name', 'like', $like)
                ->orWhere('admission_no', 'like', $like);

            if ($options['include_cnic'] ?? false) {
                $w->orWhere('cnic', 'like', $like);
                $cnicDigits = PakistanCnic::digitsOnly($q);
                if (strlen($cnicDigits) >= 3) {
                    $cnicLike = '%'.addcslashes($cnicDigits, '%_\\').'%';
                    $w->orWhereRaw("REPLACE(REPLACE(cnic, '-', ''), ' ', '') LIKE ?", [$cnicLike]);
                }
            }

            if ($options['include_phones'] ?? false) {
                $w->orWhere('student_mobile', 'like', $like)
                    ->orWhere('parent_mobile', 'like', $like);
            }

            $w->orWhereIn('id', $rollSubquery);
        });
    }

    /**
     * Restrict an enrollment query to active students in an institute (join, not whereHas).
     */
    public static function joinActiveStudentsOnEnrollment(
        Builder $query,
        int $instituteId,
        string $enrollmentTable = 'student_batch_enrollments',
    ): Builder {
        return $query
            ->join('students', 'students.id', '=', "{$enrollmentTable}.student_id")
            ->where('students.institute_id', $instituteId)
            ->where('students.is_active', true);
    }

    /**
     * Match roll on enrollment and name/admission on joined students (or subquery fallback).
     */
    public static function applyToEnrollmentQuery(
        Builder $query,
        string $q,
        string $enrollmentTable = 'student_batch_enrollments',
        bool $joinedStudents = false,
        ?int $instituteId = null,
    ): void {
        $q = self::trimmed($q);
        if ($q === '' || ! self::isQueryable($q)) {
            return;
        }

        $like = self::likePattern($q);
        $normRoll = self::normalizedRoll($q);

        $query->where(function (Builder $w) use ($like, $normRoll, $enrollmentTable, $joinedStudents, $q, $instituteId): void {
            $w->where("{$enrollmentTable}.roll_no", 'like', $like);
            if ($normRoll !== '') {
                $w->orWhere("{$enrollmentTable}.roll_no", $normRoll);
            }

            if ($joinedStudents) {
                $w->orWhere('students.full_name', 'like', $like)
                    ->orWhere('students.admission_no', 'like', $like);
            } else {
                $nameSubquery = Student::query()
                    ->select('id')
                    ->when(
                        $instituteId !== null,
                        fn (Builder $studentQuery): Builder => $studentQuery->where('institute_id', $instituteId),
                    )
                    ->where(function (Builder $student) use ($like): void {
                        $student->where('full_name', 'like', $like)
                            ->orWhere('admission_no', 'like', $like);
                    });

                $w->orWhereIn("{$enrollmentTable}.student_id", $nameSubquery);
            }
        });
    }

    /**
     * Student IDs matching a live-search query (for whereIn on payments, ledger entries, etc.).
     *
     * @param  array{
     *     include_cnic?: bool,
     *     include_phones?: bool,
     *     batch_ids?: list<int>|null,
     *     active_only?: bool,
     * }  $options
     */
    public static function matchingStudentIdsQuery(int $instituteId, string $q, array $options = []): Builder
    {
        $query = Student::query()
            ->select('id')
            ->where('institute_id', $instituteId);

        if ($options['active_only'] ?? false) {
            $query->where('is_active', true);
        }

        self::applyToStudentQuery($query, $q, array_merge($options, ['institute_id' => $instituteId]));

        return $query;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\FeePayment>  $query
     */
    public static function applyToFeePaymentSearch(Builder $query, int $instituteId, string $search): void
    {
        $search = self::trimmed($search);
        if ($search === '') {
            return;
        }

        $receiptLike = '%'.addcslashes($search, '%_\\').'%';
        $query->where(function (Builder $w) use ($receiptLike, $search, $instituteId): void {
            $w->where('receipt_no', 'like', $receiptLike);
            if (self::isQueryable($search)) {
                $w->orWhereIn('student_id', self::matchingStudentIdsQuery($instituteId, $search, [
                    'institute_id' => $instituteId,
                ]));
            }
        });
    }
}
