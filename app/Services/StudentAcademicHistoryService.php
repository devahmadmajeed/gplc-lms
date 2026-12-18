<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Batch;
use App\Models\CourseOutline;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use App\Models\SessionalMarksheet;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\Subject;
use App\Support\StoredPublicPath;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cross-semester academic history for student Archive and admin Progress views.
 * Past content is keyed by enrollment → batch (not “teachers still assigned”).
 */
final class StudentAcademicHistoryService
{
    public function __construct(
        private SessionalMarksheetService $sessionalMarksheets,
        private ResultCardService $resultCards,
    ) {}

    /**
     * Previous (transferred) enrollments, newest first.
     *
     * @return Collection<int, StudentBatchEnrollment>
     */
    public function previousEnrollments(Student $student): Collection
    {
        return StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('status', 'transferred')
            ->with(['batch.academicLevel', 'batch.academicYear'])
            ->orderByDesc('left_on')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return list<array{
     *     enrollment_id: int,
     *     heading: string,
     *     is_previous: bool,
     *     is_current: bool,
     *     subject_count: int,
     *     enrolled_on: ?string,
     *     left_on: ?string
     * }>
     */
    public function archiveIndexCards(Student $student): array
    {
        $cards = [];
        foreach ($this->previousEnrollments($student) as $enrollment) {
            $batch = $enrollment->batch;
            if ($batch === null) {
                continue;
            }
            $cards[] = [
                'enrollment_id' => (int) $enrollment->id,
                'heading' => $batch->displayLabel(),
                'is_previous' => true,
                'is_current' => false,
                'subject_count' => $this->subjectsForEnrollment($enrollment)->count(),
                'enrolled_on' => $enrollment->enrolled_on?->toDateString(),
                'left_on' => $enrollment->left_on?->toDateString(),
            ];
        }

        return $cards;
    }

    /**
     * Subjects taught on the enrollment's batch.
     *
     * @return Collection<int, Subject>
     */
    public function subjectsForEnrollment(StudentBatchEnrollment $enrollment): Collection
    {
        $batchId = (int) $enrollment->batch_id;
        if ($batchId <= 0) {
            return collect();
        }

        $subjectIds = DB::table('batch_subjects')
            ->where('batch_id', $batchId)
            ->orderBy('subject_id')
            ->pluck('subject_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($subjectIds === []) {
            return collect();
        }

        return Subject::query()
            ->whereIn('id', $subjectIds)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * Full subject archive payload for one past (or any) enrollment.
     *
     * @return array{
     *     enrollment: StudentBatchEnrollment,
     *     batch: Batch,
     *     subject: Subject,
     *     assignments: list<array<string, mixed>>,
     *     quizzes: list<array<string, mixed>>,
     *     materials: list<array<string, mixed>>,
     *     sessional: ?array{total: ?float, cells: array<string, mixed>}
     * }
     */
    public function subjectArchive(Student $student, StudentBatchEnrollment $enrollment, Subject $subject): array
    {
        $batch = $enrollment->batch;
        abort_if($batch === null, 404);
        abort_unless((int) $enrollment->student_id === (int) $student->id, 404);
        abort_unless(
            DB::table('batch_subjects')
                ->where('batch_id', $batch->id)
                ->where('subject_id', $subject->id)
                ->exists(),
            404
        );

        $detail = $this->subjectDetailPayload($student, $enrollment, $subject);

        return [
            'enrollment' => $enrollment,
            'batch' => $batch,
            'subject' => $subject,
            'assignments' => $detail['assignments'],
            'quizzes' => $detail['quizzes'],
            'materials' => $detail['materials'],
            'sessional' => $detail['sessional'],
        ];
    }

    /**
     * @return array{
     *     assignments: list<array<string, mixed>>,
     *     quizzes: list<array<string, mixed>>,
     *     materials: list<array<string, mixed>>,
     *     sessional: ?array{total: ?float, cells: array<string, mixed>}
     * }
     */
    private function subjectDetailPayload(Student $student, StudentBatchEnrollment $enrollment, Subject $subject): array
    {
        $batch = $enrollment->batch;
        if ($batch === null) {
            return [
                'assignments' => [],
                'quizzes' => [],
                'materials' => [],
                'sessional' => null,
            ];
        }

        $assignments = Assignment::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
            ->orderByDesc('due_at')
            ->orderByDesc('id')
            ->get();

        $quizzes = Quiz::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->get();

        $assignmentSubs = AssignmentSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->get()
            ->keyBy(fn (AssignmentSubmission $s) => (int) $s->assignment_id);

        $quizSubs = QuizSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->get()
            ->keyBy(fn (QuizSubmission $s) => (int) $s->quiz_id);

        $assignmentRows = [];
        foreach ($assignments as $assignment) {
            $sub = $assignmentSubs->get((int) $assignment->id);
            $assignmentRows[] = [
                'id' => (int) $assignment->id,
                'title' => (string) $assignment->title,
                'due_at' => $assignment->due_at?->toDateTimeString(),
                'teacher_file_url' => filled($assignment->pdf_path) ? StoredPublicPath::url($assignment->pdf_path) : null,
                'status' => $assignment->studentStatusFor($sub, $student)['label'] ?? ($sub ? 'Submitted' : 'No submission'),
                'grade' => $assignment->formatSubmissionGrade($sub),
                'marks' => $sub?->marks !== null ? (float) $sub->marks : null,
                'max_marks' => $assignment->max_marks !== null ? (float) $assignment->max_marks : null,
                'submission_file_url' => ($sub && filled($sub->file_path)) ? StoredPublicPath::url($sub->file_path) : null,
                'submitted_at' => $sub?->submitted_at?->toDateTimeString(),
                'teacher_note' => $sub?->teacher_note,
            ];
        }

        $quizRows = [];
        foreach ($quizzes as $quiz) {
            $sub = $quizSubs->get((int) $quiz->id);
            $teacherUrl = null;
            if (($quiz->resource_mode ?? null) === Quiz::RESOURCE_LINK && filled($quiz->link_url)) {
                $teacherUrl = (string) $quiz->link_url;
            } elseif (filled($quiz->pdf_path)) {
                $teacherUrl = StoredPublicPath::url($quiz->pdf_path);
            }
            $quizRows[] = [
                'id' => (int) $quiz->id,
                'title' => (string) $quiz->title,
                'scheduled_at' => $quiz->scheduled_at?->toDateTimeString(),
                'teacher_file_url' => $teacherUrl,
                'teacher_is_link' => ($quiz->resource_mode ?? null) === Quiz::RESOURCE_LINK && filled($quiz->link_url),
                'status' => $quiz->studentStatusFor($sub, $student)['label'] ?? ($sub ? 'Submitted' : 'No submission'),
                'grade' => $quiz->formatSubmissionGrade($sub),
                'marks' => $sub?->marks !== null ? (float) $sub->marks : null,
                'max_marks' => $quiz->max_marks !== null ? (float) $quiz->max_marks : null,
                'submission_file_url' => ($sub && filled($sub->file_path)) ? StoredPublicPath::url($sub->file_path) : null,
                'submitted_at' => $sub?->submitted_at?->toDateTimeString(),
                'teacher_note' => $sub?->teacher_note,
            ];
        }

        return [
            'assignments' => $assignmentRows,
            'quizzes' => $quizRows,
            'materials' => $this->materialsForBatchSubject((int) $batch->id, (int) $subject->id),
            'sessional' => $this->sessionalEntryForSubject($student, (int) $batch->id, (int) $subject->id),
        ];
    }

    /**
     * Admin progress: every enrollment with full per-subject records
     * (sessional cells, each assignment/quiz with marks + file URLs, materials).
     *
     * @return list<array{
     *     enrollment_id: int,
     *     heading: string,
     *     roll_no: ?string,
     *     enrolled_on: ?string,
     *     left_on: ?string,
     *     is_previous: bool,
     *     is_current: bool,
     *     sessional_rows: list<array{
     *         subject_id: int,
     *         subject_name: string,
     *         cells: array<string, mixed>,
     *         total: ?float
     *     }>,
     *     subjects: list<array{
     *         subject_id: int,
     *         subject_name: string,
     *         subject_code: ?string,
     *         sessional: ?array{total: ?float, cells: array<string, mixed>},
     *         assignments: list<array<string, mixed>>,
     *         quizzes: list<array<string, mixed>>,
     *         materials: list<array<string, mixed>>
     *     }>
     * }>
     */
    public function progressSummary(Student $student): array
    {
        $blocks = [];

        foreach ($this->allEnrollmentsChronological($student) as $enrollment) {
            $batch = $enrollment->batch;
            if ($batch === null) {
                continue;
            }

            $isCurrent = (string) $enrollment->status === 'active' && $enrollment->left_on === null;
            $subjects = [];
            $sessionalRows = [];

            foreach ($this->subjectsForEnrollment($enrollment) as $subject) {
                $detail = $this->subjectDetailPayload($student, $enrollment, $subject);
                $subjects[] = [
                    'subject_id' => (int) $subject->id,
                    'subject_name' => (string) $subject->name,
                    'subject_code' => filled($subject->code) ? (string) $subject->code : null,
                    'sessional' => $detail['sessional'],
                    'assignments' => $detail['assignments'],
                    'quizzes' => $detail['quizzes'],
                    'materials' => $detail['materials'],
                ];

                if ($detail['sessional'] !== null) {
                    $sessionalRows[] = [
                        'subject_id' => (int) $subject->id,
                        'subject_name' => (string) $subject->name,
                        'cells' => $detail['sessional']['cells'],
                        'total' => $detail['sessional']['total'],
                    ];
                }
            }

            if ($subjects === [] && ! $isCurrent) {
                continue;
            }

            $blocks[] = [
                'enrollment_id' => (int) $enrollment->id,
                'heading' => $batch->displayLabel(),
                'roll_no' => $enrollment->roll_no !== null ? (string) $enrollment->roll_no : null,
                'enrolled_on' => $enrollment->enrolled_on?->toDateString(),
                'left_on' => $enrollment->left_on?->toDateString(),
                'is_previous' => ! $isCurrent,
                'is_current' => $isCurrent,
                'sessional_rows' => $sessionalRows,
                'subjects' => $subjects,
            ];
        }

        return $blocks;
    }

    /**
     * @return Collection<int, StudentBatchEnrollment>
     */
    public function allEnrollmentsChronological(Student $student): Collection
    {
        return StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where(function ($q): void {
                $q->where(function ($active): void {
                    $active->where('status', 'active')->whereNull('left_on');
                })->orWhere('status', 'transferred');
            })
            ->with(['batch.academicLevel', 'batch.academicYear'])
            ->orderBy('enrolled_on')
            ->orderBy('id')
            ->get()
            ->filter(fn (StudentBatchEnrollment $e) => $e->batch !== null)
            ->values();
    }

    public function assertOwnedEnrollment(Student $student, StudentBatchEnrollment $enrollment): void
    {
        abort_unless((int) $enrollment->student_id === (int) $student->id, 404);
    }

    public function assertArchivedEnrollment(StudentBatchEnrollment $enrollment): void
    {
        abort_unless((string) $enrollment->status === 'transferred', 404);
    }

    /**
     * Full semester brief (admin-style) for one enrollment — sessional + subject tasks/files.
     *
     * @return array{
     *     enrollment_id: int,
     *     heading: string,
     *     roll_no: ?string,
     *     enrolled_on: ?string,
     *     left_on: ?string,
     *     is_previous: bool,
     *     is_current: bool,
     *     sessional_rows: list<array{subject_id: int, subject_name: string, cells: array<string, mixed>, total: ?float}>,
     *     subjects: list<array<string, mixed>>
     * }
     */
    public function enrollmentBrief(Student $student, StudentBatchEnrollment $enrollment): array
    {
        $this->assertOwnedEnrollment($student, $enrollment);
        $enrollment->loadMissing(['batch.academicLevel', 'batch.academicYear']);
        $batch = $enrollment->batch;
        abort_if($batch === null, 404);

        $isCurrent = (string) $enrollment->status === 'active' && $enrollment->left_on === null;
        $subjects = [];
        $sessionalRows = [];

        foreach ($this->subjectsForEnrollment($enrollment) as $subject) {
            $detail = $this->subjectDetailPayload($student, $enrollment, $subject);
            $subjects[] = [
                'subject_id' => (int) $subject->id,
                'subject_name' => (string) $subject->name,
                'subject_code' => filled($subject->code) ? (string) $subject->code : null,
                'sessional' => $detail['sessional'],
                'assignments' => $detail['assignments'],
                'quizzes' => $detail['quizzes'],
                'materials' => $detail['materials'],
            ];

            if ($detail['sessional'] !== null) {
                $sessionalRows[] = [
                    'subject_id' => (int) $subject->id,
                    'subject_name' => (string) $subject->name,
                    'cells' => $detail['sessional']['cells'],
                    'total' => $detail['sessional']['total'],
                ];
            }
        }

        return [
            'enrollment_id' => (int) $enrollment->id,
            'heading' => $batch->displayLabel(),
            'roll_no' => $enrollment->roll_no !== null ? (string) $enrollment->roll_no : null,
            'enrolled_on' => $enrollment->enrolled_on?->toDateString(),
            'left_on' => $enrollment->left_on?->toDateString(),
            'is_previous' => ! $isCurrent,
            'is_current' => $isCurrent,
            'sessional_rows' => $sessionalRows,
            'subjects' => $subjects,
        ];
    }

    /**
     * @return list<array{label: string, url: ?string, kind: string}>
     */
    private function materialsForBatchSubject(int $batchId, int $subjectId): array
    {
        $outlines = CourseOutline::query()
            ->where('batch_id', $batchId)
            ->where('subject_id', $subjectId)
            ->with('attachments')
            ->orderBy('id')
            ->get();

        $materials = [];
        foreach ($outlines as $row) {
            $content = $row->contentOutline();
            $content->loadMissing('attachments');

            if (filled($content->book_pdf_path)) {
                $materials[] = [
                    'label' => 'Course book / outline PDF',
                    'url' => StoredPublicPath::url($content->book_pdf_path),
                    'kind' => 'pdf',
                ];
            }
            foreach ($content->attachments as $attachment) {
                $materials[] = [
                    'label' => (string) ($attachment->original_name ?? $attachment->title ?? 'Attachment'),
                    'url' => filled($attachment->file_path) ? StoredPublicPath::url($attachment->file_path) : null,
                    'kind' => 'file',
                ];
            }
        }

        return $materials;
    }

    /**
     * @return array{total: ?float, cells: array<string, mixed>}|null
     */
    private function sessionalEntryForSubject(Student $student, int $batchId, int $subjectId): ?array
    {
        $sheets = SessionalMarksheet::query()
            ->where('batch_id', $batchId)
            ->where('subject_id', $subjectId)
            ->with(['entries' => fn ($q) => $q->where('student_id', $student->id)])
            ->get();

        if ($sheets->isEmpty()) {
            return null;
        }

        $marksheet = $this->resultCards->preferMarksheetForResultCard($sheets)
            ?? $sheets
                ->filter(fn (SessionalMarksheet $s) => $s->entries->isNotEmpty())
                ->sortByDesc(fn (SessionalMarksheet $s) => $s->updated_at?->getTimestamp() ?? 0)
                ->first();

        $entry = $marksheet?->entries->first();
        if ($entry === null) {
            return null;
        }

        return [
            'total' => $entry->total_weighted !== null ? (float) $entry->total_weighted : null,
            'cells' => (array) ($entry->cells ?? []),
        ];
    }
}
