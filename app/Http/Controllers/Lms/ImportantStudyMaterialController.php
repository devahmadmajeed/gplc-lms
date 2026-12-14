<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\RespondsWithAjaxForm;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Batch;
use App\Models\ImportantStudyMaterial;
use App\Models\ImportantStudyMaterialAttachment;
use App\Models\Subject;
use App\Services\ImportantStudyMaterialLinkService;
use App\Support\StoredPublicPath;
use App\Support\YoutubeVideo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ImportantStudyMaterialController extends Controller
{
    use ResolvesDefaultInstitute;
    use RespondsWithAjaxForm;

    public function __construct(
        private ImportantStudyMaterialLinkService $materialLink,
    ) {}

    public function index(Request $request): View
    {
        $batches = $this->allowedBatches()->with(['academicLevel', 'academicYear'])->orderForPicker()->get();

        $batchId = $request->filled('batch_id') ? (int) $request->query('batch_id') : 0;

        $selectedBatch = null;
        $subjectCards = collect();

        if ($batchId > 0) {
            $selectedBatch = $this->resolveAllowedBatch($batchId);
            $subjectCards = $this->subjectCardsForBatch($selectedBatch);
        }

        $semesterShareHint = $selectedBatch !== null
            ? 'Uploads for a subject are shared automatically with your other sections in the same semester that take that subject.'
            : null;

        return view('lms.important-materials.index', [
            'batches' => $batches,
            'selectedBatch' => $selectedBatch,
            'subjectCards' => $subjectCards,
            'semesterShareHint' => $semesterShareHint,
        ]);
    }

    public function storeAttachments(Request $request): RedirectResponse|JsonResponse
    {
        $batch = $this->resolveAllowedBatch((int) $request->input('batch_id'));
        $subject = $this->resolveAllowedSubject($batch, (int) $request->input('subject_id'));
        $uploadType = (string) $request->input('upload_type', '');

        $request->validate([
            'upload_type' => ['nullable', 'in:documents,videos'],
            'document_title' => ['nullable', 'string', 'max:255'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'max:20480', 'mimes:pdf,doc,docx,jpg,jpeg,png,ppt,pptx'],
            'video_urls' => ['nullable', 'array'],
            'video_urls.*' => ['nullable', 'string', 'max:512'],
            'video_titles' => ['nullable', 'array'],
            'video_titles.*' => ['nullable', 'string', 'max:255'],
        ]);

        $hub = $this->findOrCreateHub($batch, $subject);
        $this->materialLink->ensureSemesterSectionLinks($hub);
        $contentHub = $hub->contentMaterial();
        $added = 0;

        if ($uploadType !== 'videos' && $request->hasFile('files')) {
            $defaultTitle = trim((string) $request->input('document_title', ''));
            foreach ($request->file('files') as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }
                $kind = $this->kindFromUploadedFile($file);
                $path = StoredPublicPath::store($file, 'important-materials/'.$kind);
                $title = $defaultTitle !== '' ? $defaultTitle : $file->getClientOriginalName();
                $this->createFileAttachment($contentHub, $kind, $path, $file->getClientOriginalName(), $title);
                $added++;
            }
        }

        if ($uploadType !== 'documents') {
            $videoUrls = $request->input('video_urls', []);
            $videoTitles = $request->input('video_titles', []);
            foreach ($videoUrls as $index => $url) {
                $url = trim((string) $url);
                if ($url === '') {
                    continue;
                }
                $videoId = YoutubeVideo::parseId($url);
                if ($videoId === null) {
                    throw ValidationException::withMessages([
                        'video_urls' => 'Each video link must be a valid YouTube URL.',
                    ]);
                }
                $title = trim((string) ($videoTitles[$index] ?? ''));
                if ($title === '') {
                    $title = 'Video lecture';
                }
                if ($this->createVideoAttachment($contentHub, $url, $videoId, $title)) {
                    $added++;
                }
            }
        }

        if ($added === 0) {
            throw ValidationException::withMessages([
                'files' => 'Add at least one document or video with a title where required.',
            ]);
        }

        return $this->respondSubjectToggle($request, $batch, $subject, $hub, 'Study material saved.');
    }

    public function updateAttachment(Request $request, ImportantStudyMaterialAttachment $attachment): RedirectResponse|JsonResponse
    {
        $attachment->load('material.batch', 'material.subject');
        $hub = $this->resolveHub($attachment->material);
        $batch = $hub->batch;
        $subject = $hub->subject;

        $rules = [
            'title' => ['required', 'string', 'max:255'],
        ];
        if ($attachment->isVideo()) {
            $rules['video_url'] = ['required', 'url', 'max:512'];
        } else {
            $rules['file'] = ['nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx,jpg,jpeg,png,ppt,pptx'];
        }
        $validated = $request->validate($rules);

        $attachment->title = $validated['title'];

        if ($attachment->isVideo()) {
            $videoId = YoutubeVideo::parseId($validated['video_url']);
            if ($videoId === null) {
                throw ValidationException::withMessages(['video_url' => 'Enter a valid YouTube URL.']);
            }
            $attachment->video_url = $validated['video_url'];
            $attachment->youtube_video_id = $videoId;
        } elseif ($request->hasFile('file')) {
            $file = $request->file('file');
            if ($attachment->file_path) {
                StoredPublicPath::delete($attachment->file_path);
            }
            $kind = $this->kindFromUploadedFile($file);
            $attachment->kind = $kind;
            $attachment->file_path = StoredPublicPath::store($file, 'important-materials/'.$kind);
            $attachment->original_name = $file->getClientOriginalName();
        }

        $attachment->save();

        return $this->respondSubjectToggle($request, $batch, $subject, $hub, 'Item updated.');
    }

    public function destroyAttachment(Request $request, ImportantStudyMaterialAttachment $attachment): RedirectResponse|JsonResponse
    {
        $attachment->load('material.batch', 'material.subject');
        $hub = $this->resolveHub($attachment->material);
        $batch = $hub->batch;
        $subject = $hub->subject;
        $batchId = (int) $hub->batch_id;

        if (filled($attachment->file_path)) {
            StoredPublicPath::delete($attachment->file_path);
        }
        $attachment->delete();

        return $this->respondSubjectToggle($request, $batch, $subject, $hub, 'Item removed.');
    }

    private function respondSubjectToggle(
        Request $request,
        Batch $batch,
        Subject $subject,
        ImportantStudyMaterial $hub,
        string $message,
    ): RedirectResponse|JsonResponse {
        $hub->load(['attachments', 'sourceMaterial.attachments', 'batch', 'subject']);

        return $this->ajaxOrRedirect(
            $request,
            $this->redirectToIndex($batch->id, $message),
            $message,
            [
                'replace' => '#subject-material-'.$subject->id,
                'html' => view('lms.important-materials.partials.subject-toggle', [
                    'batch' => $batch,
                    'subject' => $subject,
                    'hub' => $hub,
                    'readOnly' => false,
                    'open' => true,
                ])->render(),
            ],
        );
    }

    private function subjectCardsForBatch(Batch $batch): \Illuminate\Support\Collection
    {
        $subjects = $batch->subjects()
            ->when($this->isTeacher(), fn ($q) => $q->where(function ($q): void { $id = (int) Auth::id(); $q->where('batch_subjects.teacher_user_id', $id)->orWhere('batch_subjects.teacher_2_user_id', $id); }))
            ->orderBy('name')
            ->get();

        return $subjects->map(function (Subject $subject) use ($batch) {
            $teacherId = $this->isTeacher()
                ? (int) Auth::id()
                : (int) (DB::table('batch_subjects')
                    ->where('batch_id', $batch->id)
                    ->where('subject_id', $subject->id)
                    ->value('teacher_user_id') ?? 0);

            $hub = $teacherId > 0
                ? $this->materialLink->resolveHubForBatchSubject($batch, (int) $subject->id, $teacherId)
                : $this->materialLink->resolveHubForBatchSubject($batch, (int) $subject->id);

            return (object) [
                'batch' => $batch,
                'subject' => $subject,
                'hub' => $hub,
                'sharedSectionNames' => $hub !== null
                    ? $this->materialLink->sharedSectionNames($hub)
                    : collect(),
            ];
        });
    }

    private function findOrCreateHub(Batch $batch, Subject $subject): ImportantStudyMaterial
    {
        $teacherUserId = $this->teacherForMaterial($batch, $subject);
        abort_if($teacherUserId === null || $teacherUserId === 0, 422, 'Assign a teacher before uploading materials.');

        $existing = ImportantStudyMaterial::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->where('teacher_user_id', $teacherUserId)
            ->first();

        if ($existing !== null) {
            if (! $existing->isMirror()) {
                $this->materialLink->ensureSemesterSectionLinks($existing);
            }

            return $existing;
        }

        $existingCanonical = $this->materialLink->findExistingCanonicalHub(
            (int) $batch->id,
            (int) $subject->id,
            $teacherUserId,
        );

        if ($existingCanonical !== null) {
            return $this->materialLink->linkToBatch($existingCanonical, $batch);
        }

        $hub = ImportantStudyMaterial::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherUserId,
            'sort_order' => 0,
        ]);

        $this->materialLink->linkToAllSiblings($hub);

        return $hub;
    }

    private function createFileAttachment(
        ImportantStudyMaterial $hub,
        string $kind,
        string $path,
        string $originalName,
        string $title,
    ): void {
        $sort = ((int) $hub->attachments()->max('sort_order')) + 1;
        $hub->attachments()->create([
            'kind' => $kind,
            'title' => $title,
            'file_path' => $path,
            'original_name' => $originalName,
            'sort_order' => $sort,
        ]);
    }

    private function createVideoAttachment(
        ImportantStudyMaterial $hub,
        string $url,
        string $videoId,
        string $title,
    ): bool {
        $exists = $hub->attachments()
            ->where('kind', ImportantStudyMaterialAttachment::KIND_VIDEO)
            ->where('youtube_video_id', $videoId)
            ->exists();
        if ($exists) {
            return false;
        }

        $sort = ((int) $hub->attachments()->max('sort_order')) + 1;
        $hub->attachments()->create([
            'kind' => ImportantStudyMaterialAttachment::KIND_VIDEO,
            'title' => $title,
            'video_url' => $url,
            'youtube_video_id' => $videoId,
            'sort_order' => $sort,
        ]);

        return true;
    }

    private function kindFromUploadedFile(UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = strtolower((string) $file->getMimeType());

        if ($ext === 'pdf' || str_contains($mime, 'pdf')) {
            return ImportantStudyMaterialAttachment::KIND_PDF;
        }
        if (in_array($ext, ['jpg', 'jpeg'], true) || str_contains($mime, 'jpeg')) {
            return ImportantStudyMaterialAttachment::KIND_JPG;
        }
        if ($ext === 'png' || str_contains($mime, 'png')) {
            return ImportantStudyMaterialAttachment::KIND_PNG;
        }
        if (in_array($ext, ['ppt', 'pptx'], true) || str_contains($mime, 'presentation')) {
            return ImportantStudyMaterialAttachment::KIND_PPTX;
        }

        return ImportantStudyMaterialAttachment::KIND_DOCUMENT;
    }

    private function redirectToIndex(int $batchId, string $status): RedirectResponse
    {
        return redirect(staff_route('important-materials.index', ['batch_id' => $batchId]))
            ->with('status', $status);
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

    private function teacherForMaterial(Batch $batch, Subject $subject): ?int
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

    private function resolveHub(ImportantStudyMaterial $hub): ImportantStudyMaterial
    {
        $hub->loadMissing(['batch', 'subject']);
        abort_unless((int) $hub->batch->institute_id === (int) $this->defaultInstitute()->id, 404);

        if ($this->isTeacher()) {
            abort_unless($this->teacherCanManageMaterial($hub), 403);
        }

        return $hub;
    }

    private function teacherCanManageMaterial(ImportantStudyMaterial $hub): bool
    {
        $content = $hub->contentMaterial();
        $teacherId = (int) Auth::id();
        $ownerId = (int) ($content->teacher_user_id ?? 0);
        if ($ownerId !== 0 && $ownerId !== $teacherId) {
            return false;
        }

        $batchIds = collect([(int) $content->batch_id])
            ->merge($content->mirrors()->pluck('batch_id'))
            ->unique()
            ->values()
            ->all();

        return DB::table('batch_subjects')
            ->where('subject_id', (int) $content->subject_id)
            ->whereIn('batch_id', $batchIds)
            ->where(function ($q) use ($teacherId): void {
                $q->where('teacher_user_id', $teacherId)->orWhere('teacher_2_user_id', $teacherId);
            })
            ->exists();
    }
}
