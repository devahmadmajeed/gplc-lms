<?php

namespace App\Support;

use App\Models\Batch;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class BatchStudentRoster
{
    /**
     * Active enrollments for a batch, one row per student (latest enrollment wins).
     *
     * @return Collection<int, StudentBatchEnrollment>
     */
    public static function activeEnrollments(Batch $batch): Collection
    {
        $enrollments = $batch->activeEnrollments()
            ->with('student')
            ->orderByDesc('id')
            ->get();

        $deduped = $enrollments->unique('student_id')->values();

        return $deduped->sort(
            fn (StudentBatchEnrollment $a, StudentBatchEnrollment $b): int => StudentRoll::sortKey($a->roll_no) <=> StudentRoll::sortKey($b->roll_no),
        )->values();
    }

    /**
     * Students for sessional/mid marksheets: current class members plus anyone who
     * left this batch via transfer (previous-semester history).
     *
     * @return Collection<int, StudentBatchEnrollment>
     */
    public static function marksheetEnrollments(Batch $batch): Collection
    {
        $enrollments = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where(function ($q): void {
                $q->where(function ($active): void {
                    $active->where('status', 'active')->whereNull('left_on');
                })->orWhere('status', 'transferred');
            })
            ->with('student')
            ->orderByDesc('id')
            ->get();

        // Prefer an active row if both somehow exist for the same student.
        $deduped = $enrollments
            ->sortByDesc(fn (StudentBatchEnrollment $enrollment): int => (
                (string) $enrollment->status === 'active' && $enrollment->left_on === null
            ) ? 1 : 0)
            ->unique('student_id')
            ->values();

        return $deduped->sort(
            fn (StudentBatchEnrollment $a, StudentBatchEnrollment $b): int => StudentRoll::sortKey($a->roll_no) <=> StudentRoll::sortKey($b->roll_no),
        )->values();
    }

    /**
     * Active enrollments eligible for attendance on a given date.
     * Empty when the batch semester has not started yet.
     *
     * @return Collection<int, StudentBatchEnrollment>
     */
    public static function attendanceEnrollments(Batch $batch, CarbonInterface|string|null $asOf = null): Collection
    {
        if (! $batch->semesterHasStarted($asOf)) {
            return collect();
        }

        return self::activeEnrollments($batch);
    }

    /**
     * @return list<array{student_id: int, roll: string, name: string}>
     */
    public static function attendanceRows(Batch $batch, CarbonInterface|string|null $asOf = null): array
    {
        return self::attendanceEnrollments($batch, $asOf)
            ->map(static function (StudentBatchEnrollment $enrollment): ?array {
                $student = $enrollment->student;
                if ($student === null) {
                    return null;
                }

                return [
                    'student_id' => (int) $student->id,
                    'roll' => StudentRoll::display((string) $enrollment->roll_no),
                    'name' => (string) $student->full_name,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array{0: Collection<int, Student>, 1: array<int, string>}
     */
    public static function studentsAndRolls(Batch $batch, CarbonInterface|string|null $asOf = null): array
    {
        $enrollments = self::attendanceEnrollments($batch, $asOf);

        $students = $enrollments
            ->map(fn (StudentBatchEnrollment $enrollment) => $enrollment->student)
            ->filter()
            ->values();

        $rollNos = $enrollments
            ->mapWithKeys(fn (StudentBatchEnrollment $enrollment): array => [
                (int) $enrollment->student_id => StudentRoll::display((string) $enrollment->roll_no),
            ])
            ->all();

        return [$students, $rollNos];
    }
}
