<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Batch;
use App\Models\Subject;
use App\Services\AttendanceMonthlySheetService;
use App\Support\AttendanceSheetHeading;
use App\Support\CollegeLogoForPdf;
use App\Support\InstituteBranding;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceSheetPrintController extends Controller
{
    use ResolvesDefaultInstitute;

    public function __construct(
        private readonly AttendanceMonthlySheetService $sheetService,
    ) {}

    public function create(Request $request): View
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $instituteId = $this->defaultInstitute()->id;
        $batches = $this->sheetService->activeBatchesForInstitute($instituteId);

        $batchId = $request->integer('batch_id') ?: $batches->first()?->id;
        $batch = $batchId
            ? Batch::query()
                ->where('institute_id', $instituteId)
                ->with(['subjects', 'academicLevel', 'academicYear'])
                ->find($batchId)
            : null;

        $subjects = $batch?->subjects ?? collect();

        return view('lms.attendance.sheets', [
            'batches' => $batches,
            'batch' => $batch,
            'batchId' => $batchId,
            'subjects' => $subjects,
            'month' => $request->input('month', now()->format('Y-m')),
            'sheetType' => $request->input('sheet_type', 'blank'),
            'subjectId' => $request->filled('subject_id') ? $request->integer('subject_id') : null,
        ]);
    }

    public function print(Request $request): View
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $instituteId = $this->defaultInstitute()->id;
        $institute = $this->defaultInstitute();

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'month' => ['required', 'date_format:Y-m'],
            'sheet_type' => ['required', 'in:blank,marked'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
        ]);

        $batch = Batch::query()
            ->where('institute_id', $instituteId)
            ->with(['academicLevel', 'academicYear'])
            ->findOrFail((int) $validated['batch_id']);

        if (! empty($validated['subject_id'])) {
            Subject::query()
                ->where('institute_id', $instituteId)
                ->findOrFail((int) $validated['subject_id']);
        }

        $monthDate = Carbon::createFromFormat('Y-m', $validated['month']);
        $includeMarks = $validated['sheet_type'] === 'marked';
        $subjectId = filled($validated['subject_id'] ?? null) ? (int) $validated['subject_id'] : null;

        $subjectIds = $subjectId !== null
            ? [$subjectId]
            : $batch->subjects()
                ->orderBy('subjects.sort_order')
                ->orderBy('subjects.name')
                ->pluck('subjects.id')
                ->map(fn ($id): int => (int) $id)
                ->all();

        $instituteName = filled($institute->brand_display_name)
            ? (string) $institute->brand_display_name
            : (filled($institute->name) ? (string) $institute->name : config('app.name'));

        $targets = $subjectIds === [] ? [null] : $subjectIds;
        $printSheets = [];
        foreach ($targets as $targetSubjectId) {
            $built = $this->sheetService->build(
                $batch,
                (int) $monthDate->year,
                (int) $monthDate->month,
                $includeMarks,
                $targetSubjectId,
                true,
            );
            $printSheets[] = [
                'sheet' => $built,
                'heading' => AttendanceSheetHeading::lines(
                    $batch,
                    $built['subjectLabel'] ?? null,
                    $built['monthLabel'],
                    $instituteName,
                ),
            ];
        }

        return view('lms.attendance.sheet-print', [
            'instituteName' => $instituteName,
            'logoLeftDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoLeftAbsolutePath()),
            'batch' => $batch,
            'printSheets' => $printSheets,
            'includeMarks' => $includeMarks,
            'sheetTypeLabel' => $includeMarks ? 'Marked attendance' : 'Blank attendance sheet',
        ]);
    }
}
