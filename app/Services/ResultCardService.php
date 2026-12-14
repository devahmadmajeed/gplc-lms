<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Institute;
use App\Models\SessionalMarksheet;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Support\BatchStudentRoster;
use App\Support\SessionalMarksheetWeights;
use App\Support\StudentRoll;

final class ResultCardService
{
    public const MID_TERM_TOTAL = 20.0;

    public const DEFAULT_PASS_MARK = 12.0;

    /** @deprecated Use DEFAULT_PASS_MARK or midTermPassMark() */
    public const PASS_MARK = self::DEFAULT_PASS_MARK;

    public static function midTermPassMark(?Institute $institute = null): float
    {
        if ($institute === null || $institute->mid_term_pass_mark === null || $institute->mid_term_pass_mark === '') {
            return self::DEFAULT_PASS_MARK;
        }

        return max(0.0, min(self::MID_TERM_TOTAL, round((float) $institute->mid_term_pass_mark, 2)));
    }

    /**
     * @return list<array{
     *     student_id: int,
     *     name: string,
     *     father_name: string,
     *     section: string,
     *     roll: string,
     *     subjects: list<array{
     *         sr: int,
     *         subject: string,
     *         total: float,
     *         obtained: ?float,
     *         absent: bool,
     *         remarks: ?string
     *     }>,
     *     overall_remarks: string
     * }>
     */
    public function buildCardsForBatch(Batch $batch, ?int $studentId = null): array
    {
        $batch->loadMissing(['subjects', 'academicLevel', 'academicYear', 'institute']);
        $subjects = $batch->subjects->sortBy('name')->values();
        $midTermByStudentSubject = $this->midTermMarksByStudentSubject((int) $batch->id);
        $passMark = self::midTermPassMark($batch->institute);

        $cards = [];

        foreach (BatchStudentRoster::activeEnrollments($batch) as $enrollment) {
            if ($studentId !== null && (int) $enrollment->student_id !== $studentId) {
                continue;
            }

            $card = $this->cardFromEnrollment($enrollment, $batch, $subjects, $midTermByStudentSubject, $passMark);
            if ($card !== null) {
                $cards[] = $card;
            }
        }

        return $cards;
    }

    /**
     * @return array<int, array<int, array{obtained: ?float, absent: bool}>> student_id => [subject_id => mark]
     */
    private function midTermMarksByStudentSubject(int $batchId): array
    {
        $marksheets = SessionalMarksheet::query()
            ->where('batch_id', $batchId)
            ->with('entries')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (SessionalMarksheet $sheet): int => (int) $sheet->subject_id);

        $result = [];

        foreach ($marksheets as $subjectId => $sheets) {
            $marksheet = $this->preferMarksheetForResultCard($sheets);
            if ($marksheet === null) {
                continue;
            }

            foreach ($marksheet->entries as $entry) {
                $studentId = (int) $entry->student_id;
                $cells = (array) ($entry->cells ?? []);
                $absent = filter_var($cells['mid_term_absent'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($absent) {
                    $result[$studentId][(int) $subjectId] = [
                        'obtained' => null,
                        'absent' => true,
                    ];

                    continue;
                }

                $obtained = $this->resolveMidTermObtained($entry);
                if ($obtained === null) {
                    continue;
                }

                $result[$studentId][(int) $subjectId] = [
                    'obtained' => $obtained,
                    'absent' => false,
                ];
            }
        }

        return $result;
    }

    /**
     * Pick the authoritative marksheet for a subject when duplicates exist.
     * Dual-teacher: admin final (owner=0). Single-teacher: newest finalized sheet.
     *
     * @param  \Illuminate\Support\Collection<int, SessionalMarksheet>  $sheets
     */
    public function preferMarksheetForResultCard($sheets): ?SessionalMarksheet
    {
        if ($sheets->isEmpty()) {
            return null;
        }

        $isAuthoritative = fn (SessionalMarksheet $sheet): bool => (bool) $sheet->is_final;

        // Newest finalized sheet wins. Non-final sheets (dual-teacher working copies,
        // demoted legacy owner=0) are ignored when a final exists.
        $rankSheet = fn (SessionalMarksheet $sheet): array => [
            $sheet->updated_at?->getTimestamp() ?? 0,
            $this->midTermObtainedCount($sheet),
            $this->midTermEntryCount($sheet),
            (int) $sheet->id,
        ];

        // Prefer finalized/official sheets that have real Mid Term scores (not merely absents).
        $withObtained = $sheets->filter(fn (SessionalMarksheet $sheet): bool => $this->midTermObtainedCount($sheet) > 0);
        $authoritativeWithObtained = $withObtained->filter($isAuthoritative);
        if ($authoritativeWithObtained->isNotEmpty()) {
            return $authoritativeWithObtained->sortByDesc($rankSheet)->first();
        }

        $withMidTerm = $sheets->filter(fn (SessionalMarksheet $sheet): bool => $this->marksheetHasMidTermData($sheet));
        $authoritativeWithMidTerm = $withMidTerm->filter($isAuthoritative);
        if ($authoritativeWithMidTerm->isNotEmpty()) {
            return $authoritativeWithMidTerm->sortByDesc($rankSheet)->first();
        }

        if ($withObtained->count() === 1) {
            return $withObtained->first();
        }

        if ($withMidTerm->count() === 1) {
            return $withMidTerm->first();
        }

        if ($sheets->count() === 1) {
            return $sheets->first();
        }

        // Dual-teacher working sheets with no finalize yet — do not guess.
        return null;
    }

    private function marksheetHasMidTermData(SessionalMarksheet $sheet): bool
    {
        return $this->midTermEntryCount($sheet) > 0;
    }

    private function midTermObtainedCount(SessionalMarksheet $sheet): int
    {
        $count = 0;
        foreach ($sheet->entries as $entry) {
            $cells = (array) ($entry->cells ?? []);
            if (filter_var($cells['mid_term_absent'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }
            if ($this->resolveMidTermObtained($entry) !== null) {
                $count++;
            }
        }

        return $count;
    }

    private function midTermEntryCount(SessionalMarksheet $sheet): int
    {
        $count = 0;
        foreach ($sheet->entries as $entry) {
            $cells = (array) ($entry->cells ?? []);
            if (filter_var($cells['mid_term_absent'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $count++;
                continue;
            }
            if ($this->resolveMidTermObtained($entry) !== null) {
                $count++;
            }
        }

        return $count;
    }

    private function resolveMidTermObtained(object $entry): ?float
    {
        $cells = (array) ($entry->cells ?? []);
        if (array_key_exists('mid_term', $cells) && $cells['mid_term'] !== null && $cells['mid_term'] !== '') {
            return round((float) $cells['mid_term'], 2);
        }

        if ($entry->obtained_mid_term !== null && $entry->obtained_mid_term !== '') {
            return SessionalMarksheetWeights::directWeightedPercent(
                (float) $entry->obtained_mid_term,
                self::MID_TERM_TOTAL,
            );
        }

        return null;
    }

    /**
     * @param  array<int, array<int, array{obtained: ?float, absent: bool}>>  $midTermByStudentSubject
     * @return array{
     *     student_id: int,
     *     name: string,
     *     father_name: string,
     *     section: string,
     *     roll: string,
     *     subjects: list<array{
     *         sr: int,
     *         subject: string,
     *         total: float,
     *         obtained: ?float,
     *         absent: bool,
     *         remarks: ?string
     *     }>,
     *     overall_remarks: string
     * }|null
     */
    private function cardFromEnrollment(
        StudentBatchEnrollment $enrollment,
        Batch $batch,
        $subjects,
        array $midTermByStudentSubject,
        float $passMark,
    ): ?array {
        $student = $enrollment->student;
        if ($student === null) {
            return null;
        }

        $studentId = (int) $student->id;
        $marks = $midTermByStudentSubject[$studentId] ?? [];
        $subjectRows = [];
        $hasUnsatisfactory = false;
        $sr = 1;

        foreach ($subjects as $subject) {
            $subjectId = (int) $subject->id;
            $mark = $marks[$subjectId] ?? null;
            $obtained = is_array($mark) ? ($mark['obtained'] ?? null) : null;
            $absent = is_array($mark) && ($mark['absent'] ?? false);
            $remarks = null;

            if ($absent) {
                $remarks = 'Fail';
                $hasUnsatisfactory = true;
            } elseif ($obtained !== null) {
                if ($obtained < $passMark) {
                    $remarks = 'Fail';
                    $hasUnsatisfactory = true;
                } else {
                    $remarks = 'Pass';
                }
            }

            $subjectRows[] = [
                'sr' => $sr,
                'subject' => (string) $subject->name,
                'total' => self::MID_TERM_TOTAL,
                'obtained' => $obtained,
                'absent' => $absent,
                'remarks' => $remarks,
            ];
            $sr++;
        }

        $totalMarks = 0.0;
        $obtainedMarks = 0.0;
        $hasAnyObtained = false;
        foreach ($subjectRows as $row) {
            $totalMarks += (float) $row['total'];
            if (! empty($row['absent'])) {
                $hasAnyObtained = true;
                continue;
            }
            if ($row['obtained'] !== null) {
                $obtainedMarks += (float) $row['obtained'];
                $hasAnyObtained = true;
            }
        }

        return [
            'student_id' => $studentId,
            'name' => (string) $student->full_name,
            'father_name' => filled($student->father_name) ? (string) $student->father_name : '—',
            'section' => trim((string) $batch->name) !== '' ? trim((string) $batch->name) : '—',
            'roll' => StudentRoll::display((string) $enrollment->roll_no),
            'subjects' => $subjectRows,
            'total_marks' => $totalMarks,
            'obtained_marks' => $hasAnyObtained ? $obtainedMarks : null,
            'overall_remarks' => $hasUnsatisfactory ? 'Unsatisfactory' : 'Satisfactory',
        ];
    }

    /**
     * Mid Term exam results for a student across enrollments (newest first when dates tie).
     *
     * @return list<array{
     *     heading: string,
     *     exam_label: string,
     *     is_previous: bool,
     *     subjects: list<array{
     *         sr: int,
     *         subject: string,
     *         total: float,
     *         obtained: ?float,
     *         absent: bool,
     *         remarks: ?string
     *     }>,
     *     total_marks: float,
     *     obtained_marks: ?float,
     *     overall_remarks: string
     * }>
     */
    public function buildExamResultsForStudent(Student $student): array
    {
        $student->load([
            'enrollments' => fn ($q) => $q
                ->where(function ($q): void {
                    $q->where(function ($active): void {
                        $active->where('status', 'active')->whereNull('left_on');
                    })->orWhere('status', 'transferred');
                })
                ->orderByDesc('enrolled_on')
                ->orderByDesc('id')
                ->with(['batch.academicLevel', 'batch.academicYear', 'batch.subjects', 'student']),
        ]);

        $exams = [];

        foreach ($student->enrollments as $enrollment) {
            $batch = $enrollment->batch;
            if ($batch === null) {
                continue;
            }

            // Build against this enrollment directly — do not use the live class roster,
            // or transferred (previous-semester) results disappear after promotion.
            $enrollment->setRelation('student', $student);
            $batch->loadMissing(['subjects', 'academicLevel', 'academicYear', 'institute']);
            $subjects = $batch->subjects->sortBy('name')->values();
            $midTermByStudentSubject = $this->midTermMarksByStudentSubject((int) $batch->id);
            $passMark = self::midTermPassMark($batch->institute);
            $card = $this->cardFromEnrollment(
                $enrollment,
                $batch,
                $subjects,
                $midTermByStudentSubject,
                $passMark,
            );
            if ($card === null) {
                continue;
            }

            $hasAnyMark = false;
            foreach ($card['subjects'] as $row) {
                if ($row['obtained'] !== null || ($row['absent'] ?? false)) {
                    $hasAnyMark = true;
                    break;
                }
            }

            $isCurrent = (string) $enrollment->status === 'active' && $enrollment->left_on === null;
            if (! $hasAnyMark && ! $isCurrent) {
                continue;
            }

            if ($card['subjects'] === []) {
                continue;
            }

            $exams[] = [
                'heading' => $batch->displayLabel(),
                'exam_label' => $this->examLabel(
                    $this->defaultExamTerm($batch),
                    $this->defaultExamYear($batch),
                ),
                'is_previous' => ! $isCurrent,
                'subjects' => $card['subjects'],
                'total_marks' => (float) ($card['total_marks'] ?? 0),
                'obtained_marks' => $card['obtained_marks'] ?? null,
                'overall_remarks' => $card['overall_remarks'],
            ];
        }

        return $exams;
    }

    /**
     * Mid Term awarding list for a section: one row per active student.
     * Obtained marks = Mid Term total across the section’s subjects.
     *
     * @return list<array{sr: int, roll: string, name: string, obtained: ?float}>
     */
    public function buildAwardingRowsForBatch(Batch $batch): array
    {
        $cards = $this->buildCardsForBatch($batch);
        $rows = [];
        $sr = 1;

        foreach ($cards as $card) {
            $sum = 0.0;
            $hasMarked = false;

            foreach ($card['subjects'] as $subjectRow) {
                if (! empty($subjectRow['absent'])) {
                    continue;
                }

                if ($subjectRow['obtained'] !== null) {
                    $sum += (float) $subjectRow['obtained'];
                    $hasMarked = true;
                }
            }

            $rows[] = [
                'sr' => $sr,
                'roll' => (string) $card['roll'],
                'name' => (string) $card['name'],
                'obtained' => $hasMarked ? round($sum, 2) : null,
            ];
            $sr++;
        }

        return $rows;
    }

    public function examLabel(?string $term, ?int $year): string
    {
        $termLabel = match (strtolower((string) $term)) {
            'spring' => 'Spring',
            'fall' => 'Fall',
            default => null,
        };

        $parts = array_filter([
            'Mid Term',
            $termLabel,
            $year !== null && $year > 0 ? (string) $year : null,
        ]);

        return implode(' ', $parts);
    }

    public function defaultExamYear(Batch $batch): int
    {
        $batch->loadMissing('academicYear');
        $startsOn = $batch->academicYear?->starts_on;
        if ($startsOn !== null) {
            return (int) $startsOn->year;
        }

        $title = trim((string) ($batch->academicYear?->title ?? ''));
        if (preg_match('/^(\d{4})/', $title, $matches)) {
            return (int) $matches[1];
        }

        return (int) now()->year;
    }

    public function defaultExamTerm(Batch $batch): string
    {
        return match ($batch->semester_term) {
            'spring' => 'spring',
            'fall' => 'fall',
            default => 'fall',
        };
    }
}
