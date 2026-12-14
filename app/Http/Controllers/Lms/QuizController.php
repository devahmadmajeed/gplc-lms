<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Controllers\Lms\Concerns\RestrictsTeacherAssignments;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Quiz;
use App\Models\Student;
use App\Models\Subject;
use App\Services\CrossSectionContentPublishService;
use App\Support\LmsDocumentUpload;
use App\Support\StoredPublicPath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuizController extends Controller
{
    use ResolvesDefaultInstitute;
    use RestrictsTeacherAssignments;

    public function __construct(
        private CrossSectionContentPublishService $crossSectionPublish,
    ) {}

    public function index(): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $quizzes = Quiz::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $instituteId))
            ->when($this->isTeacher(), fn ($q) => $q->forTeacher((int) Auth::id()))
            ->with(['batch.academicLevel', 'batch.academicYear'])
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->paginate(25);

        return view('lms.quizzes.index', compact('quizzes'));
    }

    public function create(): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $batches = $this->allowedTeacherBatches()
            ->with(['academicLevel', 'academicYear'])
            ->orderForPicker()
            ->get();
        $subjects = Subject::query()->where('institute_id', $instituteId)->orderBy('name')->get();
        $studentsByBatch = $this->studentsByBatch($instituteId, $batches->pluck('id')->all());

        return view('lms.quizzes.create', compact('batches', 'subjects', 'studentsByBatch'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedQuiz($request);
        $share = $request->boolean('share_with_sections', true);
        $teacherUserId = $this->isTeacher() ? (int) Auth::id() : 0;

        $this->crossSectionPublish->publishQuiz($validated, $teacherUserId, $share);

        $message = 'Quiz scheduled.';
        if ($share && empty($validated['student_id']) && ! empty($validated['subject_id'])) {
            $message = 'Quiz scheduled and shared with other sections teaching this subject.';
        }

        return redirect(staff_route('quizzes.index'))->with('status', $message);
    }

    public function edit(Quiz $quiz): View
    {
        $this->assertQuizAccess($quiz);
        $instituteId = $this->defaultInstitute()->id;
        $batches = $this->allowedTeacherBatches()
            ->with(['academicLevel', 'academicYear'])
            ->orderForPicker()
            ->get();
        $subjects = Subject::query()->where('institute_id', $instituteId)->orderBy('name')->get();
        $studentsByBatch = $this->studentsByBatch($instituteId, $batches->pluck('id')->all());

        return view('lms.quizzes.edit', compact('quiz', 'batches', 'subjects', 'studentsByBatch'));
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->assertQuizAccess($quiz);
        $quiz->update($this->validatedQuiz($request, $quiz));

        return redirect(staff_route('quizzes.index'))->with('status', 'Quiz updated.');
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        $this->assertQuizAccess($quiz);
        if ($quiz->pdf_path) {
            StoredPublicPath::delete($quiz->pdf_path);
        }
        $quiz->delete();

        return redirect(staff_route('quizzes.index'))->with('status', 'Quiz deleted.');
    }

    public function assignToSection(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->assertQuizAccess($quiz);

        $validated = $request->validate([
            'target_batch_id' => ['required', 'integer', 'exists:batches,id'],
        ]);

        $targetBatch = Batch::query()
            ->where('institute_id', $this->defaultInstitute()->id)
            ->findOrFail((int) $validated['target_batch_id']);

        if ($this->isTeacher()) {
            $allowed = $this->crossSectionPublish
                ->quizAssignTargets($quiz, (int) Auth::id())
                ->contains(fn (Batch $batch) => (int) $batch->id === (int) $targetBatch->id);

            abort_unless($allowed, 403, 'You cannot assign this quiz to that section.');
        }

        try {
            $this->crossSectionPublish->assignQuizToBatch(
                $quiz,
                $targetBatch,
                $this->isTeacher() ? (int) Auth::id() : null,
            );
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['target_batch_id' => $exception->getMessage()]);
        }

        return redirect(staff_route('quizzes.index'))
            ->with('status', 'Quiz assigned to '.$targetBatch->name.'.');
    }

    private function validatedQuiz(Request $request, ?Quiz $quiz = null): array
    {
        $instituteId = $this->defaultInstitute()->id;
        $schemeKeys = array_keys(Quiz::gradingSchemeOptions());
        $resourceMode = $request->input('resource_mode', Quiz::RESOURCE_FILE);

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'title' => ['required', 'string', 'max:255'],
            'scheduled_at' => ['required', 'date'],
            'resource_mode' => ['required', 'string', Rule::in([Quiz::RESOURCE_FILE, Quiz::RESOURCE_LINK])],
            'link_url' => [
                Rule::requiredIf($resourceMode === Quiz::RESOURCE_LINK),
                'nullable',
                'url',
                'max:512',
            ],
            'grading_scheme' => ['required', 'string', Rule::in($schemeKeys)],
            'max_marks' => [
                Rule::requiredIf(fn () => $request->input('grading_scheme') === Assignment::GRADING_MARKS),
                'nullable',
                'numeric',
                'min:0',
                'max:9999',
            ],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'pdf' => [
                Rule::requiredIf($resourceMode === Quiz::RESOURCE_FILE && ! $quiz?->pdf_path),
                'nullable',
                'file',
                'mimes:'.LmsDocumentUpload::mimeRule(),
                'max:12288',
            ],
            'remove_pdf' => ['nullable', 'in:1'],
        ]);

        if (($validated['grading_scheme'] ?? Quiz::GRADING_MARKS) !== Quiz::GRADING_MARKS) {
            $validated['max_marks'] = null;
        } elseif (filled($validated['max_marks'] ?? null)) {
            $validated['max_marks'] = round((float) $validated['max_marks'], 2);
        } else {
            $validated['max_marks'] = null;
        }

        if ($resourceMode === Quiz::RESOURCE_LINK) {
            $validated['pdf_path'] = null;
            if ($quiz?->pdf_path) {
                StoredPublicPath::delete($quiz->pdf_path);
            }
        } else {
            $validated['link_url'] = null;
        }

        $this->allowedTeacherBatches()->findOrFail($validated['batch_id']);
        if ($this->isTeacher()) {
            $this->assertTeacherCanManageAssignment((int) $validated['batch_id'], filled($validated['subject_id'] ?? null) ? (int) $validated['subject_id'] : null);
        }
        if (! empty($validated['subject_id'])) {
            Subject::query()->where('institute_id', $instituteId)->findOrFail($validated['subject_id']);
        }
        if (! empty($validated['student_id'])) {
            Student::query()
                ->where('institute_id', $instituteId)
                ->where('id', (int) $validated['student_id'])
                ->whereHas('currentEnrollment', fn ($q) => $q->where('batch_id', (int) $validated['batch_id']))
                ->firstOrFail();
        }

        if ($request->boolean('remove_pdf') && $quiz?->pdf_path) {
            StoredPublicPath::delete($quiz->pdf_path);
            $validated['pdf_path'] = null;
        }
        if ($request->hasFile('pdf')) {
            if ($quiz?->pdf_path) {
                StoredPublicPath::delete($quiz->pdf_path);
            }
            $validated['pdf_path'] = StoredPublicPath::store($request->file('pdf'), 'quizzes/pdf');
        }

        unset($validated['pdf'], $validated['remove_pdf']);

        return $validated;
    }

    /** @param  list<int>  $batchIds */
    private function studentsByBatch(int $instituteId, array $batchIds = []): array
    {
        $rows = Student::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->whereHas('currentEnrollment', function ($q) use ($batchIds): void {
                if ($batchIds !== []) {
                    $q->whereIn('batch_id', $batchIds);
                }
            })
            ->with('currentEnrollment')
            ->orderByRollNo()
            ->get(['id', 'full_name']);

        $map = [];
        foreach ($rows as $student) {
            $batchId = $student->currentEnrollment?->batch_id;
            if (! $batchId) {
                continue;
            }
            $map[$batchId] ??= [];
            $map[$batchId][] = ['id' => $student->id, 'name' => $student->full_name];
        }

        return $map;
    }
}
