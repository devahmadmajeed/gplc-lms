<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\CourseFeedbackAnswer;
use App\Models\CourseFeedbackAssignment;
use App\Models\CourseFeedbackQuestion;
use App\Models\CourseFeedbackSubmission;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Support\BatchSubjectTeaching;
use App\Support\CourseFeedbackScale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentCourseFeedbackController extends Controller
{
    public function index(): View
    {
        $student = $this->authenticatedStudent();
        if ($student === null) {
            return view('lms.course-feedback.student.index', [
                'student' => null,
                'assignment' => null,
                'courses' => collect(),
            ]);
        }

        $batch = $student->currentEnrollment?->batch;
        $assignment = $batch !== null
            ? $this->openAssignmentForBatch($student->institute_id, $batch)
            : null;

        $courses = collect();
        if ($assignment !== null && $batch !== null) {
            $submittedKeys = CourseFeedbackSubmission::query()
                ->where('assignment_id', $assignment->id)
                ->where('student_id', $student->id)
                ->get(['subject_id', 'teacher_user_id'])
                ->map(fn ($row) => ((int) $row->subject_id).':'.((int) ($row->teacher_user_id ?? 0)))
                ->all();

            $rows = DB::table('batch_subjects as bs')
                ->join('subjects as s', 's.id', '=', 'bs.subject_id')
                ->where('bs.batch_id', $batch->id)
                ->orderBy('s.name')
                ->select([
                    's.id as subject_id',
                    's.name as subject_name',
                    'bs.teacher_name',
                    'bs.teacher_user_id',
                    'bs.teacher_2_user_id',
                ])
                ->get();

            $teacherIds = $rows->flatMap(fn ($row) => BatchSubjectTeaching::teacherIds($row))->unique()->values()->all();
            $teacherNames = User::query()
                ->whereIn('id', $teacherIds)
                ->pluck('name', 'id');

            foreach ($rows as $row) {
                $subjectId = (int) $row->subject_id;
                $ids = BatchSubjectTeaching::teacherIds($row);

                // Feedback is collected per assigned teacher (one form each when dual-taught).
                foreach ($ids as $teacherId) {
                    $key = $subjectId.':'.$teacherId;
                    $courses->push((object) [
                        'subject_id' => $subjectId,
                        'subject_name' => $row->subject_name,
                        'teacher_user_id' => $teacherId,
                        'teacher_name' => (string) ($teacherNames[$teacherId] ?? 'Teacher'),
                        'submitted' => in_array($key, $submittedKeys, true),
                    ]);
                }
            }
        }

        return view('lms.course-feedback.student.index', [
            'student' => $student,
            'batch' => $batch,
            'assignment' => $assignment,
            'courses' => $courses,
        ]);
    }

    public function create(Subject $subject, User $teacher): View|RedirectResponse
    {
        [$student, $batch, $assignment, $pivot] = $this->resolveWritableContext($subject, $teacher);

        $existing = CourseFeedbackSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->where('subject_id', $subject->id)
            ->where('teacher_user_id', $teacher->id)
            ->first();

        if ($existing !== null) {
            return redirect()
                ->route('student.feedback.index')
                ->with('status', 'You already submitted feedback for this teacher.');
        }

        $questions = CourseFeedbackQuestion::query()
            ->where('institute_id', $student->institute_id)
            ->active()
            ->ordered()
            ->get();

        abort_if($questions->isEmpty(), 404);

        return view('lms.course-feedback.student.form', [
            'student' => $student,
            'batch' => $batch,
            'assignment' => $assignment,
            'subject' => $subject,
            'teacher' => $teacher,
            'questions' => $questions,
            'scale' => CourseFeedbackScale::CHOICES,
            'teacherName' => $teacher->name,
        ]);
    }

    public function store(Request $request, Subject $subject, User $teacher): RedirectResponse
    {
        [$student, $batch, $assignment, $pivot] = $this->resolveWritableContext($subject, $teacher);

        $already = CourseFeedbackSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->where('subject_id', $subject->id)
            ->where('teacher_user_id', $teacher->id)
            ->exists();

        if ($already) {
            return redirect()
                ->route('student.feedback.index')
                ->with('status', 'You already submitted feedback for this teacher.');
        }

        $questions = CourseFeedbackQuestion::query()
            ->where('institute_id', $student->institute_id)
            ->active()
            ->ordered()
            ->get();

        abort_if($questions->isEmpty(), 404);

        $questionIds = $questions->pluck('id')->map(fn ($id) => (int) $id)->all();

        $validated = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*' => ['required', 'string', Rule::in(CourseFeedbackScale::codes())],
        ]);

        foreach ($questionIds as $qid) {
            if (! array_key_exists((string) $qid, $validated['answers']) && ! array_key_exists($qid, $validated['answers'])) {
                return back()->withInput()->withErrors(['answers' => 'Please answer every question.']);
            }
        }

        DB::transaction(function () use ($student, $batch, $assignment, $subject, $teacher, $questionIds, $validated): void {
            $submission = CourseFeedbackSubmission::query()->create([
                'institute_id' => $student->institute_id,
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'teacher_user_id' => $teacher->id,
                'teacher_2_user_id' => null,
                'submitted_at' => now(),
            ]);

            foreach ($questionIds as $qid) {
                $choice = $validated['answers'][(string) $qid] ?? $validated['answers'][$qid] ?? null;
                CourseFeedbackAnswer::query()->create([
                    'submission_id' => $submission->id,
                    'question_id' => $qid,
                    'choice' => $choice,
                ]);
            }
        });

        return redirect()
            ->route('student.feedback.index')
            ->with('status', 'Feedback submitted for '.$subject->name.' ('.$teacher->name.').');
    }

    /** @return array{0: Student, 1: \App\Models\Batch, 2: CourseFeedbackAssignment, 3: object} */
    private function resolveWritableContext(Subject $subject, User $teacher): array
    {
        $student = $this->authenticatedStudent();
        abort_if($student === null, 403);
        abort_unless($teacher->isTeacher(), 404);

        $batch = $student->currentEnrollment?->batch;
        abort_if($batch === null, 404);

        $assignment = $this->openAssignmentForBatch((int) $student->institute_id, $batch);
        abort_if($assignment === null, 404);

        $pivot = DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->first();
        abort_if($pivot === null, 404);

        $teacherIds = BatchSubjectTeaching::teacherIds($pivot);
        abort_unless(in_array((int) $teacher->id, $teacherIds, true), 404);

        return [$student, $batch, $assignment, $pivot];
    }

    private function openAssignmentForBatch(int $instituteId, object $batch): ?CourseFeedbackAssignment
    {
        return CourseFeedbackAssignment::query()
            ->where('institute_id', $instituteId)
            ->where('academic_year_id', (int) $batch->academic_year_id)
            ->where('academic_level_id', (int) $batch->academic_level_id)
            ->open()
            ->first();
    }

    private function authenticatedStudent(): ?Student
    {
        $user = Auth::guard('student')->user();
        if ($user === null) {
            return null;
        }

        return Student::query()
            ->where('user_id', (int) $user->id)
            ->with(['currentEnrollment.batch'])
            ->first();
    }
}
