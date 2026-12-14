<?php

namespace App\Services;

use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Models\SessionalMarksheet;
use App\Models\SessionalMarksheetEntry;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use Illuminate\Support\Facades\DB;
use App\Support\BatchStudentRoster;
use App\Support\SessionalMarksheetWeights;
use App\Support\StudentRoll;

final class SessionalMarksheetService
{
    /**
     * @return array{from: ?string, to: ?string, label: string}
     */
    public function semesterAttendanceScope(Batch $batch): array
    {
        $from = $batch->semester_starts_on?->toDateString();
        $to = $batch->semester_ends_on?->toDateString();

        $label = match (true) {
            $from !== null && $to !== null => "Semester attendance ({$from} – {$to})",
            $from !== null => "Semester attendance (from {$from})",
            $to !== null => "Semester attendance (until {$to})",
            default => 'Full semester attendance',
        };

        return [
            'from' => $from,
            'to' => $to,
            'label' => $label,
        ];
    }

    /**
     * @return array<int, ?float> student_id => attendance percentage (0–100)
     */
    public function attendancePercentagesForBatchSubject(
        Batch $batch,
        int $subjectId,
        ?int $createdByUserId = null,
    ): array {
        $scope = $this->semesterAttendanceScope($batch);

        $studentIds = BatchStudentRoster::marksheetEnrollments($batch)
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if ($studentIds === []) {
            return [];
        }

        $sessions = AttendanceSession::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subjectId)
            ->when(
                $createdByUserId !== null && $createdByUserId > 0,
                fn ($q) => $q->where('created_by_user_id', $createdByUserId),
            )
            ->when($scope['from'] !== null, fn ($q) => $q->whereDate('session_on', '>=', $scope['from']))
            ->when($scope['to'] !== null, fn ($q) => $q->whereDate('session_on', '<=', $scope['to']))
            ->whereHas('entries')
            ->with(['entries' => fn ($q) => $q->whereIn('student_id', $studentIds)])
            ->get(['id', 'subject_id', 'session_on']);

        $totalSessions = $sessions->count();
        $percentages = [];

        foreach ($studentIds as $studentId) {
            if ($totalSessions === 0) {
                $percentages[$studentId] = null;

                continue;
            }

            $attended = $sessions->filter(
                fn (AttendanceSession $session): bool => $session->entries->contains(
                    fn ($entry): bool => (int) $entry->student_id === $studentId
                        && (string) $entry->status === AttendanceEntry::PRESENT,
                ),
            )->count();

            $percentages[$studentId] = round(($attended / $totalSessions) * 100, 1);
        }

        return $percentages;
    }

    /**
     * @return list<array{student_id: int, roll: string, name: string, attendance_pct: ?float}>
     */
    public function rosterWithAttendance(Batch $batch, int $subjectId, ?int $createdByUserId = null): array
    {
        $attendance = $this->attendancePercentagesForBatchSubject($batch, $subjectId, $createdByUserId);

        return BatchStudentRoster::marksheetEnrollments($batch)
            ->map(function (StudentBatchEnrollment $enrollment) use ($attendance): ?array {
                $student = $enrollment->student;
                if ($student === null) {
                    return null;
                }

                $studentId = (int) $student->id;

                return [
                    'student_id' => $studentId,
                    'roll' => StudentRoll::display((string) $enrollment->roll_no),
                    'name' => (string) $student->full_name,
                    'attendance_pct' => $attendance[$studentId] ?? null,
                    'is_previous' => (string) $enrollment->status === 'transferred',
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, float|int|string|null>>  $marksByStudent
     * @return list<array{
     *     student_id: int,
     *     roll: string,
     *     name: string,
     *     cells: array<string, ?float>,
     *     total: ?float
     * }>
     */
    public function buildPrintRows(
        Batch $batch,
        int $subjectId,
        array $marksByStudent,
        ?int $createdByUserId = null,
    ): array {
        $roster = $this->rosterWithAttendance($batch, $subjectId, $createdByUserId);
        $rows = [];

        foreach ($roster as $studentRow) {
            $studentId = (int) $studentRow['student_id'];
            $entered = $marksByStudent[$studentId] ?? [];
            $cells = [];
            $sum = 0.0;
            $hasValue = false;

            foreach (SessionalMarksheetWeights::COMPONENTS as $component) {
                $key = $component['key'];
                if ($key === 'attendance') {
                    $weighted = SessionalMarksheetWeights::attendanceWeightedPercent($studentRow['attendance_pct']);
                } elseif ($key === 'mid_term' && $this->isMidTermAbsent($entered)) {
                    $weighted = null;
                    $cells['mid_term_absent'] = true;
                } else {
                    $raw = isset($entered[$key]) && $entered[$key] !== '' && $entered[$key] !== null
                        ? (float) $entered[$key]
                        : null;
                    $weighted = SessionalMarksheetWeights::directWeightedPercent($raw, $component['weight']);
                }

                $cells[$key] = $weighted;
                if ($weighted !== null) {
                    $sum += $weighted;
                    $hasValue = true;
                }
            }

            if (! array_key_exists('mid_term_absent', $cells)) {
                $cells['mid_term_absent'] = false;
            }

            if ($cells['mid_term_absent']) {
                $hasValue = true;
            }

            $rows[] = [
                'student_id' => $studentId,
                'roll' => $studentRow['roll'],
                'name' => $studentRow['name'],
                'cells' => $cells,
                'subtotal' => SessionalMarksheetWeights::subtotalFromCells($cells),
                'total' => $hasValue ? round($sum, 2) : null,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, array<string, float|int|string|null>>  $marksByStudent
     */
    public function saveMarksheet(
        int $instituteId,
        Batch $batch,
        int $subjectId,
        array $marksByStudent,
        ?int $createdByUserId,
        int $ownerTeacherUserId = SessionalMarksheet::FINAL_OWNER_ID,
        bool $isFinal = true,
    ): SessionalMarksheet {
        $scope = $this->semesterAttendanceScope($batch);
        $attendanceOwner = $ownerTeacherUserId > 0 ? $ownerTeacherUserId : null;
        $rows = $this->buildPrintRows($batch, $subjectId, $marksByStudent, $attendanceOwner);
        $attendance = $this->attendancePercentagesForBatchSubject($batch, $subjectId, $attendanceOwner);

        return DB::transaction(function () use (
            $instituteId,
            $batch,
            $subjectId,
            $scope,
            $marksByStudent,
            $createdByUserId,
            $ownerTeacherUserId,
            $isFinal,
            $rows,
            $attendance,
        ): SessionalMarksheet {
            $marksheet = SessionalMarksheet::query()->updateOrCreate(
                [
                    'batch_id' => $batch->id,
                    'subject_id' => $subjectId,
                    'owner_teacher_user_id' => $ownerTeacherUserId,
                ],
                [
                    'institute_id' => $instituteId,
                    'is_final' => $isFinal,
                    'finalized_at' => $isFinal ? now() : null,
                    'finalized_by_user_id' => $isFinal ? $createdByUserId : null,
                    'created_by_user_id' => $createdByUserId,
                    'date_from' => $scope['from'] ?? now()->toDateString(),
                    'date_to' => $scope['to'] ?? now()->toDateString(),
                    'total_assignment_1' => 1.5,
                    'total_assignment_2' => 1.5,
                    'total_quiz_1' => 1.5,
                    'total_quiz_2' => 1.5,
                    'total_presentation' => 2.0,
                    'total_mid_term' => 20.0,
                ],
            );

            $marksheet->entries()->delete();

            foreach ($rows as $row) {
                $studentId = (int) $row['student_id'];
                $entered = $marksByStudent[$studentId] ?? [];

                SessionalMarksheetEntry::query()->create([
                    'sessional_marksheet_id' => $marksheet->id,
                    'student_id' => $studentId,
                    'obtained_assignment_1' => $this->nullableDecimal($entered['assignment_1'] ?? null),
                    'obtained_assignment_2' => $this->nullableDecimal($entered['assignment_2'] ?? null),
                    'obtained_quiz_1' => $this->nullableDecimal($entered['quiz_1'] ?? null),
                    'obtained_quiz_2' => $this->nullableDecimal($entered['quiz_2'] ?? null),
                    'obtained_presentation' => $this->nullableDecimal($entered['presentation'] ?? null),
                    'obtained_mid_term' => $this->isMidTermAbsent($entered)
                        ? null
                        : $this->nullableDecimal($entered['mid_term'] ?? null),
                    'attendance_pct' => $attendance[$studentId] ?? null,
                    'cells' => $row['cells'],
                    'total_weighted' => $row['total'],
                ]);
            }

            if ($isFinal) {
                // One authoritative final sheet per subject: retire sibling finals so
                // academic record / exam results never show duplicate subject rows.
                // Dual-teacher: admin owner=0 final wins; teacher working sheets stay non-final.
                // Single-teacher: teacher-owned final wins; demote legacy owner=0 leftovers.
                $this->retireSiblingFinalSheets(
                    (int) $batch->id,
                    $subjectId,
                    (int) $marksheet->id,
                );
            }

            return $marksheet->fresh(['entries']);
        });
    }

    /**
     * Keep a single is_final sheet for the subject; demote all other sheets.
     */
    public function retireSiblingFinalSheets(int $batchId, int $subjectId, int $keepMarksheetId): int
    {
        return SessionalMarksheet::query()
            ->where('batch_id', $batchId)
            ->where('subject_id', $subjectId)
            ->where('id', '!=', $keepMarksheetId)
            ->where(function ($q): void {
                $q->where('is_final', true)
                    ->orWhere('owner_teacher_user_id', SessionalMarksheet::FINAL_OWNER_ID);
            })
            ->update([
                'is_final' => false,
                'finalized_at' => null,
                'finalized_by_user_id' => null,
            ]);
    }

    /**
     * Repair existing duplicate finals: one is_final sheet per batch+subject.
     *
     * @return array{subjects_fixed: int, sheets_demoted: int}
     */
    public function reconcileDuplicateFinalSheets(): array
    {
        $groups = SessionalMarksheet::query()
            ->select(['batch_id', 'subject_id'])
            ->groupBy('batch_id', 'subject_id')
            ->get();

        $subjectsFixed = 0;
        $sheetsDemoted = 0;
        $resultCards = app(ResultCardService::class);

        foreach ($groups as $group) {
            $batchId = (int) $group->batch_id;
            $subjectId = (int) $group->subject_id;

            $sheets = SessionalMarksheet::query()
                ->where('batch_id', $batchId)
                ->where('subject_id', $subjectId)
                ->with('entries')
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get();

            if ($sheets->count() < 2) {
                continue;
            }

            $finalLike = $sheets->filter(
                fn (SessionalMarksheet $sheet): bool => (bool) $sheet->is_final
                    || (int) $sheet->owner_teacher_user_id === SessionalMarksheet::FINAL_OWNER_ID
            );

            if ($finalLike->count() < 2) {
                continue;
            }

            $pivot = DB::table('batch_subjects')
                ->where('batch_id', $batchId)
                ->where('subject_id', $subjectId)
                ->first(['teacher_user_id', 'teacher_2_user_id']);
            $requiresAdminFinal = \App\Support\BatchSubjectTeaching::requiresAdminFinalizeSheet(
                \App\Support\BatchSubjectTeaching::teacherIds($pivot)
            );

            if ($requiresAdminFinal) {
                // Dual-teacher: admin owner=0 sheet is the result sheet.
                $keep = $sheets->first(
                    fn (SessionalMarksheet $sheet): bool => (int) $sheet->owner_teacher_user_id === SessionalMarksheet::FINAL_OWNER_ID
                ) ?? $resultCards->preferMarksheetForResultCard($sheets);
            } else {
                // Single-teacher: newest finalized / teacher-owned sheet with marks.
                $keep = $resultCards->preferMarksheetForResultCard($sheets)
                    ?? $finalLike->sortByDesc(fn (SessionalMarksheet $sheet): array => [
                        (int) ((int) $sheet->owner_teacher_user_id > 0),
                        (int) (bool) $sheet->is_final,
                        $sheet->updated_at?->getTimestamp() ?? 0,
                        (int) $sheet->id,
                    ])->first();
            }

            if ($keep === null) {
                continue;
            }

            if (! (bool) $keep->is_final) {
                $keep->forceFill([
                    'is_final' => true,
                    'finalized_at' => $keep->finalized_at ?? now(),
                ])->save();
            }

            $demoted = $this->retireSiblingFinalSheets($batchId, $subjectId, (int) $keep->id);

            if ($demoted > 0) {
                $subjectsFixed++;
                $sheetsDemoted += $demoted;
            }
        }

        return [
            'subjects_fixed' => $subjectsFixed,
            'sheets_demoted' => $sheetsDemoted,
        ];
    }

    /**
     * @return array{
     *     semesters: list<array{
     *         heading: string,
     *         is_previous: bool,
     *         subjects: list<array{
     *             subject_name: string,
     *             period_label: string,
     *             cells: array<string, ?float>,
     *             total: ?float
     *         }>
     *     }>
     * }
     */
    public function buildStudentAcademicRecord(Student $student): array
    {
        $student->load([
            'enrollments' => fn ($q) => $q
                ->orderBy('enrolled_on')
                ->orderBy('id')
                ->with(['batch.academicLevel', 'batch.academicYear']),
        ]);

        $semesters = [];

        foreach ($student->enrollments as $enrollment) {
            $status = (string) $enrollment->status;
            $isCurrent = $status === 'active' && $enrollment->left_on === null;
            $isPrevious = $status === 'transferred';
            if (! $isCurrent && ! $isPrevious) {
                continue;
            }

            $batch = $enrollment->batch;
            if ($batch === null) {
                continue;
            }

            // Include published and authoritative sheets from previous + current enrollments
            // (not live-roster-only), so transferred semester history stays visible.
            $marksheets = SessionalMarksheet::query()
                ->where('batch_id', $batch->id)
                ->with([
                    'subject',
                    'entries' => fn ($q) => $q->where('student_id', $student->id),
                ])
                ->orderBy('subject_id')
                ->get()
                ->groupBy(fn (SessionalMarksheet $sheet): int => (int) $sheet->subject_id);

            $resultCardService = app(ResultCardService::class);
            $subjects = [];
            foreach ($marksheets as $sheets) {
                // One row per subject: dual-teacher uses admin final (owner=0);
                // single-teacher uses the newest finalized sheet (not stale duplicates).
                $marksheet = $resultCardService->preferMarksheetForResultCard($sheets);
                if ($marksheet === null) {
                    $marksheet = $sheets
                        ->filter(fn (SessionalMarksheet $sheet): bool => $sheet->entries->isNotEmpty())
                        ->sortByDesc(fn (SessionalMarksheet $sheet): int => $sheet->updated_at?->getTimestamp() ?? 0)
                        ->first();
                }
                if ($marksheet === null) {
                    continue;
                }

                $entry = $marksheet->entries->first();
                if ($entry === null) {
                    continue;
                }

                $subjects[] = [
                    'subject_name' => (string) ($marksheet->subject?->name ?? 'Subject'),
                    'period_label' => $this->semesterAttendanceScope($batch)['label'],
                    'cells' => (array) ($entry->cells ?? []),
                    'total' => $entry->total_weighted !== null ? (float) $entry->total_weighted : null,
                ];
            }

            if ($subjects === []) {
                continue;
            }

            $semesters[] = [
                'enrollment_id' => (int) $enrollment->id,
                'heading' => $batch->displayLabel(),
                'is_previous' => $isPrevious,
                'is_current' => $isCurrent,
                'subjects' => $subjects,
            ];
        }

        return ['semesters' => $semesters];
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function savedMarksForSheet(int $batchId, int $subjectId, int $ownerTeacherUserId = SessionalMarksheet::FINAL_OWNER_ID): array
    {
        $marksheet = SessionalMarksheet::query()
            ->where('batch_id', $batchId)
            ->where('subject_id', $subjectId)
            ->where('owner_teacher_user_id', $ownerTeacherUserId)
            ->with('entries')
            ->first();

        if ($marksheet === null) {
            return [];
        }

        $saved = [];
        foreach ($marksheet->entries as $entry) {
            $cells = (array) ($entry->cells ?? []);
            $studentMarks = [];

            foreach (SessionalMarksheetWeights::COMPONENTS as $component) {
                if ($component['key'] === 'attendance') {
                    continue;
                }

                $key = $component['key'];
                $value = $this->savedMarkForComponent($entry, $marksheet, $key, $component['weight'], $cells);
                if ($value !== null) {
                    $studentMarks[$key] = $value;
                }
            }

            if ($this->cellsIndicateMidTermAbsent($cells)) {
                $studentMarks['mid_term_absent'] = true;
                unset($studentMarks['mid_term']);
            }

            if ($studentMarks !== []) {
                $saved[(int) $entry->student_id] = $studentMarks;
            }
        }

        return $saved;
    }

    /**
     * @param  array<string, mixed>  $cells
     */
    private function savedMarkForComponent(
        SessionalMarksheetEntry $entry,
        SessionalMarksheet $marksheet,
        string $key,
        float $weight,
        array $cells,
    ): ?string {
        if (array_key_exists($key, $cells) && $cells[$key] !== null && $cells[$key] !== '') {
            return (string) $cells[$key];
        }

        $column = 'obtained_'.$key;
        $obtained = $entry->{$column} ?? null;
        if ($obtained === null) {
            return null;
        }

        $legacyTotal = $this->legacyTotalForComponent($marksheet, $key);
        if ($legacyTotal !== null && $legacyTotal > $weight + 0.01) {
            $weighted = SessionalMarksheetWeights::weightedPercent((float) $obtained, $legacyTotal, $weight);

            return $weighted !== null ? (string) $weighted : null;
        }

        return (string) $obtained;
    }

    private function legacyTotalForComponent(SessionalMarksheet $marksheet, string $key): ?float
    {
        $column = match ($key) {
            'assignment_1' => 'total_assignment_1',
            'assignment_2' => 'total_assignment_2',
            'quiz_1' => 'total_quiz_1',
            'quiz_2' => 'total_quiz_2',
            'presentation' => 'total_presentation',
            'mid_term' => 'total_mid_term',
            default => null,
        };

        if ($column === null || $marksheet->{$column} === null) {
            return null;
        }

        return (float) $marksheet->{$column};
    }

    private function nullableDecimal(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }

    /**
     * @param  array<string, mixed>  $entered
     */
    private function isMidTermAbsent(array $entered): bool
    {
        $mid = trim((string) ($entered['mid_term'] ?? ''));
        if ($mid !== '' && strcasecmp($mid, 'A') === 0) {
            return true;
        }

        // Typed marks win over a stale mid_term_absent=1 hidden field.
        if ($mid !== '' && is_numeric($mid)) {
            return false;
        }

        $flag = $entered['mid_term_absent'] ?? false;

        if (is_bool($flag)) {
            return $flag;
        }

        if (is_int($flag) || is_float($flag)) {
            return (int) $flag === 1;
        }

        $normalized = strtolower(trim((string) $flag));

        return in_array($normalized, ['1', 'true', 'on', 'yes', 'a', 'absent'], true);
    }

    /**
     * @param  array<string, mixed>  $cells
     */
    private function cellsIndicateMidTermAbsent(array $cells): bool
    {
        return filter_var($cells['mid_term_absent'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }
}
