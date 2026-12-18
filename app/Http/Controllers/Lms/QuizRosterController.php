<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Controllers\Lms\Concerns\RestrictsTeacherAssignments;
use App\Models\Quiz;
use App\Models\QuizFeedbackMessage;
use App\Models\QuizSubmission;
use App\Models\Student;
use App\Support\LmsDate;
use App\Support\LmsDocumentUpload;
use App\Support\LmsDueDate;
use App\Support\StoredPublicPath;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuizRosterController extends Controller
{
    use ResolvesDefaultInstitute;
    use RestrictsTeacherAssignments;

    public function show(Quiz $quiz): View
    {
        $this->assertQuizAccess($quiz);
        $quiz->load(['subject', 'batch.academicLevel', 'allowedStudents']);

        $students = $this->rosterStudents($quiz);
        $submissions = QuizSubmission::query()
            ->where('quiz_id', $quiz->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy(fn (QuizSubmission $s) => (int) $s->student_id);

        $gradingMeta = DB::table('batch_subjects')
            ->where('batch_id', $quiz->batch_id)
            ->where('subject_id', $quiz->subject_id)
            ->first();

        return view('lms.quizzes.roster', [
            'quiz' => $quiz,
            'students' => $students,
            'submissions' => $submissions,
            'gradingMeta' => $gradingMeta,
            'resubmitUntilByStudent' => $quiz->allowedStudents
                ->mapWithKeys(fn (Student $s) => [
                    (int) $s->id => $s->pivot->resubmit_until
                        ? Carbon::parse($s->pivot->resubmit_until)->timezone(LmsDueDate::timezone())->format('Y-m-d\TH:i')
                        : null,
                ])
                ->all(),
        ]);
    }

    public function updateSettings(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->assertQuizAccess($quiz);

        $validated = $request->validate([
            'max_marks' => [
                Rule::requiredIf(fn () => $quiz->usesMarksGrading()),
                'nullable',
                'numeric',
                'min:0',
                'max:9999',
            ],
            'allow_late_submission' => ['sometimes', 'boolean'],
            'late_due_at' => ['nullable', 'date'],
            'submissions_closed' => ['sometimes', 'boolean'],
            'grading_total_assignments' => ['nullable', 'integer', 'min:0', 'max:500'],
            'grading_total_quizzes' => ['nullable', 'integer', 'min:0', 'max:500'],
        ]);

        if ($quiz->usesMarksGrading()) {
            $quiz->max_marks = filled($validated['max_marks'] ?? null)
                ? round((float) $validated['max_marks'], 2)
                : null;
        }
        $quiz->allow_late_submission = $request->boolean('allow_late_submission');
        $quiz->submissions_closed = $request->boolean('submissions_closed');
        $quiz->late_due_at = filled($validated['late_due_at'] ?? null)
            ? Carbon::parse($validated['late_due_at'])
            : null;
        $quiz->save();

        if ($quiz->subject_id) {
            DB::table('batch_subjects')
                ->where('batch_id', $quiz->batch_id)
                ->where('subject_id', $quiz->subject_id)
                ->update([
                    'grading_total_assignments' => $validated['grading_total_assignments'] ?? null,
                    'grading_total_quizzes' => $validated['grading_total_quizzes'] ?? null,
                ]);
        }

        return redirect(staff_route('quizzes.roster', $quiz))
            ->with('status', 'Quiz settings saved.');
    }

    public function updateMarks(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->assertQuizAccess($quiz);

        if ($quiz->usesPfmdGrading()) {
            $pfmdKeys = array_keys(config('lms.assignment_pfmd_grades', []));
            $validated = $request->validate([
                'grade_label' => ['required', 'array'],
                'grade_label.*' => ['nullable', 'string', Rule::in($pfmdKeys)],
            ]);

            foreach ($validated['grade_label'] as $studentId => $label) {
                $studentId = (int) $studentId;
                if ($studentId <= 0) {
                    continue;
                }
                $submission = $this->submissionForStudent($quiz, $studentId);
                if ($submission === null) {
                    continue;
                }
                $submission->grade_label = filled($label) ? (string) $label : null;
                $submission->marks = null;
                $submission->save();
            }
        } else {
            $max = $quiz->usesPercentageGrading() ? 100 : ($quiz->max_marks ? (float) $quiz->max_marks : 9999);
            $validated = $request->validate([
                'marks' => ['required', 'array'],
                'marks.*' => ['nullable', 'numeric', 'min:0', 'max:'.$max],
            ]);

            foreach ($validated['marks'] as $studentId => $marksRaw) {
                $studentId = (int) $studentId;
                if ($studentId <= 0) {
                    continue;
                }
                $submission = $this->submissionForStudent($quiz, $studentId);
                if ($submission === null) {
                    continue;
                }
                $submission->marks = $marksRaw === null || $marksRaw === ''
                    ? null
                    : round((float) $marksRaw, 2);
                $submission->grade_label = null;
                $submission->save();
            }
        }

        return redirect(staff_route('quizzes.roster', $quiz))
            ->with('status', 'Grades updated.');
    }

    public function reassignSubmission(Request $request, Quiz $quiz, Student $student): RedirectResponse
    {
        $this->assertQuizAccess($quiz);
        abort_unless($this->studentOnRoster($quiz, $student), 404);

        $validated = $request->validate([
            'resubmit_until' => ['required', 'date'],
        ]);

        $until = Carbon::parse($validated['resubmit_until'], LmsDueDate::timezone());

        $submission = $this->submissionForStudent($quiz, (int) $student->id);
        if ($submission !== null) {
            if ($submission->file_path) {
                StoredPublicPath::delete($submission->file_path);
            }
            $submission->delete();
        }

        $existing = $quiz->allowedStudents()->get()->keyBy('id');
        $sync = [];
        foreach ($existing as $id => $row) {
            $sync[(int) $id] = [
                'resubmit_until' => $row->pivot->resubmit_until,
            ];
        }
        $sync[(int) $student->id] = ['resubmit_until' => $until];
        $quiz->allowedStudents()->sync($sync);
        $quiz->allow_late_submission = true;
        $quiz->save();

        return redirect(staff_route('quizzes.roster', $quiz))
            ->with('status', 'Student may resubmit until '.LmsDate::formatDateTime($until).' ('.LmsDueDate::timezoneLabel().').');
    }

    public function syncAllowedStudents(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->assertQuizAccess($quiz);

        $validated = $request->validate([
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['student_ids'] ?? [])));
        $existing = $quiz->allowedStudents()->get()->keyBy('id');
        $sync = [];
        foreach ($ids as $id) {
            $sync[$id] = [
                'resubmit_until' => $existing->get($id)?->pivot?->resubmit_until,
            ];
        }
        $quiz->allowedStudents()->sync($sync);

        return redirect(staff_route('quizzes.roster', $quiz))
            ->with('status', 'Late submission access updated for selected students.');
    }

    private function submissionForStudent(Quiz $quiz, int $studentId): ?QuizSubmission
    {
        return QuizSubmission::query()
            ->where('quiz_id', $quiz->id)
            ->where('student_id', $studentId)
            ->first();
    }

    /** @return Collection<int, Student> */
    private function rosterStudents(Quiz $quiz): Collection
    {
        if ($quiz->student_id) {
            return Student::query()->where('id', $quiz->student_id)->get();
        }

        return Student::query()
            ->whereHas('currentEnrollment', fn ($q) => $q->where('batch_id', $quiz->batch_id))
            ->orderByBatchRollNo((int) $quiz->batch_id)
            ->get();
    }

    private function studentOnRoster(Quiz $quiz, Student $student): bool
    {
        return $this->rosterStudents($quiz)->contains('id', $student->id);
    }

    public function feedbackThread(Quiz $quiz, Student $student): JsonResponse
    {
        $this->assertQuizAccess($quiz);
        abort_unless($this->studentOnRoster($quiz, $student), 404);

        $messages = QuizFeedbackMessage::query()
            ->where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->with('user')
            ->orderBy('id')
            ->get()
            ->map(fn (QuizFeedbackMessage $m) => $this->formatFeedbackMessage($m));

        return response()->json(['status' => 'ok', 'messages' => $messages]);
    }

    public function storeFeedback(Request $request, Quiz $quiz, Student $student): JsonResponse
    {
        $this->assertQuizAccess($quiz);
        abort_unless($this->studentOnRoster($quiz, $student), 404);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:5000', 'required_without:attachment'],
            'attachment' => LmsDocumentUpload::rules(),
        ]);

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentPath = StoredPublicPath::store($file, 'quizzes/feedback');
            $attachmentName = $file->getClientOriginalName();
        }

        $message = QuizFeedbackMessage::query()->create([
            'quiz_id' => $quiz->id,
            'student_id' => $student->id,
            'user_id' => (int) Auth::id(),
            'body' => trim((string) ($validated['body'] ?? '')),
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
        ]);
        $message->load('user');

        return response()->json([
            'status' => 'ok',
            'message' => $this->formatFeedbackMessage($message),
        ]);
    }

    public function studentFeedbackThread(Quiz $quiz): JsonResponse
    {
        [$student, $batch] = $this->studentAndBatch();
        abort_if($student === null || $batch === null, 404);
        abort_unless((int) $quiz->batch_id === (int) $batch->id, 404);

        $messages = QuizFeedbackMessage::query()
            ->where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->with('user')
            ->orderBy('id')
            ->get()
            ->map(fn (QuizFeedbackMessage $m) => $this->formatFeedbackMessage($m));

        return response()->json(['status' => 'ok', 'messages' => $messages]);
    }

    public function storeStudentFeedback(Request $request, Quiz $quiz): JsonResponse
    {
        [$student, $batch] = $this->studentAndBatch();
        abort_if($student === null || $batch === null, 404);
        abort_unless((int) $quiz->batch_id === (int) $batch->id, 404);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:5000', 'required_without:attachment'],
            'attachment' => LmsDocumentUpload::rules(),
        ]);

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentPath = StoredPublicPath::store($file, 'quizzes/feedback');
            $attachmentName = $file->getClientOriginalName();
        }

        $message = QuizFeedbackMessage::query()->create([
            'quiz_id' => $quiz->id,
            'student_id' => $student->id,
            'user_id' => (int) Auth::id(),
            'body' => trim((string) ($validated['body'] ?? '')),
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
        ]);
        $message->load('user');

        return response()->json([
            'status' => 'ok',
            'message' => $this->formatFeedbackMessage($message),
        ]);
    }

    /** @return array<string, mixed> */
    private function formatFeedbackMessage(QuizFeedbackMessage $message): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'author' => $message->user?->name ?? 'User',
            'role' => $message->user?->role ?? '',
            'at' => $message->created_at !== null ? LmsDate::formatDateTime($message->created_at) : null,
            'attachment_url' => $message->attachment_path ? StoredPublicPath::url($message->attachment_path) : null,
            'attachment_name' => $message->attachment_name,
        ];
    }

    /** @return array{0:?Student, 1:?object} */
    private function studentAndBatch(): array
    {
        $student = Student::query()
            ->with(['currentEnrollment.batch'])
            ->where('user_id', (int) Auth::id())
            ->first();

        if ($student === null || $student->currentEnrollment === null) {
            return [$student, null];
        }

        return [$student, $student->currentEnrollment->batch];
    }
}
