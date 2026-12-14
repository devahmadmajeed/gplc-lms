<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Batch;
use App\Models\SessionalMarksheet;
use App\Models\Subject;
use App\Models\User;
use App\Services\SessionalMarksheetService;
use App\Support\BatchSubjectTeaching;
use App\Support\CollegeLogoForPdf;
use App\Support\InstituteBranding;
use App\Support\SessionalMarksheetWeights;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionalMarksheetController extends Controller
{
    use ResolvesDefaultInstitute;

    public function __construct(
        private readonly SessionalMarksheetService $marksheetService,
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
        $subjects = $batch !== null ? $this->subjectsForBatch($batch, $isTeacher) : collect();

        if ($subjectId !== null && ! $subjects->pluck('id')->contains($subjectId)) {
            $subjectId = null;
        }

        $subjectTeachers = [];
        $requiresFinalizeSheet = false;
        if ($batch !== null && $subjectId !== null) {
            $pivot = DB::table('batch_subjects')
                ->where('batch_id', $batch->id)
                ->where('subject_id', $subjectId)
                ->first(['teacher_user_id', 'teacher_2_user_id']);
            $subjectTeachers = BatchSubjectTeaching::teacherIds($pivot);
            $requiresFinalizeSheet = BatchSubjectTeaching::requiresAdminFinalizeSheet($subjectTeachers);
        }

        $ownerTeacherUserId = $this->resolveSheetOwner($request, $isTeacher, $subjectTeachers, $requiresFinalizeSheet);
        $isFinalSheet = $requiresFinalizeSheet && $ownerTeacherUserId === SessionalMarksheet::FINAL_OWNER_ID;

        $savedMarks = [];
        $attendanceLabel = $batch !== null
            ? $this->marksheetService->semesterAttendanceScope($batch)['label']
            : 'Full semester attendance';

        if ($batchId !== null && $subjectId !== null) {
            $savedMarks = $this->marksheetService->savedMarksForSheet($batchId, $subjectId, $ownerTeacherUserId);
            // Legacy sheets were often stored as owner=0 while the UI loads the teacher id.
            // Fall back so Mid Term (and other) marks are not hidden on single-teacher subjects.
            if (
                $savedMarks === []
                && ! $requiresFinalizeSheet
                && $ownerTeacherUserId !== SessionalMarksheet::FINAL_OWNER_ID
            ) {
                $savedMarks = $this->marksheetService->savedMarksForSheet(
                    $batchId,
                    $subjectId,
                    SessionalMarksheet::FINAL_OWNER_ID,
                );
            }
            if (! $isTeacher && $isFinalSheet && $request->filled('prefill')) {
                $prefill = (int) $request->query('prefill');
                if (in_array($prefill, $subjectTeachers, true)) {
                    $prefillMarks = $this->marksheetService->savedMarksForSheet($batchId, $subjectId, $prefill);
                    if ($prefillMarks !== []) {
                        $savedMarks = $prefillMarks;
                    }
                }
            }
        }

        $sheetReady = $batch !== null && $subjectId !== null;
        $students = $sheetReady
            ? $this->marksheetService->rosterWithAttendance(
                $batch,
                $subjectId,
                $ownerTeacherUserId > 0 ? $ownerTeacherUserId : null,
            )
            : [];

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

        $teacherOptions = $subjectTeachers !== []
            ? User::query()->whereIn('id', $subjectTeachers)->orderBy('name')->get()->keyBy('id')
            : collect();

        $teacherNamesLabel = $this->sheetTeacherLabel($ownerTeacherUserId, $teacherOptions);

        $teacherSheetSummaries = [];
        $teacherMarksByOwner = [];
        if (! $isTeacher && $batchId !== null && $subjectId !== null) {
            foreach ($subjectTeachers as $teacherId) {
                $marks = $this->marksheetService->savedMarksForSheet($batchId, $subjectId, $teacherId);
                $teacherMarksByOwner[(string) $teacherId] = $marks;
                $teacherSheetSummaries[$teacherId] = [
                    'has_marks' => $marks !== [],
                    'name' => $teacherOptions->get($teacherId)?->name ?? ('Teacher #'.$teacherId),
                ];
            }
        }

        $prefillStatus = null;
        if (! $isTeacher && $isFinalSheet && $request->filled('prefill')) {
            $prefill = (int) $request->query('prefill');
            $prefillName = $teacherSheetSummaries[$prefill]['name'] ?? ('Teacher #'.$prefill);
            if (! in_array($prefill, $subjectTeachers, true)) {
                $prefillStatus = ['type' => 'error', 'message' => 'That teacher is not assigned to this subject.'];
            } elseif (! ($teacherSheetSummaries[$prefill]['has_marks'] ?? false)) {
                $prefillStatus = [
                    'type' => 'warning',
                    'message' => "No saved working sheet marks found for {$prefillName} yet. Ask the teacher to save their sheet first.",
                ];
            } else {
                $prefillStatus = [
                    'type' => 'success',
                    'message' => "Loaded {$prefillName}'s working sheet into the finalize form. Click Save marks to keep these on the official sheet.",
                ];
            }
        }

        return view('lms.marksheets.index', [
            'batches' => $batches,
            'batch' => $batch,
            'batchId' => $batchId,
            'subjects' => $subjects,
            'subjectId' => $subjectId,
            'subject' => $subjectId !== null ? $subjects->firstWhere('id', $subjectId) : null,
            'subjectsByBatch' => $subjectsByBatch,
            'savedMarks' => $savedMarks,
            'sheetReady' => $sheetReady,
            'students' => $students,
            'components' => SessionalMarksheetWeights::COMPONENTS,
            'sessionalComponents' => SessionalMarksheetWeights::sessionalComponents(),
            'midTermComponent' => SessionalMarksheetWeights::midTermComponent(),
            'attendanceLabel' => $attendanceLabel,
            'teacherNamesLabel' => $teacherNamesLabel,
            'periodLabel' => $batch !== null ? $this->marksheetPeriodLabel($batch) : '',
            'isTeacher' => $isTeacher,
            'ownerTeacherUserId' => $ownerTeacherUserId,
            'isFinalSheet' => $isFinalSheet,
            'requiresFinalizeSheet' => $requiresFinalizeSheet,
            'subjectTeachers' => $subjectTeachers,
            'teacherOptions' => $teacherOptions,
            'teacherSheetSummaries' => $teacherSheetSummaries,
            'teacherMarksByOwner' => $teacherMarksByOwner,
            'prefillStatus' => $prefillStatus,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$batch, $subjectId, $ownerTeacherUserId] = $this->persistValidatedMarks($request);
        $isTeacher = Auth::user()?->role === 'teacher';

        $pivot = DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subjectId)
            ->first(['teacher_user_id', 'teacher_2_user_id']);
        $requiresFinalizeSheet = BatchSubjectTeaching::requiresAdminFinalizeSheet(
            BatchSubjectTeaching::teacherIds($pivot),
        );

        $status = match (true) {
            $ownerTeacherUserId === SessionalMarksheet::FINAL_OWNER_ID => 'Final sessional sheet saved. This sheet is used for exam results.',
            $isTeacher && $requiresFinalizeSheet => 'Your sessional working sheet saved.',
            default => 'Sessional sheet saved.',
        };

        return redirect()
            ->to(staff_route('marksheets.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subjectId,
                'sheet' => $ownerTeacherUserId === SessionalMarksheet::FINAL_OWNER_ID ? 'final' : $ownerTeacherUserId,
            ]))
            ->with('status', $status);
    }

    public function print(Request $request): View
    {
        $institute = $this->defaultInstitute();
        [$batch, $subjectId, $ownerTeacherUserId, $marksByStudent] = $this->persistValidatedMarks($request, returnMarks: true);

        $subject = Subject::query()
            ->where('institute_id', (int) $institute->id)
            ->findOrFail($subjectId);

        $rows = $this->marksheetService->buildPrintRows(
            $batch,
            $subjectId,
            $marksByStudent,
            $ownerTeacherUserId > 0 ? $ownerTeacherUserId : null,
        );

        $instituteName = filled($institute->brand_display_name)
            ? (string) $institute->brand_display_name
            : (filled($institute->name) ? (string) $institute->name : config('app.name'));

        $teacherOptions = collect();
        if ($ownerTeacherUserId !== SessionalMarksheet::FINAL_OWNER_ID) {
            $owner = User::query()->find($ownerTeacherUserId);
            if ($owner !== null) {
                $teacherOptions = collect([$owner->id => $owner]);
            }
        }

        $layout = (string) $request->input('layout', 'full');
        $view = $layout === 'summary' ? 'lms.marksheets.print-summary' : 'lms.marksheets.print';

        return view($view, [
            'instituteName' => $instituteName,
            'logoLeftDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoLeftAbsolutePath()),
            'logoRightDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoRightAbsolutePath()),
            'batch' => $batch,
            'subject' => $subject,
            'teacherNamesLabel' => $this->sheetTeacherLabel($ownerTeacherUserId, $teacherOptions),
            'periodLabel' => $this->marksheetPeriodLabel($batch),
            'components' => SessionalMarksheetWeights::COMPONENTS,
            'sessionalComponents' => SessionalMarksheetWeights::sessionalComponents(),
            'midTermComponent' => SessionalMarksheetWeights::midTermComponent(),
            'rows' => $rows,
            'sessionalTotalWeight' => SessionalMarksheetWeights::SESSIONAL_TOTAL_WEIGHT,
            'sessionalSubtotalWeight' => SessionalMarksheetWeights::SESSIONAL_SUBTOTAL_WEIGHT,
        ]);
    }

    /**
     * @return array{0: Batch, 1: int, 2: int}|array{0: Batch, 1: int, 2: int, 3: array<int, array<string, mixed>>}
     */
    private function persistValidatedMarks(Request $request, bool $returnMarks = false): array
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $isTeacher = Auth::user()?->role === 'teacher';

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'sheet' => ['nullable', 'string'],
            'marks' => ['nullable', 'array'],
            'marks.*' => ['array'],
            'marks.*.assignment_1' => ['nullable', 'numeric', 'min:0'],
            'marks.*.assignment_2' => ['nullable', 'numeric', 'min:0'],
            'marks.*.quiz_1' => ['nullable', 'numeric', 'min:0'],
            'marks.*.quiz_2' => ['nullable', 'numeric', 'min:0'],
            'marks.*.presentation' => ['nullable', 'numeric', 'min:0'],
            'marks.*.mid_term' => ['nullable'],
            'marks.*.mid_term_absent' => ['nullable'],
        ]);

        foreach ((array) ($validated['marks'] ?? []) as $studentId => $marks) {
            $row = (array) $marks;
            $midRaw = trim((string) ($row['mid_term'] ?? ''));
            if ($midRaw !== '' && strcasecmp($midRaw, 'A') !== 0 && ! is_numeric($midRaw)) {
                throw ValidationException::withMessages([
                    "marks.{$studentId}.mid_term" => 'Mid Term must be a number or A (absent).',
                ]);
            }
            if ($midRaw !== '' && is_numeric($midRaw) && (float) $midRaw < 0) {
                throw ValidationException::withMessages([
                    "marks.{$studentId}.mid_term" => 'Mid Term cannot be negative.',
                ]);
            }
        }

        $batch = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->with(['academicLevel', 'academicYear'])
            ->findOrFail((int) $validated['batch_id']);

        $this->assertCanAccessBatch($batch, $isTeacher);

        $subjectId = (int) $validated['subject_id'];
        $this->assertCanAccessSubject($batch, $subjectId, $isTeacher);

        Subject::query()
            ->where('institute_id', $instituteId)
            ->findOrFail($subjectId);

        $pivot = DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subjectId)
            ->first(['teacher_user_id', 'teacher_2_user_id']);
        $subjectTeachers = BatchSubjectTeaching::teacherIds($pivot);
        $requiresFinalizeSheet = BatchSubjectTeaching::requiresAdminFinalizeSheet($subjectTeachers);

        $ownerTeacherUserId = $this->resolveSheetOwner($request, $isTeacher, $subjectTeachers, $requiresFinalizeSheet);
        $isFinal = $requiresFinalizeSheet && $ownerTeacherUserId === SessionalMarksheet::FINAL_OWNER_ID;

        if ($isTeacher && $ownerTeacherUserId !== (int) Auth::id()) {
            abort(403);
        }
        if ($isTeacher && $isFinal) {
            abort(403);
        }
        if (! $isTeacher && ! $isFinal && $subjectTeachers !== [] && ! in_array($ownerTeacherUserId, $subjectTeachers, true)) {
            abort(403);
        }

        if ($isTeacher) {
            // Single-teacher subjects: the teacher's sheet is the official result sheet.
            $isFinal = ! $requiresFinalizeSheet;
        } elseif (! $requiresFinalizeSheet) {
            // Admin editing a one-teacher (or unassigned) subject: keep/create the official sheet.
            $isFinal = true;
            if (count($subjectTeachers) === 0) {
                $ownerTeacherUserId = SessionalMarksheet::FINAL_OWNER_ID;
            }
        }

        $this->assertMarksWithinWeights($validated);

        $marksByStudent = [];
        foreach ((array) ($validated['marks'] ?? []) as $studentId => $marks) {
            $row = (array) $marks;
            if ($this->requestMarksMidTermAbsent($row)) {
                $row['mid_term'] = null;
                $row['mid_term_absent'] = true;
            } else {
                $row['mid_term_absent'] = false;
            }
            $marksByStudent[(int) $studentId] = $row;
        }

        $this->marksheetService->saveMarksheet(
            $instituteId,
            $batch,
            $subjectId,
            $marksByStudent,
            Auth::id() ? (int) Auth::id() : null,
            $ownerTeacherUserId,
            $isFinal,
        );

        if ($returnMarks) {
            return [$batch, $subjectId, $ownerTeacherUserId, $marksByStudent];
        }

        return [$batch, $subjectId, $ownerTeacherUserId];
    }

    /** @param  list<int>  $subjectTeachers */
    private function resolveSheetOwner(Request $request, bool $isTeacher, array $subjectTeachers, bool $requiresFinalizeSheet): int
    {
        if ($isTeacher) {
            return (int) Auth::id();
        }

        if (! $requiresFinalizeSheet) {
            if (count($subjectTeachers) === 1) {
                return $subjectTeachers[0];
            }

            return SessionalMarksheet::FINAL_OWNER_ID;
        }

        $sheet = (string) $request->input('sheet', $request->query('sheet', 'final'));
        if ($sheet === '' || $sheet === 'final') {
            return SessionalMarksheet::FINAL_OWNER_ID;
        }

        $ownerId = (int) $sheet;
        if ($subjectTeachers !== [] && ! in_array($ownerId, $subjectTeachers, true)) {
            return SessionalMarksheet::FINAL_OWNER_ID;
        }

        return $ownerId > 0 ? $ownerId : SessionalMarksheet::FINAL_OWNER_ID;
    }

    /**
     * @param  array<string, mixed>  $marks
     */
    private function requestMarksMidTermAbsent(array $marks): bool
    {
        $mid = trim((string) ($marks['mid_term'] ?? ''));
        if ($mid !== '' && strcasecmp($mid, 'A') === 0) {
            return true;
        }

        // A real number always wins over a stale absent flag from the form.
        if ($mid !== '' && is_numeric($mid)) {
            return false;
        }

        $flag = $marks['mid_term_absent'] ?? false;
        if (is_bool($flag)) {
            return $flag;
        }
        if (is_int($flag) || is_float($flag)) {
            return (int) $flag === 1;
        }

        return in_array(strtolower(trim((string) $flag)), ['1', 'true', 'on', 'yes', 'a'], true);
    }

    /** @return list<int> */
    private function teacherBatchIds(): array
    {
        return BatchSubjectTeaching::batchIdsForTeacher((int) Auth::id());
    }

    private function subjectsForBatch(Batch $batch, bool $isTeacher)
    {
        $batch->loadMissing('subjects');

        if (! $isTeacher) {
            return $batch->subjects->values();
        }

        $teacherId = (int) Auth::id();

        return $batch->subjects
            ->filter(function (Subject $subject) use ($teacherId): bool {
                return (int) ($subject->pivot->teacher_user_id ?? 0) === $teacherId
                    || (int) ($subject->pivot->teacher_2_user_id ?? 0) === $teacherId;
            })
            ->values();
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

        abort_unless(
            BatchSubjectTeaching::teaches((int) $batch->id, $subjectId, (int) Auth::id()),
            403
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function assertMarksWithinWeights(array $validated): void
    {
        $errors = [];

        foreach ((array) ($validated['marks'] ?? []) as $studentId => $marks) {
            $midTermAbsent = $this->requestMarksMidTermAbsent((array) $marks);

            foreach (SessionalMarksheetWeights::COMPONENTS as $component) {
                if ($component['key'] === 'attendance') {
                    continue;
                }

                $key = $component['key'];
                if ($key === 'mid_term' && $midTermAbsent) {
                    continue;
                }

                $raw = $marks[$key] ?? null;

                if ($raw === null || $raw === '') {
                    continue;
                }

                if ((float) $raw > $component['weight'] + 0.0001) {
                    $errors["marks.{$studentId}.{$key}"] = sprintf(
                        '%s cannot exceed %s%%.',
                        $component['label'],
                        rtrim(rtrim(number_format($component['weight'], 1), '0'), '.'),
                    );
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** Show only the teacher who owns this sheet (never both co-teachers together). */
    private function sheetTeacherLabel(int $ownerTeacherUserId, $teacherOptions): string
    {
        if ($ownerTeacherUserId === SessionalMarksheet::FINAL_OWNER_ID) {
            return '';
        }

        return (string) ($teacherOptions->get($ownerTeacherUserId)?->name ?? '');
    }

    private function marksheetPeriodLabel(Batch $batch): string
    {
        $label = $batch->programSemesterLabel();
        if (preg_match('/\bSemester\s+(?:[IVXLCDM]+|\d+)\b/i', $label, $matches) === 1) {
            return \App\Support\SemesterLabel::romanizeSemesterInText($matches[0]);
        }

        return $label !== '—' ? $label : '—';
    }
}
