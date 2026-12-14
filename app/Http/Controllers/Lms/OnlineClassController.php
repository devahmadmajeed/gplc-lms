<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Batch;
use App\Models\OnlineClass;
use App\Models\Student;
use App\Models\Subject;
use App\Support\BatchSubjectTeaching;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OnlineClassController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(): View
    {
        $user = Auth::user();
        $isTeacher = (string) $user?->role === 'teacher';

        $query = OnlineClass::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $this->defaultInstitute()->id))
            ->with(['batch.academicLevel', 'subject'])
            ->orderByDesc('scheduled_at');

        if ($isTeacher) {
            BatchSubjectTeaching::whereOwnsOrTeachesContent($query, (int) Auth::id(), 'online_classes');
        }

        $classes = $query->paginate(20);

        return view('lms.online-classes.index', [
            'classes' => $classes,
            'isTeacher' => $isTeacher,
        ]);
    }

    public function create(): View
    {
        return view('lms.online-classes.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $validated['teacher_user_id'] = (int) Auth::id();
        OnlineClass::query()->create($validated);

        return redirect(staff_route('online-classes.index'))->with('status', 'Online class scheduled.');
    }

    public function edit(OnlineClass $onlineClass): View
    {
        $this->assertAccess($onlineClass);

        return view('lms.online-classes.edit', array_merge($this->formData(), ['onlineClass' => $onlineClass]));
    }

    public function update(Request $request, OnlineClass $onlineClass): RedirectResponse
    {
        $this->assertAccess($onlineClass);
        $onlineClass->update($this->validated($request));

        return redirect(staff_route('online-classes.index'))->with('status', 'Online class updated.');
    }

    public function destroy(OnlineClass $onlineClass): RedirectResponse
    {
        $this->assertAccess($onlineClass);
        $onlineClass->delete();

        return redirect(staff_route('online-classes.index'))->with('status', 'Online class removed.');
    }

    public function studentIndex(): View
    {
        [$student, $batch] = $this->studentAndBatch();
        abort_if($student === null || $batch === null, 404);

        $subjectIds = DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->pluck('subject_id')
            ->all();

        $classes = OnlineClass::query()
            ->where('batch_id', $batch->id)
            ->where('is_active', true)
            ->where(function ($q) use ($subjectIds) {
                $q->whereNull('subject_id')
                    ->orWhereIn('subject_id', $subjectIds);
            })
            ->where('scheduled_at', '>=', now()->subDay())
            ->with(['subject', 'teacher'])
            ->orderBy('scheduled_at')
            ->get();

        return view('lms.portal.student-online-classes', [
            'student' => $student,
            'batch' => $batch,
            'classes' => $classes,
        ]);
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        $instituteId = $this->defaultInstitute()->id;
        $teacherBatchIds = DB::table('batch_subjects')
            ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
            ->pluck('batch_id')
            ->unique()
            ->all();

        $batches = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->when((string) Auth::user()?->role === 'teacher', fn ($q) => $q->whereIn('id', $teacherBatchIds))
            ->with(['academicLevel', 'academicYear'])
            ->orderForPicker()
            ->get();

        $subjects = Subject::query()->where('institute_id', $instituteId)->orderBy('name')->get();

        return compact('batches', 'subjects');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:255'],
            'zoom_url' => ['required', 'url', 'max:512'],
            'scheduled_at' => ['required', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:600'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        return $validated;
    }

    private function assertAccess(OnlineClass $onlineClass): void
    {
        $onlineClass->loadMissing('batch');
        abort_unless((int) $onlineClass->batch->institute_id === (int) $this->defaultInstitute()->id, 404);
        if ((string) Auth::user()?->role === 'teacher') {
            abort_unless((int) $onlineClass->teacher_user_id === (int) Auth::id(), 403);
        }
    }

    /** @return array{0:?Student, 1:null|object} */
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
