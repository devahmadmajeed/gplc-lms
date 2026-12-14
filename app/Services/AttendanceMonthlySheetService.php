<?php

namespace App\Services;

use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Models\Subject;
use App\Support\BatchStudentRoster;
use App\Support\LmsDate;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceMonthlySheetService
{
    /** Empty day boxes on a blank sheet, matching the college Word register. */
    public const PRINT_BLANK_COLUMN_COUNT = 19;

    /**
     * @return array{
     *     days: list<int>,
     *     columns: list<array{key: string, header: string}>,
     *     monthLabel: string,
     *     periodLabel: string,
     *     classSectionLabel: string,
     *     students: list<array{student_id: int, roll: string, name: string}>,
     *     marks: array<int, array<int|string, string>>,
     *     subjectLabel: ?string
     * }
     */
    public function build(
        Batch $batch,
        int $year,
        int $month,
        bool $includeMarks,
        ?int $subjectId = null,
        bool $forPrintSheet = false,
    ): array {
        $batch->loadMissing(['academicLevel', 'academicYear']);

        $start = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $daysInMonth = $start->daysInMonth;
        $days = range(1, $daysInMonth);
        $end = $start->copy()->endOfMonth();

        $students = BatchStudentRoster::attendanceRows($batch, $end);

        $marks = [];
        $subjectLabel = null;
        $columns = [];

        if ($forPrintSheet && ! $includeMarks) {
            for ($i = 1; $i <= self::PRINT_BLANK_COLUMN_COUNT; $i++) {
                $columns[] = ['key' => (string) $i, 'header' => ''];
            }
        } elseif ($includeMarks) {
            $sessionsQuery = AttendanceSession::query()
                ->where('batch_id', $batch->id)
                ->whereDate('session_on', '>=', $start->toDateString())
                ->whereDate('session_on', '<=', $end->toDateString())
                ->with(['entries', 'subject'])
                ->orderBy('session_on')
                ->orderBy('id');

            if ($subjectId !== null) {
                $sessionsQuery->where('subject_id', $subjectId);
            }

            $sessions = $sessionsQuery->get();

            if ($subjectId !== null && $sessions->isNotEmpty()) {
                $subjectLabel = $sessions->first()->subject?->name;
            }

            $columnsByDate = [];
            foreach ($sessions as $session) {
                if ($session->entries->isEmpty()) {
                    continue;
                }

                $dateKey = $session->session_on->toDateString();
                if ($forPrintSheet && ! isset($columnsByDate[$dateKey])) {
                    $columnsByDate[$dateKey] = [
                        'key' => $dateKey,
                        'header' => $session->session_on->format('d'),
                    ];
                }

                $markKey = $forPrintSheet ? $dateKey : (int) $session->session_on->format('j');
                foreach ($session->entries as $entry) {
                    $marks[(int) $entry->student_id][$markKey] = (string) $entry->status;
                }
            }

            if ($forPrintSheet) {
                ksort($columnsByDate);
                $columns = array_values($columnsByDate);
            }
        }

        if ($subjectId !== null && $subjectLabel === null) {
            $subjectLabel = Subject::query()->find($subjectId)?->name;
        }

        if ($columns === [] && ! $forPrintSheet) {
            $columns = array_map(
                fn (int $day): array => ['key' => (string) $day, 'header' => (string) $day],
                $days,
            );
        }

        $classSectionLabel = $batch->displayLabel();

        return [
            'days' => $days,
            'columns' => $columns,
            'monthLabel' => $start->format('F Y'),
            'periodLabel' => $start->format('F'),
            'classSectionLabel' => $classSectionLabel,
            'students' => $students,
            'marks' => $marks,
            'subjectLabel' => $subjectLabel,
        ];
    }

    /**
     * Monthly grid: one row per student per subject (subject column, then day-of-month marks).
     *
     * @return array{
     *     days: list<int>,
     *     monthLabel: string,
     *     classSectionLabel: string,
     *     students: list<array{student_id: int, roll: string, name: string}>,
     *     rows: list<array{
     *         student_id: int,
     *         roll: string,
     *         name: string,
     *         subject_id: int,
     *         subject_name: string,
     *         marks: array<int, string>
     *     }>
     * }
     */
    public function buildStudentSubjectGrid(Batch $batch, int $year, int $month, ?int $onlyStudentId = null): array
    {
        $base = $this->build($batch, $year, $month, false);

        $subjects = DB::table('batch_subjects as bs')
            ->join('subjects as s', 's.id', '=', 'bs.subject_id')
            ->where('bs.batch_id', $batch->id)
            ->orderBy('s.name')
            ->select(['s.id', 's.name'])
            ->get();

        $studentRows = $onlyStudentId !== null
            ? array_values(array_filter(
                $base['students'],
                fn (array $s) => (int) $s['student_id'] === $onlyStudentId,
            ))
            : $base['students'];

        $rows = [];
        foreach ($subjects as $subject) {
            $subjectId = (int) $subject->id;
            $subjectSheet = $this->build($batch, $year, $month, true, $subjectId);

            foreach ($studentRows as $student) {
                $studentId = (int) $student['student_id'];
                $rows[] = [
                    'student_id' => $studentId,
                    'subject_id' => $subjectId,
                    'subject_name' => (string) $subject->name,
                    'marks' => $subjectSheet['marks'][$studentId] ?? [],
                ];
            }
        }

        return [
            'days' => $base['days'],
            'monthLabel' => $base['monthLabel'],
            'classSectionLabel' => $base['classSectionLabel'],
            'rows' => $rows,
        ];
    }

    /** @return Collection<int, Batch> */
    public function activeBatchesForInstitute(int $instituteId): Collection
    {
        return Batch::forDropdown($instituteId);
    }
}
