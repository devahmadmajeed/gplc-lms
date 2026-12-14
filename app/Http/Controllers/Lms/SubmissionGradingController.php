<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Controllers\Lms\Concerns\RestrictsTeacherAssignments;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubmissionGradingController extends Controller
{
    use ResolvesDefaultInstitute;
    use RestrictsTeacherAssignments;

    public function assignmentSubmissions(Assignment $assignment): View
    {
        $this->assertAssignmentAccess($assignment);
        $assignment->load(['subject', 'batch.academicLevel', 'submissions.student.enrollments']);

        return view('lms.assignments.grades', compact('assignment'));
    }

    public function updateAssignmentSubmission(Request $request, AssignmentSubmission $submission): RedirectResponse
    {
        $assignment = $submission->assignment;
        $this->assertAssignmentAccess($assignment);
        abort_unless((int) $submission->assignment_id === (int) $assignment->id, 404);

        $max = $assignment->usesPercentageGrading()
            ? 100
            : ($assignment->max_marks ? (float) $assignment->max_marks : 9999);

        $validated = $request->validate([
            'marks' => ['nullable', 'numeric', 'min:0', 'max:'.$max],
            'teacher_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $marksRaw = $validated['marks'] ?? null;
        $submission->marks = $marksRaw === null || $marksRaw === ''
            ? null
            : round((float) $marksRaw, 2);
        $submission->teacher_note = $validated['teacher_note'] ?? null;
        $submission->save();

        return redirect(staff_route('assignments.submissions.index', $assignment))
            ->with('status', 'Marks saved.');
    }

    public function quizSubmissions(Quiz $quiz): View
    {
        $this->assertQuizAccess($quiz);
        $quiz->load(['subject', 'batch.academicLevel', 'submissions.student.enrollments']);

        return view('lms.quizzes.grades', compact('quiz'));
    }

    public function updateQuizSubmission(Request $request, QuizSubmission $submission): RedirectResponse
    {
        $quiz = $submission->quiz;
        $this->assertQuizAccess($quiz);
        abort_unless((int) $submission->quiz_id === (int) $quiz->id, 404);

        $validated = $request->validate([
            'marks' => ['nullable'],
            'teacher_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $marksRaw = $request->input('marks');
        $submission->marks = $marksRaw === null || $marksRaw === ''
            ? null
            : round((float) $marksRaw, 2);
        $submission->teacher_note = $validated['teacher_note'] ?? null;
        $submission->save();

        return redirect(staff_route('quizzes.submissions.index', $quiz))
            ->with('status', 'Marks saved.');
    }
}
