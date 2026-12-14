<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Controllers\Lms\Concerns\RestrictsTeacherAssignments;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Assignment;
use Illuminate\Validation\Rule;
use App\Models\Batch;
use App\Models\Student;
use App\Models\Subject;
use App\Services\CrossSectionContentPublishService;
use App\Support\LmsDueDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use App\Support\StoredPublicPath;

class AssignmentController extends Controller
{
    use ResolvesDefaultInstitute;
    use RestrictsTeacherAssignments;

    public function __construct(
        private CrossSectionContentPublishService $crossSectionPublish,
    ) {}

    public function index(): View
    {
        $instituteId = $this->defaultInstitute()->id;

        $assignments = Assignment::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $instituteId))
            ->when($this->isTeacher(), fn ($q) => $q->forTeacher((int) Auth::id()))
            ->with(['batch.academicLevel', 'batch.academicYear', 'subject'])
            ->orderByDesc('due_at')
            ->orderByDesc('id')
            ->paginate(25);

        return view('lms.assignments.index', compact('assignments'));
    }

    public function create(): View
    {
        $instituteId = $this->defaultInstitute()->id;

        $batches = $this->allowedAssignmentBatches()
            ->with(['academicLevel', 'academicYear'])
            ->orderForPicker()
            ->get();

        $subjects = $this->subjectsForAssignmentBatches($batches);
        $studentsByBatch = $this->studentsByBatch($instituteId, $batches->pluck('id')->all());

        return view('lms.assignments.create', compact('batches', 'subjects', 'studentsByBatch'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedAssignment($request);
        $share = $request->boolean('share_with_sections', true);
        $teacherUserId = $this->isTeacher() ? (int) Auth::id() : 0;

        $this->crossSectionPublish->publishAssignment($validated, $teacherUserId, $share);

        $message = 'Assignment created.';
        if ($share && empty($validated['student_id']) && ! empty($validated['subject_id'])) {
            $message = 'Assignment created and shared with other sections teaching this subject.';
        }

        return redirect(staff_route('assignments.index'))->with('status', $message);
    }

    public function edit(Assignment $assignment): View
    {
        $this->assertAssignmentAccess($assignment);

        $instituteId = $this->defaultInstitute()->id;
        $batches = $this->allowedAssignmentBatches()->with(['academicLevel', 'academicYear'])->orderForPicker()->get();
        $subjects = $this->subjectsForAssignmentBatches($batches);
        $studentsByBatch = $this->studentsByBatch($instituteId, $batches->pluck('id')->all());

        return view('lms.assignments.edit', compact('assignment', 'batches', 'subjects', 'studentsByBatch'));
    }

    public function update(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->assertAssignmentAccess($assignment);

        $validated = $this->validatedAssignment($request, $assignment);
        $assignment->update($validated);

        return redirect(staff_route('assignments.index'))->with('status', 'Assignment updated.');
    }

    public function destroy(Assignment $assignment): RedirectResponse
    {
        $this->assertAssignmentAccess($assignment);
        if ($assignment->pdf_path) {
            StoredPublicPath::delete($assignment->pdf_path);
        }
        $assignment->delete();

        return redirect(staff_route('assignments.index'))->with('status', 'Assignment deleted.');
    }

    private function validatedAssignment(Request $request, ?Assignment $assignment = null): array
    {
        $instituteId = $this->defaultInstitute()->id;

        $schemeKeys = array_keys(Assignment::gradingSchemeOptions());

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'title' => ['required', 'string', 'max:255'],
            'due_on' => ['nullable', 'date'],
            'due_time' => ['nullable', 'date_format:H:i'],
            'grading_scheme' => ['required', 'string', Rule::in($schemeKeys)],
            'max_marks' => [
                Rule::requiredIf(fn () => $request->input('grading_scheme') === Assignment::GRADING_MARKS),
                'nullable',
                'numeric',
                'min:0',
                'max:9999',
            ],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'pdf' => \App\Support\LmsDocumentUpload::rules(),
            'remove_pdf' => ['nullable', 'in:1'],
        ]);

        if (($validated['grading_scheme'] ?? Assignment::GRADING_MARKS) !== Assignment::GRADING_MARKS) {
            $validated['max_marks'] = null;
        } elseif (filled($validated['max_marks'] ?? null)) {
            $validated['max_marks'] = round((float) $validated['max_marks'], 2);
        } else {
            $validated['max_marks'] = null;
        }

        Batch::query()->where('institute_id', $instituteId)->findOrFail($validated['batch_id']);
        $subjectId = ! empty($validated['subject_id']) ? (int) $validated['subject_id'] : null;
        $this->assertTeacherCanManageAssignment((int) $validated['batch_id'], $subjectId);

        if ($subjectId !== null) {
            Subject::query()->where('institute_id', $instituteId)->findOrFail($subjectId);
        }

        if (! empty($validated['student_id'])) {
            Student::query()
                ->where('institute_id', $instituteId)
                ->where('id', (int) $validated['student_id'])
                ->whereHas('currentEnrollment', fn ($q) => $q->where('batch_id', (int) $validated['batch_id']))
                ->firstOrFail();
        }

        $validated['due_at'] = LmsDueDate::endOfDueDay(
            $validated['due_on'] ?? null,
            $validated['due_time'] ?? null,
        );
        unset($validated['due_time']);

        $existing = $assignment ?? $request->route('assignment');
        if ($request->boolean('remove_pdf') && $existing instanceof Assignment && $existing->pdf_path) {
            StoredPublicPath::delete($existing->pdf_path);
            $validated['pdf_path'] = null;
        }
        if ($request->hasFile('pdf')) {
            if ($existing instanceof Assignment && $existing->pdf_path) {
                StoredPublicPath::delete($existing->pdf_path);
            }
            $validated['pdf_path'] = StoredPublicPath::store($request->file('pdf'), 'assignments/pdf');
        }

        unset($validated['pdf'], $validated['remove_pdf']);

        return $validated;
    }

    /**
     * @param  list<int>  $batchIds
     */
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

    /** @return \Illuminate\Support\Collection<int, Subject> */
    private function subjectsForAssignmentBatches($batches)
    {
        if ($this->isTeacher()) {
            $subjectIds = DB::table('batch_subjects')
                ->whereIn('batch_id', $batches->pluck('id'))
                ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
                ->pluck('subject_id')
                ->unique()
                ->filter()
                ->all();

            return Subject::query()
                ->where('institute_id', $this->defaultInstitute()->id)
                ->whereIn('id', $subjectIds)
                ->orderBy('name')
                ->get();
        }

        return Subject::query()
            ->where('institute_id', $this->defaultInstitute()->id)
            ->orderBy('name')
            ->get();
    }
}
