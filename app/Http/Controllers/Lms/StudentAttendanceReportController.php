<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Batch;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Services\AttendanceDaySummaryService;
use App\Services\StudentAttendanceReportService;
use App\Support\CollegeLogoForPdf;
use App\Support\InstituteBranding;
use App\Support\StudentRoll;
use App\Support\StudentSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentAttendanceReportController extends Controller
{
    use ResolvesDefaultInstitute;

    private const PICKER_SEARCH_LIMIT = 25;

    private const PICKER_BROWSE_LIMIT = 50;

    public function __construct(
        private readonly StudentAttendanceReportService $reportService,
        private readonly AttendanceDaySummaryService $summaryService,
    ) {}

    public function create(Request $request): View|Response
    {
        $viewData = $this->studentReportViewData($request);

        if ($request->ajax()) {
            return response()->view('lms.attendance.partials.student-report-results', $viewData);
        }

        return view('lms.attendance.student-report', $viewData);
    }

    /**
     * @return array<string, mixed>
     */
    private function studentReportViewData(Request $request): array
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $isTeacher = Auth::user()?->role === 'teacher';
        $teacherBatchIds = $isTeacher
            ? DB::table('batch_subjects')->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })->pluck('batch_id')->map(fn ($id) => (int) $id)->all()
            : [];

        $batches = Batch::forDropdown(
            $instituteId,
            $isTeacher ? static fn ($query) => $query->whereIn('id', $teacherBatchIds) : null,
        );

        $batchId = $request->filled('batch_id') ? $request->integer('batch_id') : null;
        $batch = $batchId !== null ? $batches->firstWhere('id', $batchId) : null;
        $studentId = $request->filled('student_id') ? $request->integer('student_id') : null;
        $selectedLabel = $studentId !== null ? $this->studentPickerLabel($studentId) : '';

        $student = $studentId !== null
            ? Student::query()->where('institute_id', $instituteId)->find($studentId)
            : null;

        if ($student !== null) {
            $this->assertCanAccessStudent($student);
        }

        $semesterError = null;
        $dateFilter = $this->resolveReportDateFilter($request, $batch, $student, $semesterError);
        $hasCustomRange = ! $request->filled('preset') && $request->filled('from') && $request->filled('to');

        $report = null;
        if ($student !== null) {
            $report = $this->reportService->build(
                $student,
                $dateFilter['from'],
                $dateFilter['to'],
                $this->teacherSubjectIdsForStudent($student),
            );
        }

        $semesterDateHint = null;
        $hintBatch = $batch ?? ($student !== null ? $this->studentActiveBatch($student) : null);
        if ($hintBatch !== null) {
            $semesterDateHint = $this->summaryService->semesterDateFilterForBatch($hintBatch);
        }

        return [
            'batches' => $batches,
            'batch' => $batch,
            'batchId' => $batchId,
            'studentId' => $studentId,
            'student' => $student,
            'selectedLabel' => $selectedLabel,
            'report' => $report,
            'dateFilter' => $dateFilter,
            'semesterError' => $semesterError,
            'semesterDateHint' => $semesterDateHint,
            'hasCustomRange' => $hasCustomRange,
            'selectedPreset' => $request->input('preset'),
            'selectedFrom' => $hasCustomRange ? $dateFilter['from'] : ($request->input('from') ?? ''),
            'selectedTo' => $hasCustomRange ? $dateFilter['to'] : ($request->input('to') ?? ''),
            'selectedDate' => $dateFilter['from'],
            'activePreset' => $hasCustomRange
                ? null
                : ($request->filled('preset')
                    ? (string) $request->input('preset')
                    : ($request->filled('date') ? null : 'this_month')),
        ];
    }

    public function searchStudents(Request $request): JsonResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $isTeacher = Auth::user()?->role === 'teacher';
        $teacherBatchIds = $isTeacher
            ? DB::table('batch_subjects')->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })->pluck('batch_id')->map(fn ($id) => (int) $id)->all()
            : [];

        $q = trim((string) $request->query('q', ''));
        $batchIds = $this->resolveAccessibleBatchIds($request, $instituteId, $teacherBatchIds);

        if ($batchIds === [] || ($request->filled('batch_id') === false && $q === '')) {
            return $this->pickerJsonResponse([]);
        }

        $limit = $q !== '' ? self::PICKER_SEARCH_LIMIT : self::PICKER_BROWSE_LIMIT;

        $query = StudentBatchEnrollment::query()
            ->select('student_batch_enrollments.*')
            ->whereIn('student_batch_enrollments.batch_id', $batchIds)
            ->where('student_batch_enrollments.status', 'active')
            ->whereNull('student_batch_enrollments.left_on');
        StudentSearch::joinActiveStudentsOnEnrollment($query, $instituteId)
            ->with([
                'student:id,institute_id,full_name,admission_no',
                'batch:id,institute_id,academic_year_id,academic_level_id,semester_term,name',
                'batch.academicLevel',
                'batch.academicYear',
            ]);

        if ($q !== '') {
            StudentSearch::applyToEnrollmentQuery($query, $q, joinedStudents: true);
        }

        $rows = $query
            ->orderByRollNo()
            ->limit($limit)
            ->get()
            ->map(fn (StudentBatchEnrollment $enrollment): array => [
                'student_id' => $enrollment->student_id,
                'batch_id' => (int) $enrollment->batch_id,
                'full_name' => $enrollment->student?->full_name ?? '',
                'roll_no' => $enrollment->roll_no,
                'roll_display' => StudentRoll::display($enrollment->roll_no),
                'admission_no' => $enrollment->student?->admission_no,
                'section_label' => $enrollment->batch?->displayLabel() ?? '',
            ])
            ->values()
            ->all();

        return $this->pickerJsonResponse($rows);
    }

    public function printSection(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $instituteId = (int) $institute->id;

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'preset' => ['nullable', 'string', 'in:today,yesterday,this_week,last_7_days,this_month,semester'],
            'date' => ['nullable', 'date'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $batch = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->with(['academicLevel', 'academicYear'])
            ->findOrFail((int) $validated['batch_id']);

        $this->assertCanAccessBatch($batch);

        $semesterError = null;
        $dateFilter = $this->resolveReportDateFilter($request, $batch, null, $semesterError);
        abort_if($semesterError !== null, 422, $semesterError);

        $report = $this->reportService->buildForBatch(
            $batch,
            $dateFilter['from'],
            $dateFilter['to'],
            $this->teacherSubjectIdsForBatch($batch),
        );

        $instituteName = filled($institute->brand_display_name)
            ? (string) $institute->brand_display_name
            : (filled($institute->name) ? (string) $institute->name : config('app.name'));

        return view('lms.attendance.section-report-print', [
            'instituteName' => $instituteName,
            'logoLeftDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoLeftAbsolutePath()),
            'logoRightDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoRightAbsolutePath()),
            'report' => $report,
            'presetLabel' => $dateFilter['label'],
        ]);
    }

    public function print(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $instituteId = (int) $institute->id;

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'preset' => ['nullable', 'string', 'in:today,yesterday,this_week,last_7_days,this_month,semester'],
            'date' => ['nullable', 'date'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $student = Student::query()
            ->where('institute_id', $instituteId)
            ->findOrFail((int) $validated['student_id']);

        $this->assertCanAccessStudent($student);

        $semesterError = null;
        $dateFilter = $this->resolveReportDateFilter($request, null, $student, $semesterError);
        abort_if($semesterError !== null, 422, $semesterError);

        $onlySubjectIds = $this->teacherSubjectIdsForStudent($student);

        $report = $this->reportService->build(
            $student,
            $dateFilter['from'],
            $dateFilter['to'],
            $onlySubjectIds,
        );

        $instituteName = filled($institute->brand_display_name)
            ? (string) $institute->brand_display_name
            : (filled($institute->name) ? (string) $institute->name : config('app.name'));

        return view('lms.attendance.student-report-print', [
            'instituteName' => $instituteName,
            'logoLeftDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoLeftAbsolutePath()),
            'logoRightDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoRightAbsolutePath()),
            'report' => $report,
            'presetLabel' => $dateFilter['label'],
        ]);
    }

    /**
     * @param  list<int>  $teacherBatchIds
     * @return list<int>
     */
    private function resolveAccessibleBatchIds(Request $request, int $instituteId, array $teacherBatchIds): array
    {
        if ($request->filled('batch_id')) {
            $batchId = $request->integer('batch_id');
            $batch = Batch::query()
                ->where('institute_id', $instituteId)
                ->where('is_active', true)
                ->find($batchId);

            if ($batch === null) {
                return [];
            }

            $this->assertCanAccessBatch($batch);

            return [$batchId];
        }

        $query = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true);

        if ($teacherBatchIds !== []) {
            $query->whereIn('id', $teacherBatchIds);
        }

        return $query->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function studentPickerLabel(int $studentId): string
    {
        $enrollment = StudentBatchEnrollment::query()
            ->where('student_id', $studentId)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->with('student:id,full_name')
            ->latest('id')
            ->first();

        if ($enrollment === null) {
            return '';
        }

        $roll = StudentRoll::display((string) $enrollment->roll_no);
        $name = $enrollment->student?->full_name ?? '';

        return $roll !== '' ? $roll.' — '.$name : $name;
    }

    private function pickerJsonResponse(array $rows): JsonResponse
    {
        return response()
            ->json($rows)
            ->header('Cache-Control', 'private, max-age=3');
    }

    private function assertCanAccessBatch(Batch $batch): void
    {
        if (Auth::user()?->role !== 'teacher') {
            return;
        }

        $allowed = DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
            ->exists();

        abort_unless($allowed, 403);
    }

    private function assertCanAccessStudent(Student $student): void
    {
        abort_unless((int) $student->institute_id === (int) $this->defaultInstitute()->id, 404);

        if (Auth::user()?->role !== 'teacher') {
            return;
        }

        $enrollment = $student->enrollments()
            ->where('status', 'active')
            ->whereNull('left_on')
            ->latest('id')
            ->first();

        abort_if($enrollment === null, 404);

        $allowed = DB::table('batch_subjects')
            ->where('batch_id', $enrollment->batch_id)
            ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
            ->exists();

        abort_unless($allowed, 403);
    }

    /** @return list<int>|null */
    private function teacherSubjectIdsForBatch(Batch $batch): ?array
    {
        if (Auth::user()?->role !== 'teacher') {
            return null;
        }

        return DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
            ->pluck('subject_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** @return list<int>|null */
    private function teacherSubjectIdsForStudent(Student $student): ?array
    {
        if (Auth::user()?->role !== 'teacher') {
            return null;
        }

        $enrollment = $student->enrollments()
            ->where('status', 'active')
            ->whereNull('left_on')
            ->latest('id')
            ->first();

        if ($enrollment === null) {
            return [];
        }

        return DB::table('batch_subjects')
            ->where('batch_id', $enrollment->batch_id)
            ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
            ->pluck('subject_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return array{from: string, to: string, label: string}
     */
    private function resolveReportDateFilter(
        Request $request,
        ?Batch $batch,
        ?Student $student,
        ?string &$semesterError,
    ): array {
        $hasCustomRange = ! $request->filled('preset') && $request->filled('from') && $request->filled('to');
        if ($hasCustomRange) {
            return $this->summaryService->resolveDateFilter(
                null,
                null,
                $request->input('from'),
                $request->input('to'),
            );
        }

        if ($request->input('preset') === 'semester') {
            $batchForSemester = $batch ?? ($student !== null ? $this->studentActiveBatch($student) : null);

            if ($batchForSemester === null) {
                $semesterError = 'Select a student or class section to use the semester date range.';

                return $this->summaryService->resolveDateFilter('this_month', null, null, null);
            }

            $semesterFilter = $this->summaryService->semesterDateFilterForBatch($batchForSemester);
            if ($semesterFilter === null) {
                $semesterError = 'Set semester start and end dates on this class section (Academic → Batches → edit section).';

                return $this->summaryService->resolveDateFilter('this_month', null, null, null);
            }

            return $semesterFilter;
        }

        return $this->summaryService->resolveDateFilter(
            $request->input('preset'),
            $request->input('date'),
            $request->input('from'),
            $request->input('to'),
        );
    }

    private function studentActiveBatch(Student $student): ?Batch
    {
        $enrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->with(['batch.academicLevel', 'batch.academicYear'])
            ->latest('id')
            ->first();

        return $enrollment?->batch;
    }
}
