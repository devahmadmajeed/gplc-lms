<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Batch;
use App\Models\StudentBatchEnrollment;
use App\Services\ResultCardService;
use App\Support\StudentRoll;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MidTermResultsController extends Controller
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
        $batch = $batchId !== null ? $batches->firstWhere('id', $batchId) : null;
        if ($batchId !== null && $batch === null) {
            $batchId = null;
        }

        $rows = [];
        $examLabel = null;
        $counts = [
            'all' => 0,
            'satisfactory' => 0,
            'unsatisfactory' => 0,
            'male' => 0,
            'female' => 0,
        ];

        if ($batch !== null) {
            $this->assertCanAccessBatch($batch, $isTeacher);
            $batch->loadMissing(['subjects', 'academicLevel', 'academicYear', 'institute']);
            $cards = $this->resultCardService->buildCardsForBatch($batch);
            $examLabel = $this->resultCardService->examLabel(
                $this->resultCardService->defaultExamTerm($batch),
                $this->resultCardService->defaultExamYear($batch),
            );

            $studentGenders = DB::table('students')
                ->whereIn('id', collect($cards)->pluck('student_id')->all())
                ->pluck('gender', 'id');

            foreach ($cards as $card) {
                $gender = strtolower((string) ($studentGenders[$card['student_id']] ?? ''));
                if (! in_array($gender, ['male', 'female'], true)) {
                    $gender = 'other';
                }
                $status = strtolower((string) ($card['overall_remarks'] ?? ''));
                $hasMarks = false;
                foreach ($card['subjects'] as $subjectRow) {
                    if ($subjectRow['obtained'] !== null || ! empty($subjectRow['absent'])) {
                        $hasMarks = true;
                        break;
                    }
                }

                $row = [
                    'student_id' => (int) $card['student_id'],
                    'roll' => (string) $card['roll'],
                    'name' => (string) $card['name'],
                    'gender' => $gender,
                    'status' => $status === 'unsatisfactory' ? 'unsatisfactory' : 'satisfactory',
                    'remarks' => (string) ($card['overall_remarks'] ?: '—'),
                    'has_marks' => $hasMarks,
                    'fail_count' => collect($card['subjects'])->where('remarks', 'Fail')->count(),
                    'subject_count' => count($card['subjects']),
                ];
                $rows[] = $row;
                $counts['all']++;
                if ($row['status'] === 'satisfactory') {
                    $counts['satisfactory']++;
                } else {
                    $counts['unsatisfactory']++;
                }
                if ($gender === 'male') {
                    $counts['male']++;
                } elseif ($gender === 'female') {
                    $counts['female']++;
                }
            }
        }

        $studentId = $request->filled('student_id') ? $request->integer('student_id') : null;
        $selectedLabel = '';
        if ($studentId !== null) {
            $selectedLabel = $this->studentPickerLabel($studentId, $batchId, $teacherBatchIds, $isTeacher);
            if ($selectedLabel === '') {
                $studentId = null;
            }
        }

        return view('lms.mid-term-results.index', [
            'batches' => $batches,
            'batch' => $batch,
            'batchId' => $batchId,
            'rows' => $rows,
            'counts' => $counts,
            'examLabel' => $examLabel,
            'suggestedExamLabel' => $examLabel ?? ('Mid Term Spring '.now()->year),
            'studentId' => $studentId,
            'selectedLabel' => $selectedLabel,
            'midTermPassMark' => ResultCardService::midTermPassMark($this->defaultInstitute()),
            'passMark' => ResultCardService::midTermPassMark($this->defaultInstitute()),
        ]);
    }

    public function print(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $instituteId = (int) $institute->id;
        $isTeacher = Auth::user()?->role === 'teacher';
        $teacherBatchIds = $isTeacher ? $this->teacherBatchIds() : [];

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'status' => ['nullable', 'string', 'in:all,satisfactory,unsatisfactory'],
            'gender' => ['nullable', 'string', 'in:all,male,female'],
        ]);

        $statusFilter = (string) ($validated['status'] ?? 'all');
        $genderFilter = (string) ($validated['gender'] ?? 'all');
        if ($statusFilter === '') {
            $statusFilter = 'all';
        }
        if ($genderFilter === '') {
            $genderFilter = 'all';
        }

        $batch = Batch::query()
            ->where('institute_id', $instituteId)
            ->with(['subjects', 'academicLevel', 'academicYear', 'institute'])
            ->findOrFail((int) $validated['batch_id']);

        if ($isTeacher) {
            abort_unless(in_array((int) $batch->id, $teacherBatchIds, true), 403);
        }

        $cards = $this->resultCardService->buildCardsForBatch($batch);
        $passMark = ResultCardService::midTermPassMark($institute);
        $subjectTotal = ResultCardService::MID_TERM_TOTAL;
        $subjects = [];
        if ($cards !== []) {
            foreach ($cards[0]['subjects'] as $subjectRow) {
                $subjects[] = [
                    'name' => (string) $subjectRow['subject'],
                    'total' => (float) $subjectRow['total'],
                ];
            }
        } else {
            foreach ($batch->subjects->sortBy('name')->values() as $subject) {
                $subjects[] = [
                    'name' => (string) $subject->name,
                    'total' => $subjectTotal,
                ];
            }
        }

        $studentGenders = DB::table('students')
            ->whereIn('id', collect($cards)->pluck('student_id')->all())
            ->pluck('gender', 'id');

        $students = [];
        foreach ($cards as $card) {
            $status = strtolower((string) ($card['overall_remarks'] ?? ''));
            $rowStatus = $status === 'unsatisfactory' ? 'unsatisfactory' : 'satisfactory';
            $gender = strtolower((string) ($studentGenders[$card['student_id']] ?? ''));
            if (! in_array($gender, ['male', 'female'], true)) {
                $gender = 'other';
            }

            if ($statusFilter !== 'all' && $rowStatus !== $statusFilter) {
                continue;
            }
            if ($genderFilter !== 'all' && $gender !== $genderFilter) {
                continue;
            }

            $cells = [];
            $sum = 0.0;
            $hasMarked = false;

            foreach ($card['subjects'] as $subjectRow) {
                if (! empty($subjectRow['absent'])) {
                    $cells[] = 'A';
                    $hasMarked = true;

                    continue;
                }

                if ($subjectRow['obtained'] !== null) {
                    $obtained = round((float) $subjectRow['obtained'], 2);
                    $cells[] = rtrim(rtrim(number_format($obtained, 2), '0'), '.');
                    $sum += $obtained;
                    $hasMarked = true;

                    continue;
                }

                $cells[] = '—';
            }

            $grandMax = count($card['subjects']) * $subjectTotal;
            $students[] = [
                'roll' => (string) $card['roll'],
                'name' => (string) $card['name'],
                'cells' => $cells,
                'total_label' => $hasMarked
                    ? rtrim(rtrim(number_format($sum, 2), '0'), '.').' / '.rtrim(rtrim(number_format($grandMax, 2), '0'), '.')
                    : '—',
                'remarks' => (string) ($card['overall_remarks'] ?: '—'),
            ];
        }

        $periodLabel = $batch->programSemesterLabel();
        if (preg_match('/\bSemester\s+(?:[IVXLCDM]+|\d+)\b/i', $periodLabel, $matches) === 1) {
            $periodLabel = \App\Support\SemesterLabel::romanizeSemesterInText($matches[0]);
        }

        $instituteName = filled($institute->brand_display_name)
            ? (string) $institute->brand_display_name
            : (filled($institute->name) ? (string) $institute->name : config('app.name'));

        $filterLabels = [];
        if ($statusFilter !== 'all') {
            $filterLabels[] = ucfirst($statusFilter);
        }
        if ($genderFilter !== 'all') {
            $filterLabels[] = ucfirst($genderFilter);
        }

        return view('lms.mid-term-results.print', [
            'instituteName' => $instituteName,
            'logoLeftDataUrl' => \App\Support\CollegeLogoForPdf::base64DataUrl(\App\Support\InstituteBranding::attendanceSheetLogoLeftAbsolutePath()),
            'logoRightDataUrl' => \App\Support\CollegeLogoForPdf::base64DataUrl(\App\Support\InstituteBranding::attendanceSheetLogoRightAbsolutePath()),
            'batch' => $batch,
            'periodLabel' => $periodLabel !== '—' ? $periodLabel : '—',
            'examLabel' => $this->resultCardService->examLabel(
                $this->resultCardService->defaultExamTerm($batch),
                $this->resultCardService->defaultExamYear($batch),
            ),
            'filterLabel' => $filterLabels === [] ? null : implode(' · ', $filterLabels),
            'report' => [
                'subjects' => $subjects,
                'students' => $students,
                'pass_mark' => $passMark,
                'subject_total' => $subjectTotal,
                'grand_max' => count($subjects) * $subjectTotal,
            ],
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

    private function assertCanAccessBatch(Batch $batch, bool $isTeacher): void
    {
        abort_unless((int) $batch->institute_id === (int) $this->defaultInstitute()->id, 404);
        if (! $isTeacher) {
            return;
        }
        abort_unless(in_array((int) $batch->id, $this->teacherBatchIds(), true), 403);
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
}
