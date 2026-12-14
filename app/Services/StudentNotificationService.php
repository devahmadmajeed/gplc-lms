<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Batch;
use App\Models\CourseFeedbackAssignment;
use App\Models\CourseFeedbackSubmission;
use App\Models\FeeCharge;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use App\Models\Student;
use App\Support\BatchSubjectTeaching;
use App\Support\LmsDate;
use App\Support\MoneyAmount;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class StudentNotificationService
{
    private const ACTIONABLE_STATUSES = ['Pending', 'Late allowed', 'Overdue'];

    /**
     * Due assignments and quizzes for the post-login alert (no fees).
     *
     * @return list<array<string, mixed>>
     */
    public function loginAlertItems(Student $student): array
    {
        $batch = $student->currentEnrollment?->batch;
        if ($batch === null) {
            return [];
        }

        $items = array_merge(
            $this->buildAssignmentItems($student, $batch),
            $this->buildQuizItems($student, $batch),
            $this->buildFeedbackItems($student, $batch),
        );

        return $this->sortItems($items);
    }

    /**
     * @return array{assignments: int, quizzes: int}
     */
    public function pendingWorkCounts(Student $student): array
    {
        $items = $this->loginAlertItems($student);

        return [
            'assignments' => count(array_filter($items, fn (array $item): bool => ($item['type'] ?? '') === 'assignment')),
            'quizzes' => count(array_filter($items, fn (array $item): bool => ($item['type'] ?? '') === 'quiz')),
        ];
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, count: int}
     */
    public function previewFeed(Student $student, int $limit = 15): array
    {
        $all = $this->allItems($student);

        return [
            'items' => array_slice($all, 0, $limit),
            'total' => count($all),
            'count' => count($all),
        ];
    }

    public function paginatedFeed(Student $student, int $page = 1, int $perPage = 30): LengthAwarePaginator
    {
        $all = $this->allItems($student);

        return new LengthAwarePaginator(
            array_slice($all, ($page - 1) * $perPage, $perPage),
            count($all),
            $perPage,
            $page,
            ['path' => route('student.notifications')],
        );
    }

    public function pendingFeeBalance(Student $student): float
    {
        return app(StudentFeePickerService::class)->outstandingTotal(
            (int) $student->institute_id,
            (int) $student->id,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function allItems(Student $student): array
    {
        $batch = $student->currentEnrollment?->batch;
        $items = [];

        if ($batch !== null) {
            $items = array_merge(
                $this->buildAssignmentItems($student, $batch),
                $this->buildQuizItems($student, $batch),
                $this->buildFeedbackItems($student, $batch),
            );
        }

        $feeItem = $this->buildFeeItem($student);
        if ($feeItem !== null) {
            $items[] = $feeItem;
        }

        return $this->sortItems($items);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildAssignmentItems(Student $student, Batch $batch): array
    {
        $assignments = Assignment::query()
            ->where('batch_id', $batch->id)
            ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
            ->with('subject')
            ->orderBy('due_at')
            ->orderBy('id')
            ->get();

        if ($assignments->isEmpty()) {
            return [];
        }

        $submissions = AssignmentSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->get()
            ->keyBy(fn (AssignmentSubmission $s) => (int) $s->assignment_id);

        $items = [];
        foreach ($assignments as $assignment) {
            $submission = $submissions->get((int) $assignment->id);
            $status = $assignment->studentStatusFor($submission, $student);
            if (! in_array($status['label'], self::ACTIONABLE_STATUSES, true)) {
                continue;
            }

            $due = $assignment->effectiveDueAt();
            $subject = trim((string) ($assignment->subject?->name ?? 'General'));

            $items[] = [
                'id' => 'assignment-'.$assignment->id,
                'type' => 'assignment',
                'type_label' => 'Assignment',
                'title' => trim((string) $assignment->title) !== '' ? $assignment->title : 'Assignment',
                'body' => $subject.($due !== null ? ' · Due '.LmsDate::formatDateTime($due) : ''),
                'status' => $status['label'],
                'status_class' => $status['class'],
                'url' => route('student.assignments'),
                'sort_at' => $this->sortTimestamp($due),
                'occurred_at' => $due?->toIso8601String(),
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildQuizItems(Student $student, Batch $batch): array
    {
        $quizzes = Quiz::query()
            ->where('batch_id', $batch->id)
            ->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', $student->id))
            ->with('subject')
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->get();

        if ($quizzes->isEmpty()) {
            return [];
        }

        $submissions = QuizSubmission::query()
            ->where('student_id', $student->id)
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->get()
            ->keyBy(fn (QuizSubmission $s) => (int) $s->quiz_id);

        $items = [];
        foreach ($quizzes as $quiz) {
            $submission = $submissions->get((int) $quiz->id);
            $status = $quiz->studentStatusFor($submission, $student);
            if (! in_array($status['label'], self::ACTIONABLE_STATUSES, true)) {
                continue;
            }

            $due = $quiz->scheduled_at;
            $subject = trim((string) ($quiz->subject?->name ?? 'General'));

            $items[] = [
                'id' => 'quiz-'.$quiz->id,
                'type' => 'quiz',
                'type_label' => 'Quiz',
                'title' => trim((string) $quiz->title) !== '' ? $quiz->title : 'Quiz',
                'body' => $subject.($due !== null ? ' · Due '.LmsDate::formatDateTime($due) : ''),
                'status' => $status['label'],
                'status_class' => $status['class'],
                'url' => route('student.quizzes'),
                'sort_at' => $this->sortTimestamp($due),
                'occurred_at' => $due?->toIso8601String(),
            ];
        }

        return $items;
    }

    /**
     * Pending course-feedback forms for the student's current semester (0 if none assigned).
     */
    public function pendingFeedbackCount(Student $student): int
    {
        $batch = $student->currentEnrollment?->batch;
        if ($batch === null) {
            return 0;
        }

        $assignment = CourseFeedbackAssignment::query()
            ->where('institute_id', $student->institute_id)
            ->where('academic_year_id', (int) $batch->academic_year_id)
            ->where('academic_level_id', (int) $batch->academic_level_id)
            ->open()
            ->first();

        if ($assignment === null) {
            return 0;
        }

        return $this->pendingFeedbackSlotCount($student, $batch, $assignment);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildFeedbackItems(Student $student, Batch $batch): array
    {
        $assignment = CourseFeedbackAssignment::query()
            ->where('institute_id', $student->institute_id)
            ->where('academic_year_id', (int) $batch->academic_year_id)
            ->where('academic_level_id', (int) $batch->academic_level_id)
            ->open()
            ->first();

        if ($assignment === null) {
            return [];
        }

        $pending = $this->pendingFeedbackSlotCount($student, $batch, $assignment);
        if ($pending === 0) {
            return [];
        }

        $due = $assignment->expires_at;

        return [[
            'id' => 'course-feedback-'.$assignment->id,
            'type' => 'feedback',
            'type_label' => 'Feedback',
            'title' => $assignment->displayTitle(),
            'body' => $pending.' form'.($pending === 1 ? '' : 's').' pending'
                .($due !== null ? ' · Due '.LmsDate::formatDateTime($due) : ''),
            'status' => 'Pending',
            'status_class' => 'bg-rose-100 text-rose-900',
            'url' => route('student.feedback.index'),
            'sort_at' => $this->sortTimestamp($due),
            'occurred_at' => $due?->toIso8601String(),
        ]];
    }

    private function pendingFeedbackSlotCount(Student $student, Batch $batch, CourseFeedbackAssignment $assignment): int
    {
        $submittedKeys = CourseFeedbackSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->get(['subject_id', 'teacher_user_id'])
            ->map(fn ($row) => ((int) $row->subject_id).':'.((int) ($row->teacher_user_id ?? 0)))
            ->all();

        $rows = DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->get(['subject_id', 'teacher_user_id', 'teacher_2_user_id']);

        $pending = 0;
        foreach ($rows as $row) {
            foreach (BatchSubjectTeaching::teacherIds($row) as $teacherId) {
                $key = ((int) $row->subject_id).':'.$teacherId;
                if (! in_array($key, $submittedKeys, true)) {
                    $pending++;
                }
            }
        }

        return $pending;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildFeeItem(Student $student): ?array
    {
        $balance = $this->pendingFeeBalance($student);
        if ($balance <= 0) {
            return null;
        }

        $oldestDue = FeeCharge::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ['open', 'partial'])
            ->orderBy('due_on')
            ->orderBy('id')
            ->value('due_on');

        $due = $oldestDue !== null ? Carbon::parse($oldestDue) : null;

        return [
            'id' => 'fee-pending',
            'type' => 'fee',
            'type_label' => 'Fees',
            'title' => 'Pending fees',
            'body' => MoneyAmount::formatMoneyDisplay($balance).' outstanding',
            'status' => 'Due',
            'status_class' => 'bg-amber-100 text-amber-900',
            'url' => route('student.fee-ledger'),
            'sort_at' => $this->sortTimestamp($due),
            'occurred_at' => $due?->toIso8601String(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function sortItems(array $items): array
    {
        usort($items, function (array $a, array $b): int {
            $cmp = ($a['sort_at'] ?? PHP_INT_MAX) <=> ($b['sort_at'] ?? PHP_INT_MAX);
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcmp((string) ($a['title'] ?? ''), (string) ($b['title'] ?? ''));
        });

        return $items;
    }

    private function sortTimestamp(?Carbon $due): int
    {
        if ($due === null) {
            return PHP_INT_MAX;
        }

        if ($due->isPast()) {
            return $due->getTimestamp();
        }

        return $due->getTimestamp();
    }
}
