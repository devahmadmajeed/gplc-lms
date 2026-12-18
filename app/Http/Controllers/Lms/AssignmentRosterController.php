<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Controllers\Lms\Concerns\RestrictsTeacherAssignments;
use App\Models\Assignment;
use App\Models\AssignmentFeedbackMessage;
use App\Models\AssignmentSubmission;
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

class AssignmentRosterController extends Controller
{
    use ResolvesDefaultInstitute;
    use RestrictsTeacherAssignments;

    public function show(Assignment $assignment): View
    {
        $this->assertAssignmentAccess($assignment);
        $assignment->load(['subject', 'batch.academicLevel', 'batch.academicYear', 'allowedStudents']);

        $students = $this->rosterStudents($assignment);
        $submissions = AssignmentSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy(fn (AssignmentSubmission $s) => (int) $s->student_id);

        $gradingMeta = DB::table('batch_subjects')
            ->where('batch_id', $assignment->batch_id)
            ->where('subject_id', $assignment->subject_id)
            ->first();

        return view('lms.assignments.roster', [
            'assignment' => $assignment,
            'students' => $students,
            'submissions' => $submissions,
            'gradingMeta' => $gradingMeta,
            'resubmitUntilByStudent' => $assignment->allowedStudents
                ->mapWithKeys(fn (Student $s) => [
                    (int) $s->id => $s->pivot->resubmit_until
                        ? Carbon::parse($s->pivot->resubmit_until)->timezone(LmsDueDate::timezone())->format('Y-m-d\TH:i')
                        : null,
                ])
                ->all(),
        ]);
    }

    public function updateSettings(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->assertAssignmentAccess($assignment);

        $validated = $request->validate([
            'max_marks' => [
                Rule::requiredIf(fn () => $assignment->usesMarksGrading()),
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

        if ($assignment->usesMarksGrading()) {
            $assignment->max_marks = filled($validated['max_marks'] ?? null)
                ? round((float) $validated['max_marks'], 2)
                : null;
        }
        $assignment->allow_late_submission = $request->boolean('allow_late_submission');
        $assignment->submissions_closed = $request->boolean('submissions_closed');
        $assignment->late_due_at = filled($validated['late_due_at'] ?? null)
            ? Carbon::parse($validated['late_due_at'])
            : null;
        $assignment->save();

        if ($assignment->subject_id) {
            DB::table('batch_subjects')
                ->where('batch_id', $assignment->batch_id)
                ->where('subject_id', $assignment->subject_id)
                ->update([
                    'grading_total_assignments' => $validated['grading_total_assignments'] ?? null,
                    'grading_total_quizzes' => $validated['grading_total_quizzes'] ?? null,
                ]);
        }

        return redirect(staff_route('assignments.roster', $assignment))
            ->with('status', 'Assignment settings saved.');
    }

    public function updateMarks(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->assertAssignmentAccess($assignment);

        if ($assignment->usesPfmdGrading()) {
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
                $submission = $this->submissionForStudent($assignment, $studentId);
                if ($submission === null) {
                    continue;
                }
                $submission->grade_label = filled($label) ? (string) $label : null;
                $submission->marks = null;
                $submission->save();
            }
        } else {
            $max = $assignment->usesPercentageGrading() ? 100 : ($assignment->max_marks ? (float) $assignment->max_marks : 9999);
            $validated = $request->validate([
                'marks' => ['required', 'array'],
                'marks.*' => ['nullable', 'numeric', 'min:0', 'max:'.$max],
            ]);

            foreach ($validated['marks'] as $studentId => $marksRaw) {
                $studentId = (int) $studentId;
                if ($studentId <= 0) {
                    continue;
                }
                $submission = $this->submissionForStudent($assignment, $studentId);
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

        return redirect(staff_route('assignments.roster', $assignment))
            ->with('status', 'Grades updated.');
    }

    public function reassignSubmission(Request $request, Assignment $assignment, Student $student): RedirectResponse
    {
        $this->assertAssignmentAccess($assignment);
        abort_unless($this->studentOnRoster($assignment, $student), 404);

        $validated = $request->validate([
            'resubmit_until' => ['required', 'date'],
        ]);

        $until = Carbon::parse($validated['resubmit_until'], LmsDueDate::timezone());

        $submission = $this->submissionForStudent($assignment, (int) $student->id);
        if ($submission !== null) {
            if ($submission->file_path) {
                StoredPublicPath::delete($submission->file_path);
            }
            $submission->delete();
        }

        $existing = $assignment->allowedStudents()->get()->keyBy('id');
        $sync = [];
        foreach ($existing as $id => $row) {
            $sync[(int) $id] = [
                'resubmit_until' => $row->pivot->resubmit_until,
            ];
        }
        $sync[(int) $student->id] = ['resubmit_until' => $until];
        $assignment->allowedStudents()->sync($sync);
        $assignment->allow_late_submission = true;
        $assignment->save();

        return redirect(staff_route('assignments.roster', $assignment))
            ->with('status', 'Student may resubmit until '.LmsDate::formatDateTime($until).' ('.LmsDueDate::timezoneLabel().').');
    }

    public function syncAllowedStudents(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->assertAssignmentAccess($assignment);

        $validated = $request->validate([
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['student_ids'] ?? [])));
        $existing = $assignment->allowedStudents()->get()->keyBy('id');
        $sync = [];
        foreach ($ids as $id) {
            $sync[$id] = [
                'resubmit_until' => $existing->get($id)?->pivot?->resubmit_until,
            ];
        }
        $assignment->allowedStudents()->sync($sync);

        return redirect(staff_route('assignments.roster', $assignment))
            ->with('status', 'Late submission access updated for selected students.');
    }

    public function feedbackThread(Assignment $assignment, Student $student): JsonResponse
    {
        $this->assertAssignmentAccess($assignment);
        abort_unless($this->studentOnRoster($assignment, $student), 404);

        $messages = AssignmentFeedbackMessage::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->with('user')
            ->orderBy('id')
            ->get()
            ->map(fn (AssignmentFeedbackMessage $m) => $this->formatFeedbackMessage($m));

        return response()->json(['status' => 'ok', 'messages' => $messages]);
    }

    public function storeFeedback(Request $request, Assignment $assignment, Student $student): JsonResponse
    {
        $this->assertAssignmentAccess($assignment);
        abort_unless($this->studentOnRoster($assignment, $student), 404);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:5000', 'required_without:attachment'],
            'attachment' => LmsDocumentUpload::rules(),
        ]);

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentPath = StoredPublicPath::store($file, 'assignments/feedback');
            $attachmentName = $file->getClientOriginalName();
        }

        $message = AssignmentFeedbackMessage::query()->create([
            'assignment_id' => $assignment->id,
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

    public function studentFeedbackThread(Assignment $assignment): JsonResponse
    {
        [$student, $batch] = $this->studentAndBatch();
        abort_if($student === null || $batch === null, 404);
        abort_unless((int) $assignment->batch_id === (int) $batch->id, 404);

        $messages = AssignmentFeedbackMessage::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->with('user')
            ->orderBy('id')
            ->get()
            ->map(fn (AssignmentFeedbackMessage $m) => $this->formatFeedbackMessage($m));

        return response()->json(['status' => 'ok', 'messages' => $messages]);
    }

    public function storeStudentFeedback(Request $request, Assignment $assignment): JsonResponse
    {
        [$student, $batch] = $this->studentAndBatch();
        abort_if($student === null || $batch === null, 404);
        abort_unless((int) $assignment->batch_id === (int) $batch->id, 404);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:5000', 'required_without:attachment'],
            'attachment' => LmsDocumentUpload::rules(),
        ]);

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentPath = StoredPublicPath::store($file, 'assignments/feedback');
            $attachmentName = $file->getClientOriginalName();
        }

        $message = AssignmentFeedbackMessage::query()->create([
            'assignment_id' => $assignment->id,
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
    private function formatFeedbackMessage(AssignmentFeedbackMessage $message): array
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

    private function submissionForStudent(Assignment $assignment, int $studentId): ?AssignmentSubmission
    {
        return AssignmentSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->where('student_id', $studentId)
            ->first();
    }

    /** @return Collection<int, Student> */
    private function rosterStudents(Assignment $assignment): Collection
    {
        if ($assignment->student_id) {
            return Student::query()->where('id', $assignment->student_id)->get();
        }

        return Student::query()
            ->whereHas('currentEnrollment', fn ($q) => $q->where('batch_id', $assignment->batch_id))
            ->orderByBatchRollNo((int) $assignment->batch_id)
            ->get();
    }

    private function studentOnRoster(Assignment $assignment, Student $student): bool
    {
        return $this->rosterStudents($assignment)->contains('id', $student->id);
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
