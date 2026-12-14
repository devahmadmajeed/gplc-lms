<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Batch;
use App\Models\Subject;
use App\Services\ResultCardService;
use App\Support\InstituteBranding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AwardingSheetController extends Controller
{
    use ResolvesDefaultInstitute;

    public function __construct(
        private readonly ResultCardService $resultCardService,
    ) {}

    public function index(Request $request): View
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $isTeacher = Auth::user()?->role === 'teacher';
        $teacherBatchIds = $isTeacher ? $this->teacherBatchIds() : [];

        $batches = Batch::forDropdown(
            $instituteId,
            $isTeacher ? static fn ($query) => $query->whereIn('id', $teacherBatchIds) : null,
        );

        $batchId = $request->filled('batch_id') ? $request->integer('batch_id') : null;
        $subjectId = $request->filled('subject_id') ? $request->integer('subject_id') : null;
        $batch = $batchId !== null ? $batches->firstWhere('id', $batchId) : null;
        if ($batchId !== null && $batch === null) {
            $batchId = null;
            $subjectId = null;
        }

        $subjectsByBatch = [];
        foreach ($batches as $batchOption) {
            $subjectsByBatch[(string) $batchOption->id] = $this->subjectsForBatch($batchOption, $isTeacher)
                ->map(fn (Subject $subject): array => [
                    'id' => (int) $subject->id,
                    'name' => (string) $subject->name,
                ])
                ->values()
                ->all();
        }

        if ($subjectId !== null && $batch !== null) {
            $allowedIds = collect($subjectsByBatch[(string) $batch->id] ?? [])->pluck('id')->all();
            if (! in_array($subjectId, $allowedIds, true)) {
                $subjectId = null;
            }
        }

        return view('lms.awarding-sheets.index', [
            'batches' => $batches,
            'batchId' => $batchId,
            'subjectId' => $subjectId,
            'subjectsByBatch' => $subjectsByBatch,
        ]);
    }

    public function print(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $instituteId = (int) $institute->id;
        $isTeacher = Auth::user()?->role === 'teacher';

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
        ]);

        $batch = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->with(['academicLevel', 'academicYear', 'subjects'])
            ->findOrFail((int) $validated['batch_id']);

        $this->assertCanAccessBatch($batch, $isTeacher);

        $subjectId = (int) $validated['subject_id'];
        $this->assertCanAccessSubject($batch, $subjectId, $isTeacher);

        $subject = Subject::query()
            ->where('institute_id', $instituteId)
            ->findOrFail($subjectId);

        abort_unless($batch->subjects->contains('id', $subjectId), 404);

        $rows = $this->resultCardService->buildAwardingRowsForBatch($batch);
        $examLabel = $this->resultCardService->examLabel(
            $this->resultCardService->defaultExamTerm($batch),
            $this->resultCardService->defaultExamYear($batch),
        );

        $instituteName = filled($institute->brand_display_name)
            ? (string) $institute->brand_display_name
            : (filled($institute->name) ? (string) $institute->name : config('app.name'));

        return view('lms.awarding-sheets.print', [
            'instituteName' => $instituteName,
            'logoLeftUrl' => InstituteBranding::attendanceSheetLogoLeftAssetUrl(),
            'logoRightUrl' => InstituteBranding::attendanceSheetLogoRightAssetUrl(),
            'batch' => $batch,
            'subject' => $subject,
            'rows' => $rows,
            'examLabel' => $examLabel,
        ]);
    }

    /** @return list<int> */
    private function teacherBatchIds(): array
    {
        return DB::table('batch_subjects')
            ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
            ->pluck('batch_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function subjectsForBatch(Batch $batch, bool $isTeacher)
    {
        $batch->loadMissing('subjects');

        return $isTeacher
            ? $batch->subjects->filter(fn ($s) => (int) ($s->pivot->teacher_user_id ?? 0) === (int) Auth::id() || (int) ($s->pivot->teacher_2_user_id ?? 0) === (int) Auth::id())->values()
            : $batch->subjects->values();
    }

    private function assertCanAccessBatch(Batch $batch, bool $isTeacher): void
    {
        abort_unless((int) $batch->institute_id === (int) $this->defaultInstitute()->id, 404);

        if (! $isTeacher) {
            return;
        }

        abort_unless(in_array((int) $batch->id, $this->teacherBatchIds(), true), 403);
    }

    private function assertCanAccessSubject(Batch $batch, int $subjectId, bool $isTeacher): void
    {
        if (! $isTeacher) {
            return;
        }

        $allowed = DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subjectId)
            ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
            ->exists();

        abort_unless($allowed, 403);
    }
}
