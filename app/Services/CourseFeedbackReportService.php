<?php

namespace App\Services;

use App\Models\CourseFeedbackAnswer;
use App\Models\CourseFeedbackAssignment;
use App\Models\CourseFeedbackQuestion;
use App\Models\CourseFeedbackSubmission;
use App\Support\CourseFeedbackScale;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CourseFeedbackReportService
{
    /**
     * @param  list<string>|null  $choices  Limit detail rows to these scale codes (null = all).
     * @return array{
     *     submission_count: int,
     *     questions: Collection<int, object>,
     *     subjects: Collection<int, object>,
     *     details: Collection<int, object>
     * }
     */
    public function forAssignment(
        CourseFeedbackAssignment $assignment,
        ?int $subjectId = null,
        ?int $teacherUserId = null,
        ?array $choices = null,
    ): array {
        $submissionQuery = CourseFeedbackSubmission::query()
            ->where('assignment_id', $assignment->id);

        if ($subjectId) {
            $submissionQuery->where('subject_id', $subjectId);
        }

        if ($teacherUserId) {
            $submissionQuery->where('teacher_user_id', $teacherUserId);
        }

        $submissions = (clone $submissionQuery)
            ->with('subject:id,name')
            ->orderBy('subject_id')
            ->get(['id', 'subject_id']);

        $submissionIds = $submissions->pluck('id');
        $instituteId = (int) $assignment->institute_id;

        $subjects = $this->aggregateBySubject($instituteId, $submissions);

        return [
            'submission_count' => $submissionIds->count(),
            'questions' => $this->aggregateByQuestion($instituteId, $submissionIds),
            'subjects' => $subjects,
            'details' => $this->answerDetails($submissionIds, $choices),
        ];
    }

    /**
     * @param  Collection<int, CourseFeedbackSubmission>  $submissions
     * @return Collection<int, object>
     */
    private function aggregateBySubject(int $instituteId, Collection $submissions): Collection
    {
        if ($submissions->isEmpty()) {
            return collect();
        }

        $grouped = $submissions->groupBy(fn (CourseFeedbackSubmission $s) => (int) $s->subject_id);

        return $grouped
            ->map(function (Collection $rows, $subjectId) use ($instituteId) {
                $ids = $rows->pluck('id');
                $questions = $this->aggregateByQuestion($instituteId, $ids);
                $summary = $this->emptyCounts();
                foreach ($questions as $question) {
                    foreach (CourseFeedbackScale::codes() as $code) {
                        $summary[$code] += (int) ($question->counts[$code] ?? 0);
                    }
                }

                $first = $rows->first();

                return (object) [
                    'subject_id' => (int) $subjectId,
                    'subject_name' => (string) ($first?->subject?->name ?? 'Subject'),
                    'submission_count' => $ids->count(),
                    'questions' => $questions,
                    'summary' => $summary,
                    'summary_total' => array_sum($summary),
                ];
            })
            ->sortBy(fn ($row) => mb_strtolower($row->subject_name))
            ->values();
    }

    /**
     * @param  Collection<int, int>  $submissionIds
     * @param  list<string>|null  $choices
     * @return Collection<int, object>
     */
    public function answerDetails(Collection $submissionIds, ?array $choices = null): Collection
    {
        if ($submissionIds->isEmpty()) {
            return collect();
        }

        $query = DB::table('course_feedback_answers as a')
            ->join('course_feedback_submissions as subm', 'subm.id', '=', 'a.submission_id')
            ->join('course_feedback_questions as q', 'q.id', '=', 'a.question_id')
            ->join('students as st', 'st.id', '=', 'subm.student_id')
            ->join('subjects as sub', 'sub.id', '=', 'subm.subject_id')
            ->leftJoin('users as tu', 'tu.id', '=', 'subm.teacher_user_id')
            ->leftJoin('student_batch_enrollments as e', function ($join): void {
                $join->on('e.student_id', '=', 'subm.student_id')
                    ->on('e.batch_id', '=', 'subm.batch_id');
            })
            ->whereIn('a.submission_id', $submissionIds)
            ->orderBy('q.sort_order')
            ->orderBy('q.id')
            ->orderBy('sub.name')
            ->orderBy('st.full_name')
            ->select([
                'a.choice',
                'a.question_id',
                'q.body as question_body',
                'st.id as student_id',
                'st.full_name as student_name',
                'e.roll_no',
                'subm.subject_id',
                'sub.name as subject_name',
                'subm.teacher_user_id',
                'tu.name as teacher_name',
            ]);

        if ($choices !== null && $choices !== []) {
            $query->whereIn('a.choice', $choices);
        }

        return $query->get()->map(fn ($row) => (object) [
            'choice' => (string) $row->choice,
            'question_id' => (int) $row->question_id,
            'question_body' => (string) $row->question_body,
            'student_id' => (int) $row->student_id,
            'student_name' => (string) $row->student_name,
            'roll_no' => $row->roll_no ? (string) $row->roll_no : null,
            'subject_id' => (int) $row->subject_id,
            'subject_name' => (string) $row->subject_name,
            'teacher_user_id' => $row->teacher_user_id ? (int) $row->teacher_user_id : null,
            'teacher_name' => $row->teacher_name ? (string) $row->teacher_name : null,
        ]);
    }

    /**
     * @param  Collection<int, int>  $submissionIds
     * @return Collection<int, object>
     */
    private function aggregateByQuestion(int $instituteId, Collection $submissionIds): Collection
    {
        $questions = CourseFeedbackQuestion::query()
            ->where('institute_id', $instituteId)
            ->ordered()
            ->get();

        if ($submissionIds->isEmpty()) {
            return $questions->map(fn (CourseFeedbackQuestion $q) => (object) [
                'id' => $q->id,
                'body' => $q->body,
                'is_active' => $q->is_active,
                'counts' => $this->emptyCounts(),
                'total' => 0,
            ]);
        }

        $rows = CourseFeedbackAnswer::query()
            ->select('question_id', 'choice', DB::raw('COUNT(*) as total'))
            ->whereIn('submission_id', $submissionIds)
            ->groupBy('question_id', 'choice')
            ->get();

        $byQuestion = [];
        foreach ($rows as $row) {
            $byQuestion[(int) $row->question_id][(string) $row->choice] = (int) $row->total;
        }

        return $questions->map(function (CourseFeedbackQuestion $q) use ($byQuestion) {
            $counts = $this->emptyCounts();
            $raw = $byQuestion[$q->id] ?? [];
            foreach (CourseFeedbackScale::codes() as $code) {
                $counts[$code] = (int) ($raw[$code] ?? 0);
            }

            return (object) [
                'id' => $q->id,
                'body' => $q->body,
                'is_active' => $q->is_active,
                'counts' => $counts,
                'total' => array_sum($counts),
            ];
        });
    }

    /** @return array<string, int> */
    private function emptyCounts(): array
    {
        $counts = [];
        foreach (CourseFeedbackScale::codes() as $code) {
            $counts[$code] = 0;
        }

        return $counts;
    }
}
