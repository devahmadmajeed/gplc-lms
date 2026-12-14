<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Batch;
use App\Models\StudentBatchEnrollment;
use App\Services\ResultCardService;
use App\Support\InstituteBranding;
use App\Support\StudentRoll;
use App\Support\StudentSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ResultCardController extends Controller
{
    use ResolvesDefaultInstitute;

    private const PICKER_SEARCH_LIMIT = 25;

    private const PICKER_BROWSE_LIMIT = 50;

    public function __construct(
        private readonly ResultCardService $resultCardService,
    ) {}

    public function index(Request $request): RedirectResponse
    {
        return redirect()->to(staff_route('mid-term-results.index', array_filter([
            'batch_id' => $request->query('batch_id'),
            'student_id' => $request->query('student_id'),
        ])).'#generate-result-cards');
    }

    public function searchStudents(Request $request): JsonResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $isTeacher = Auth::user()?->role === 'teacher';
        $teacherBatchIds = $isTeacher ? $this->teacherBatchIds() : [];

        $q = trim((string) $request->query('q', ''));
        $batchIds = $this->resolveAccessibleBatchIds($request, $instituteId, $teacherBatchIds, $isTeacher);

        if ($batchIds === [] || ($request->filled('batch_id') === false && $q === '')) {
            return response()
                ->json([])
                ->header('Cache-Control', 'private, max-age=3');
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

        return response()
            ->json($rows)
            ->header('Cache-Control', 'private, max-age=3');
    }

    public function print(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $instituteId = (int) $institute->id;
        $isTeacher = Auth::user()?->role === 'teacher';

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'exam_label' => ['nullable', 'string', 'max:120'],
        ]);

        $batch = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->with(['academicLevel', 'academicYear', 'subjects'])
            ->findOrFail((int) $validated['batch_id']);

        $this->assertCanAccessBatch($batch, $isTeacher);

        $studentId = filled($validated['student_id'] ?? null) ? (int) $validated['student_id'] : null;
        if ($studentId !== null) {
            $this->assertStudentInBatch($batch, $studentId);
        }

        $cards = $this->resultCardService->buildCardsForBatch($batch, $studentId);
        $customExamLabel = trim((string) ($validated['exam_label'] ?? ''));
        $examLabel = $customExamLabel !== ''
            ? $customExamLabel
            : $this->resultCardService->examLabel(
                $this->resultCardService->defaultExamTerm($batch),
                $this->resultCardService->defaultExamYear($batch),
            );

        $instituteName = filled($institute->brand_display_name)
            ? (string) $institute->brand_display_name
            : (filled($institute->name) ? (string) $institute->name : config('app.name'));

        return view('lms.result-cards.print', [
            'instituteName' => $instituteName,
            'logoLeftUrl' => InstituteBranding::attendanceSheetLogoLeftAssetUrl(),
            'logoRightUrl' => InstituteBranding::attendanceSheetLogoRightAssetUrl(),
            'batch' => $batch,
            'cards' => $cards,
            'examLabel' => $examLabel,
            'midTermPassMark' => ResultCardService::midTermPassMark($institute),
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

    /**
     * @param  list<int>  $teacherBatchIds
     * @return list<int>
     */
    private function resolveAccessibleBatchIds(
        Request $request,
        int $instituteId,
        array $teacherBatchIds,
        bool $isTeacher,
    ): array {
        $query = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true);

        if ($isTeacher) {
            if ($teacherBatchIds === []) {
                return [];
            }
            $query->whereIn('id', $teacherBatchIds);
        }

        if ($request->filled('batch_id')) {
            $query->where('id', (int) $request->integer('batch_id'));
        }

        return $query->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * @param  list<int>  $teacherBatchIds
     */
    private function studentPickerLabel(
        int $studentId,
        ?int $batchId,
        array $teacherBatchIds,
        bool $isTeacher,
    ): string {
        $query = StudentBatchEnrollment::query()
            ->where('student_id', $studentId)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->with([
                'student:id,full_name',
                'batch:id,institute_id,academic_year_id,academic_level_id,semester_term,name',
                'batch.academicLevel',
                'batch.academicYear',
            ]);

        if ($batchId !== null) {
            $query->where('batch_id', $batchId);
        }

        if ($isTeacher) {
            if ($teacherBatchIds === []) {
                return '';
            }
            $query->whereIn('batch_id', $teacherBatchIds);
        }

        $enrollment = $query->orderByDesc('id')->first();
        if ($enrollment === null) {
            return '';
        }

        $roll = StudentRoll::display((string) $enrollment->roll_no);
        $name = $enrollment->student?->full_name ?? '';
        $section = $enrollment->batch?->displayLabel() ?? '';
        $label = $roll !== '' ? $roll.' — '.$name : $name;

        return $section !== '' ? $label.' · '.$section : $label;
    }

    private function assertCanAccessBatch(Batch $batch, bool $isTeacher): void
    {
        abort_unless((int) $batch->institute_id === (int) $this->defaultInstitute()->id, 404);

        if (! $isTeacher) {
            return;
        }

        abort_unless(in_array((int) $batch->id, $this->teacherBatchIds(), true), 403);
    }

    private function assertStudentInBatch(Batch $batch, int $studentId): void
    {
        $exists = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('student_id', $studentId)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->exists();

        abort_unless($exists, 404);
    }
}
