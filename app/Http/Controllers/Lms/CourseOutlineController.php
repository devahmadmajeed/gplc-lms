<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\RespondsWithAjaxForm;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Requests\StoreCourseOutlineRequest;
use App\Http\Requests\UpdateCourseOutlineRequest;
use App\Models\Batch;
use App\Models\CourseOutline;
use App\Models\CourseOutlineAttachment;
use App\Models\CourseOutlineModule;
use App\Models\CourseOutlineTopic;
use App\Models\Subject;
use App\Services\CourseOutlineCopyService;
use App\Services\CourseOutlineLinkService;
use App\Services\TeacherSiblingBatchService;
use App\Support\BatchSubjectTeaching;
use App\Support\StoredPublicPath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CourseOutlineController extends Controller
{
    use ResolvesDefaultInstitute;
    use RespondsWithAjaxForm;

    public function __construct(
        private CourseOutlineCopyService $outlineCopy,
        private CourseOutlineLinkService $outlineLink,
        private TeacherSiblingBatchService $siblingBatches,
    ) {}

    public function filesIndex(Request $request): View
    {
        $this->assertAdminStaff();
        $instituteId = $this->defaultInstitute()->id;
        $batches = Batch::forDropdown($instituteId);

        $batchId = $request->filled('batch_id') ? (int) $request->query('batch_id') : 0;
        $selectedBatch = null;
        $subjectCards = collect();

        if ($batchId > 0) {
            $selectedBatch = Batch::query()
                ->where('institute_id', $instituteId)
                ->whereKey($batchId)
                ->with(['academicLevel', 'academicYear'])
                ->firstOrFail();

            $subjectCards = $selectedBatch->subjects()
                ->orderBy('name')
                ->get()
                ->map(function (Subject $subject) use ($selectedBatch) {
                    $primaryTeacherId = DB::table('batch_subjects')
                        ->where('batch_id', $selectedBatch->id)
                        ->where('subject_id', $subject->id)
                        ->value('teacher_user_id');

                    $outlineQuery = CourseOutline::query()
                        ->where('batch_id', $selectedBatch->id)
                        ->where('subject_id', $subject->id)
                        ->with('attachments');

                    if ($primaryTeacherId) {
                        $outlineQuery->where('teacher_user_id', $primaryTeacherId);
                    }

                    $outline = $outlineQuery->orderBy('id')->first();

                    return (object) [
                        'batch' => $selectedBatch,
                        'subject' => $subject,
                        'outline' => $outline?->contentOutline(),
                    ];
                });
        }

        return view('lms.course-outline-files.index', [
            'batches' => $batches,
            'selectedBatch' => $selectedBatch,
            'subjectCards' => $subjectCards,
        ]);
    }

    public function index(): View
    {
        $outlines = CourseOutline::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $this->defaultInstitute()->id))
            ->when($this->isTeacher(), function ($q): void {
                $id = (int) Auth::id();
                $q->where(function ($ownership) use ($id): void {
                    $ownership->where('teacher_user_id', $id)
                        ->orWhereNull('teacher_user_id');
                });
                BatchSubjectTeaching::whereAssignedToContent($q, $id, 'course_outlines');
            })
            ->with(['batch.academicLevel', 'batch.academicYear', 'subject', 'teacher', 'topics', 'sourceOutline.topics'])
            ->orderByDesc('id')
            ->paginate(20);

        return view('lms.course-outlines.index', compact('outlines'));
    }

    public function create(): View
    {
        $batches = $this->allowedBatches()->with(['academicLevel', 'academicYear'])->orderForPicker()->get();

        return view('lms.course-outlines.create', [
            'batches' => $batches,
            'subjectsByBatch' => $this->subjectsByBatch($batches),
        ]);
    }

    public function store(StoreCourseOutlineRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $batch = $this->resolveAllowedBatch((int) $validated['batch_id']);
        $subject = $this->resolveAllowedSubject($batch, (int) $validated['subject_id']);
        $share = $request->boolean('share_with_sections', true);
        $teacherUserId = $this->isTeacher()
            ? (int) Auth::id()
            : ($this->teacherForOutline($batch, $subject) ?? (int) Auth::id());

        if (CourseOutline::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->where('teacher_user_id', $teacherUserId)
            ->exists()) {
            return redirect(staff_route('course-outlines.index'))->withErrors([
                'subject_id' => 'You already have an outline for this class and subject.',
            ]);
        }

        $existingCanonical = $share
            ? $this->outlineLink->findExistingCanonicalOutline((int) $batch->id, (int) $subject->id, (int) $teacherUserId)
            : null;

        if ($existingCanonical !== null) {
            $outline = $this->outlineLink->linkToBatch($existingCanonical, $batch);

            return redirect(staff_route('course-outlines.edit', $outline))
                ->with('status', 'Linked to the shared syllabus for '.$subject->name.' — updates from the main section appear here automatically.');
        }

        $outline = CourseOutline::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherUserId,
        ]);

        $linked = $share ? $this->outlineLink->linkToAllSiblings($outline) : 0;
        $status = 'Syllabus breakdown created. Add weekly topics below.';
        if ($linked > 0) {
            $status .= ' Shared with '.$linked.' other section'.($linked === 1 ? '' : 's').'.';
        }

        return redirect(staff_route('course-outlines.edit', $outline))->with('status', $status);
    }

    public function linkToSection(Request $request, CourseOutline $courseOutline): RedirectResponse
    {
        $outline = $this->resolveOutline($courseOutline);
        $source = $outline->contentOutline();

        $validated = $request->validate([
            'target_batch_id' => ['required', 'integer'],
        ]);

        $targetBatch = $this->resolveAllowedBatch((int) $validated['target_batch_id']);
        abort_unless(
            $this->outlineLink->linkTargets($source)->contains(fn (Batch $batch) => (int) $batch->id === (int) $targetBatch->id),
            422,
            'That section is not available for sharing.',
        );

        try {
            $linked = $this->outlineLink->linkToBatch($source, $targetBatch);
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['target_batch_id' => $exception->getMessage()])->withInput();
        }

        return redirect(staff_route('course-outlines.edit', $linked))
            ->with('status', 'Outline linked to '.$targetBatch->name.'. Content stays in sync with the main section.');
    }

    public function copyToSection(Request $request, CourseOutline $courseOutline): RedirectResponse
    {
        $outline = $this->resolveOutline($courseOutline);
        $source = $outline->contentOutline();

        $validated = $request->validate([
            'target_batch_id' => ['required', 'integer'],
        ]);

        $targetBatch = $this->resolveAllowedBatch((int) $validated['target_batch_id']);
        abort_unless(
            $this->outlineCopy->copyTargets($source)->contains(fn (Batch $batch) => (int) $batch->id === (int) $targetBatch->id),
            422,
            'That section is not available for copying.',
        );

        try {
            $copy = $this->outlineCopy->copyToBatch($source, $targetBatch);
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['target_batch_id' => $exception->getMessage()])->withInput();
        }

        return redirect(staff_route('course-outlines.edit', $copy))
            ->with('status', 'Outline copied to '.$targetBatch->name.'. Topics and files were duplicated — you can edit that section separately.');
    }

    public function edit(CourseOutline $courseOutline): View
    {
        $outline = $this->resolveOutline($courseOutline);
        $workingOutline = $outline->contentOutline();
        $workingOutline->load(['batch.academicLevel', 'subject', 'topics.modules', 'attachments']);
        $linkTargets = $this->outlineLink->linkTargets($workingOutline);
        $copyTargets = $this->outlineCopy->copyTargets($workingOutline);

        return view('lms.course-outlines.edit', compact('outline', 'workingOutline', 'linkTargets', 'copyTargets'));
    }

    public function update(UpdateCourseOutlineRequest $request, CourseOutline $courseOutline): RedirectResponse|JsonResponse
    {
        $outline = $this->resolveOutline($courseOutline);
        $workingOutline = $outline->contentOutline();
        $validated = $request->validated();
        if ($request->boolean('remove_book_pdf') && $workingOutline->book_pdf_path) {
            StoredPublicPath::delete($workingOutline->book_pdf_path);
            $workingOutline->book_pdf_path = null;
        }
        if ($request->hasFile('book_pdf')) {
            if ($workingOutline->book_pdf_path) {
                StoredPublicPath::delete($workingOutline->book_pdf_path);
            }
            $workingOutline->book_pdf_path = StoredPublicPath::store($request->file('book_pdf'), 'course-outlines/books');
        }
        $workingOutline->book_title = $validated['book_title'] ?? null;
        $workingOutline->book_reference = $validated['book_reference'] ?? null;
        $workingOutline->notes = $validated['notes'] ?? null;
        $workingOutline->save();

        return $this->ajaxOrRedirect(
            $request,
            redirect(staff_route('course-outlines.edit', $outline))->with('status', 'Course details updated.'),
            'Course details updated.',
        );
    }

    public function storeAttachments(Request $request): RedirectResponse|JsonResponse
    {
        $this->assertAdminStaff();

        $validated = $request->validate([
            'batch_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'document_title' => ['nullable', 'string', 'max:255'],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['file', 'max:20480', 'mimes:pdf,doc,docx,jpg,jpeg,ppt,pptx'],
        ]);

        $batch = $this->resolveAdminBatch((int) $validated['batch_id']);
        $subject = $this->resolveAdminSubject($batch, (int) $validated['subject_id']);
        $outline = $this->findOrCreateAdminOutline($batch, $subject);
        $workingOutline = $outline->contentOutline();

        $defaultTitle = trim((string) ($validated['document_title'] ?? ''));
        $added = 0;

        foreach ($request->file('files', []) as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $kind = $this->kindFromUploadedFile($file);
            $path = StoredPublicPath::store($file, 'course-outlines/'.$kind);
            $title = $defaultTitle !== '' ? $defaultTitle : $file->getClientOriginalName();
            $sort = ((int) $workingOutline->attachments()->max('sort_order')) + 1;
            $workingOutline->attachments()->create([
                'kind' => $kind,
                'title' => $title,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'sort_order' => $sort,
            ]);
            $added++;
        }

        if ($added === 0) {
            throw ValidationException::withMessages([
                'files' => 'Add at least one outline file.',
            ]);
        }

        $workingOutline->visible_to_students = true;
        $workingOutline->save();

        return $this->ajaxOrRedirect(
            $request,
            $this->redirectToFilesIndex($batch, 'Course outline file'.($added === 1 ? '' : 's').' uploaded.', (int) $subject->id),
            'Outline files uploaded.',
        );
    }

    public function destroyAttachment(Request $request, CourseOutlineAttachment $attachment): RedirectResponse|JsonResponse
    {
        $this->assertAdminStaff();
        $attachment->load('outline.batch');
        $outline = $this->resolveAdminOutline($attachment->outline);
        abort_unless((int) $attachment->course_outline_id === (int) $outline->contentOutline()->id, 404);

        $batch = $outline->batch;
        StoredPublicPath::delete($attachment->file_path);
        $attachment->delete();

        return $this->ajaxOrRedirect(
            $request,
            $this->redirectToFilesIndex($batch, 'Course outline file removed.', (int) $outline->subject_id),
            'Outline file removed.',
        );
    }

    public function destroy(CourseOutline $courseOutline): RedirectResponse
    {
        $outline = $this->resolveOutline($courseOutline);
        $workingOutline = $outline->contentOutline();

        if ($outline->isMirror()) {
            $outline->delete();

            return redirect(staff_route('course-outlines.index'))->with('status', 'Section link removed.');
        }

        foreach ($workingOutline->mirrors as $mirror) {
            $mirror->delete();
        }
        if ($workingOutline->book_pdf_path) {
            StoredPublicPath::delete($workingOutline->book_pdf_path);
        }
        foreach ($workingOutline->attachments as $attachment) {
            StoredPublicPath::delete($attachment->file_path);
        }
        $workingOutline->delete();

        return redirect(staff_route('course-outlines.index'))->with('status', 'Course outline deleted.');
    }

    public function storeTopic(Request $request, CourseOutline $courseOutline): RedirectResponse|JsonResponse
    {
        $outline = $this->resolveOutline($courseOutline);
        $workingOutline = $outline->contentOutline();
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'week_number' => ['required', 'integer', 'between:1,16'],
        ]);

        $topic = CourseOutlineTopic::query()->create([
            'course_outline_id' => $workingOutline->id,
            'title' => $validated['title'],
            'week_number' => (int) $validated['week_number'],
            'sort_order' => ((int) $workingOutline->topics()->max('sort_order')) + 1,
        ]);

        $weekCount = $workingOutline->topics()->where('week_number', (int) $topic->week_number)->count();

        $html = view('lms.course-outlines.partials.topic-card', [
            'outline' => $outline,
            'topic' => $topic,
        ])->render();

        return $this->ajaxOrRedirect(
            $request,
            redirect(staff_route('course-outlines.edit', $outline))->with('status', 'Topic added.'),
            'Topic added.',
            [
                'html' => $html,
                'week_count' => $weekCount,
            ],
        );
    }

    public function updateTopicCompletion(Request $request, CourseOutline $courseOutline, CourseOutlineTopic $topic): RedirectResponse|JsonResponse
    {
        $outline = $this->resolveOutline($courseOutline);
        $workingOutline = $outline->contentOutline();
        abort_unless((int) $topic->course_outline_id === (int) $workingOutline->id, 404);

        $validated = $request->validate([
            'completion_status' => ['required', 'in:completed,incomplete'],
            'incomplete_reason' => ['nullable', 'string', 'max:2000', 'required_if:completion_status,incomplete'],
        ]);

        if ($validated['completion_status'] === CourseOutlineTopic::STATUS_COMPLETED) {
            $topic->completion_status = CourseOutlineTopic::STATUS_COMPLETED;
            $topic->incomplete_reason = null;
        } else {
            $topic->completion_status = CourseOutlineTopic::STATUS_INCOMPLETE;
            $topic->incomplete_reason = $validated['incomplete_reason'];
        }
        $topic->save();
        $topic->refresh();

        $html = view('lms.course-outlines.partials.topic-card', [
            'outline' => $outline,
            'topic' => $topic,
        ])->render();

        return $this->ajaxOrRedirect(
            $request,
            redirect(staff_route('course-outlines.edit', $outline))->with('status', 'Topic status updated.'),
            'Topic status updated.',
            [
                'replace' => '#topic-card-'.$topic->id,
                'html' => $html,
            ],
        );
    }

    public function updateTopic(Request $request, CourseOutline $courseOutline, CourseOutlineTopic $topic): RedirectResponse|JsonResponse
    {
        $outline = $this->resolveOutline($courseOutline);
        $workingOutline = $outline->contentOutline();
        abort_unless((int) $topic->course_outline_id === (int) $workingOutline->id, 404);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'week_number' => ['required', 'integer', 'between:1,16'],
        ]);
        $topic->update([
            'title' => $validated['title'],
            'week_number' => (int) $validated['week_number'],
        ]);

        return $this->ajaxOrRedirect(
            $request,
            redirect(staff_route('course-outlines.edit', $outline))->with('status', 'Topic updated.'),
            'Topic updated.',
            ['title' => $topic->title],
        );
    }

    public function destroyTopic(Request $request, CourseOutline $courseOutline, CourseOutlineTopic $topic): RedirectResponse|JsonResponse
    {
        $outline = $this->resolveOutline($courseOutline);
        $workingOutline = $outline->contentOutline();
        abort_unless((int) $topic->course_outline_id === (int) $workingOutline->id, 404);
        $weekNumber = (int) $topic->week_number;
        $topic->delete();
        $weekCount = $workingOutline->topics()->where('week_number', $weekNumber)->count();

        return $this->ajaxOrRedirect(
            $request,
            redirect(staff_route('course-outlines.edit', $outline))->with('status', 'Topic removed.'),
            'Topic removed.',
            ['week_count' => $weekCount],
        );
    }

    public function storeModule(Request $request, CourseOutline $courseOutline, CourseOutlineTopic $topic): RedirectResponse|JsonResponse
    {
        $outline = $this->resolveOutline($courseOutline);
        $workingOutline = $outline->contentOutline();
        abort_unless((int) $topic->course_outline_id === (int) $workingOutline->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'week_number' => ['nullable', 'integer', 'between:1,16'],
            'video_url' => ['nullable', 'url', 'max:512'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'pdf' => \App\Support\LmsDocumentUpload::rules(),
            'pptx' => ['nullable', 'file', 'mimetypes:application/vnd.openxmlformats-officedocument.presentationml.presentation,application/vnd.ms-powerpoint', 'max:20480'],
        ]);

        $module = CourseOutlineModule::query()->create([
            'course_outline_topic_id' => $topic->id,
            'title' => $validated['title'],
            'week_number' => isset($validated['week_number']) ? (int) $validated['week_number'] : (int) ($topic->week_number ?: 1),
            'video_url' => $validated['video_url'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'pdf_path' => $request->hasFile('pdf') ? StoredPublicPath::store($request->file('pdf'), 'course-outlines/pdf') : null,
            'pptx_path' => $request->hasFile('pptx') ? StoredPublicPath::store($request->file('pptx'), 'course-outlines/pptx') : null,
            'sort_order' => ((int) $topic->modules()->max('sort_order')) + 1,
        ]);

        $topic->load('modules');
        $html = view('lms.course-outlines.partials.module-card', [
            'outline' => $outline,
            'topic' => $topic,
            'module' => $module,
        ])->render();

        return $this->ajaxOrRedirect(
            $request,
            redirect(staff_route('course-outlines.edit', $outline))->with('status', 'Module added.'),
            'Module added.',
            [
                'html' => $html,
                'module_count' => $topic->modules->count(),
            ],
        );
    }

    public function updateModule(Request $request, CourseOutline $courseOutline, CourseOutlineTopic $topic, CourseOutlineModule $module): RedirectResponse|JsonResponse
    {
        $outline = $this->resolveOutline($courseOutline);
        $workingOutline = $outline->contentOutline();
        abort_unless((int) $topic->course_outline_id === (int) $workingOutline->id, 404);
        abort_unless((int) $module->course_outline_topic_id === (int) $topic->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'week_number' => ['nullable', 'integer', 'between:1,16'],
            'video_url' => ['nullable', 'url', 'max:512'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'pdf' => \App\Support\LmsDocumentUpload::rules(),
            'pptx' => ['nullable', 'file', 'mimetypes:application/vnd.openxmlformats-officedocument.presentationml.presentation,application/vnd.ms-powerpoint', 'max:20480'],
            'remove_pdf' => ['nullable', 'in:1'],
            'remove_pptx' => ['nullable', 'in:1'],
        ]);

        if ($request->boolean('remove_pdf') && $module->pdf_path) {
            StoredPublicPath::delete($module->pdf_path);
            $module->pdf_path = null;
        }
        if ($request->boolean('remove_pptx') && $module->pptx_path) {
            StoredPublicPath::delete($module->pptx_path);
            $module->pptx_path = null;
        }
        if ($request->hasFile('pdf')) {
            if ($module->pdf_path) {
                StoredPublicPath::delete($module->pdf_path);
            }
            $module->pdf_path = StoredPublicPath::store($request->file('pdf'), 'course-outlines/pdf');
        }
        if ($request->hasFile('pptx')) {
            if ($module->pptx_path) {
                StoredPublicPath::delete($module->pptx_path);
            }
            $module->pptx_path = StoredPublicPath::store($request->file('pptx'), 'course-outlines/pptx');
        }
        $module->title = $validated['title'];
        $module->week_number = isset($validated['week_number']) ? (int) $validated['week_number'] : (int) ($topic->week_number ?: 1);
        $module->video_url = $validated['video_url'] ?? null;
        $module->notes = $validated['notes'] ?? null;
        $module->save();
        $module->refresh();

        $html = view('lms.course-outlines.partials.module-card', [
            'outline' => $outline,
            'topic' => $topic,
            'module' => $module,
        ])->render();

        return $this->ajaxOrRedirect(
            $request,
            redirect(staff_route('course-outlines.edit', $outline))->with('status', 'Module updated.'),
            'Module updated.',
            [
                'replace' => '#module-wrap-'.$module->id,
                'html' => $html,
            ],
        );
    }

    public function destroyModule(Request $request, CourseOutline $courseOutline, CourseOutlineTopic $topic, CourseOutlineModule $module): RedirectResponse|JsonResponse
    {
        $outline = $this->resolveOutline($courseOutline);
        $workingOutline = $outline->contentOutline();
        abort_unless((int) $topic->course_outline_id === (int) $workingOutline->id, 404);
        abort_unless((int) $module->course_outline_topic_id === (int) $topic->id, 404);
        if ($module->pdf_path) {
            StoredPublicPath::delete($module->pdf_path);
        }
        if ($module->pptx_path) {
            StoredPublicPath::delete($module->pptx_path);
        }
        $module->delete();

        return $this->ajaxOrRedirect(
            $request,
            redirect(staff_route('course-outlines.edit', $outline))->with('status', 'Module removed.'),
            'Module removed.',
            ['module_count' => $topic->modules()->count()],
        );
    }

    private function isTeacher(): bool
    {
        return (string) Auth::user()?->role === 'teacher';
    }

    private function allowedBatches()
    {
        $teacherBatchIds = DB::table('batch_subjects')
            ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
            ->pluck('batch_id')
            ->all();

        return Batch::query()
            ->where('institute_id', $this->defaultInstitute()->id)
            ->where('is_active', true)
            ->when($this->isTeacher(), fn ($q) => $q->whereIn('id', $teacherBatchIds));
    }

    private function resolveAllowedBatch(int $batchId): Batch
    {
        return $this->allowedBatches()->findOrFail($batchId);
    }

    private function resolveAllowedSubject(Batch $batch, int $subjectId): Subject
    {
        $query = $batch->subjects()->where('subjects.id', $subjectId);
        if ($this->isTeacher()) {
            $query->where(function ($q): void { $id = (int) Auth::id(); $q->where('batch_subjects.teacher_user_id', $id)->orWhere('batch_subjects.teacher_2_user_id', $id); });
        }

        $subject = $query->first();
        abort_if($subject === null, 404);

        return $subject;
    }

    private function teacherForOutline(Batch $batch, Subject $subject): ?int
    {
        if ($this->isTeacher()) {
            return (int) Auth::id();
        }

        $teacherUserId = DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->value('teacher_user_id');

        return $teacherUserId ? (int) $teacherUserId : null;
    }

    private function subjectsByBatch($batches): array
    {
        $rows = [];
        foreach ($batches as $batch) {
            $subjects = $batch->subjects()
                ->when($this->isTeacher(), fn ($q) => $q->where(function ($q): void { $id = (int) Auth::id(); $q->where('batch_subjects.teacher_user_id', $id)->orWhere('batch_subjects.teacher_2_user_id', $id); }))
                ->orderBy('name')
                ->get(['subjects.id', 'subjects.name']);
            $rows[$batch->id] = $subjects->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->all();
        }

        return $rows;
    }

    private function resolveOutline(CourseOutline $outline): CourseOutline
    {
        $outline->loadMissing('batch.subjects');
        abort_unless((int) $outline->batch->institute_id === (int) $this->defaultInstitute()->id, 404);
        if ($this->isTeacher()) {
            $teacherId = (int) Auth::id();
            abort_unless(
                BatchSubjectTeaching::teaches((int) $outline->batch_id, (int) $outline->subject_id, $teacherId),
                403
            );
            $ownerId = (int) ($outline->teacher_user_id ?? 0);
            abort_unless($ownerId === 0 || $ownerId === $teacherId, 403);
        }

        return $outline;
    }

    private function assertAdminStaff(): void
    {
        abort_unless(in_array((string) Auth::user()?->role, ['admin', 'assistant'], true), 403);
    }

    private function resolveAdminBatch(int $batchId): Batch
    {
        return Batch::query()
            ->where('institute_id', $this->defaultInstitute()->id)
            ->whereKey($batchId)
            ->firstOrFail();
    }

    private function resolveAdminSubject(Batch $batch, int $subjectId): Subject
    {
        $subject = $batch->subjects()->where('subjects.id', $subjectId)->first();
        abort_if($subject === null, 404);

        return $subject;
    }

    private function findOrCreateAdminOutline(Batch $batch, Subject $subject): CourseOutline
    {
        $teacherUserId = DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->value('teacher_user_id');
        $teacherUserId = $teacherUserId ? (int) $teacherUserId : (int) Auth::id();

        $existing = CourseOutline::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->where('teacher_user_id', $teacherUserId)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return CourseOutline::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherUserId,
        ]);
    }

    private function resolveAdminOutline(CourseOutline $outline): CourseOutline
    {
        $outline->loadMissing('batch');
        abort_unless((int) $outline->batch->institute_id === (int) $this->defaultInstitute()->id, 404);

        return $outline;
    }

    private function redirectToFilesIndex(Batch $batch, string $status, ?int $subjectId = null): RedirectResponse
    {
        $redirect = redirect()
            ->route('course-outline-files.index', ['batch_id' => $batch->id])
            ->with('status', $status);

        if ($subjectId !== null) {
            $redirect->withFragment('course-outline-subject-'.$subjectId);
        }

        return $redirect;
    }

    private function kindFromUploadedFile(UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = strtolower((string) $file->getMimeType());

        if ($ext === 'pdf' || str_contains($mime, 'pdf')) {
            return CourseOutlineAttachment::KIND_PDF;
        }
        if (in_array($ext, ['jpg', 'jpeg'], true) || str_contains($mime, 'jpeg')) {
            return CourseOutlineAttachment::KIND_JPG;
        }
        if (in_array($ext, ['ppt', 'pptx'], true) || str_contains($mime, 'presentation')) {
            return CourseOutlineAttachment::KIND_PPTX;
        }

        return CourseOutlineAttachment::KIND_DOCUMENT;
    }
}
