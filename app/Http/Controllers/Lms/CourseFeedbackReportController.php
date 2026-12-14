<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\CourseFeedbackAssignment;
use App\Models\Subject;
use App\Models\User;
use App\Services\CourseFeedbackReportService;
use App\Support\BatchSubjectTeaching;
use App\Support\CollegeLogoForPdf;
use App\Support\CourseFeedbackScale;
use App\Support\InstituteBranding;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CourseFeedbackReportController extends Controller
{
    use ResolvesDefaultInstitute;

    public function __construct(private CourseFeedbackReportService $reports) {}

    public function index(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $assignmentId = $request->filled('assignment_id') ? (int) $request->input('assignment_id') : null;
        $subjectId = $request->filled('subject_id') ? (int) $request->input('subject_id') : null;
        $teacherId = $request->filled('teacher_user_id') ? (int) $request->input('teacher_user_id') : null;
        $choice = strtoupper((string) $request->input('choice', 'all'));
        if ($choice !== 'all' && ! CourseFeedbackScale::isValid($choice)) {
            $choice = 'all';
        }

        $assignments = CourseFeedbackAssignment::query()
            ->where('institute_id', $institute->id)
            ->with(['academicYear', 'academicLevel'])
            ->orderByDesc('assigned_at')
            ->orderByDesc('id')
            ->get();

        $assignment = $assignmentId
            ? $assignments->firstWhere('id', $assignmentId)
            : null;

        $subjects = Subject::query()
            ->where('institute_id', $institute->id)
            ->orderBy('name')
            ->get();

        $teachers = $this->teachersForFilter((int) $institute->id, $subjectId, $assignment);
        $showTeacherFilter = $subjectId !== null && $teachers->count() >= 2;
        if (! $showTeacherFilter) {
            $teacherId = null;
        } elseif ($teacherId && ! $teachers->contains(fn (User $t) => (int) $t->id === $teacherId)) {
            $teacherId = null;
        }

        $report = null;
        $choiceCounts = $this->emptyChoiceCounts();
        $detailsBySubject = collect();

        if ($assignment !== null) {
            $report = $this->reports->forAssignment($assignment, $subjectId, $teacherId);
            $choiceCounts = $this->aggregateChoiceCounts($report['questions']);
            $detailsBySubject = $report['details']->groupBy('subject_id');
        }

        return view('lms.course-feedback.reports.index', [
            'assignments' => $assignments,
            'assignment' => $assignment,
            'assignmentId' => $assignmentId,
            'subjects' => $subjects,
            'subjectId' => $subjectId,
            'teachers' => $teachers,
            'teacherId' => $teacherId,
            'showTeacherFilter' => $showTeacherFilter,
            'choice' => $choice,
            'choiceCounts' => $choiceCounts,
            'report' => $report,
            'detailsBySubject' => $detailsBySubject,
            'scale' => CourseFeedbackScale::CHOICES,
            'chartColors' => $this->chartColors(),
        ]);
    }

    public function print(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $assignmentId = $request->integer('assignment_id');
        $subjectId = $request->filled('subject_id') ? $request->integer('subject_id') : null;
        $teacherId = $request->filled('teacher_user_id') ? $request->integer('teacher_user_id') : null;
        $choice = strtoupper((string) $request->input('choice', 'all'));
        if ($choice !== 'all' && ! CourseFeedbackScale::isValid($choice)) {
            $choice = 'all';
        }

        $assignment = CourseFeedbackAssignment::query()
            ->where('institute_id', $institute->id)
            ->with(['academicYear', 'academicLevel', 'institute'])
            ->findOrFail($assignmentId);

        $teachers = $this->teachersForFilter((int) $institute->id, $subjectId, $assignment);
        $showTeacherFilter = $subjectId !== null && $teachers->count() >= 2;
        if (! $showTeacherFilter) {
            $teacherId = null;
        } elseif ($teacherId && ! $teachers->contains(fn (User $t) => (int) $t->id === $teacherId)) {
            $teacherId = null;
        }

        $report = $this->reports->forAssignment($assignment, $subjectId, $teacherId);

        $subject = $subjectId
            ? Subject::query()->where('institute_id', $institute->id)->find($subjectId)
            : null;
        $teacher = $teacherId
            ? $teachers->firstWhere('id', $teacherId)
            : null;

        $detailRows = $choice === 'all'
            ? $report['details']
            : $report['details']->filter(fn ($row) => $row->choice === $choice)->values();
        $detailsBySubject = $detailRows->groupBy('subject_id');

        return view('lms.course-feedback.reports.print', [
            'assignment' => $assignment,
            'report' => $report,
            'subject' => $subject,
            'teacher' => $teacher,
            'choice' => $choice,
            'detailsBySubject' => $detailsBySubject,
            'scale' => CourseFeedbackScale::CHOICES,
            'chartColors' => $this->chartColors(),
            'institute' => $institute,
            'logoLeftDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoLeftAbsolutePath()),
            'logoRightDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoRightAbsolutePath()),
        ]);
    }

    /** @deprecated */
    public function subject(Request $request): View
    {
        return $this->index($request);
    }

    /** @deprecated */
    public function teacher(Request $request): View
    {
        return $this->index($request);
    }

    /**
     * Teachers assigned on batch_subjects for the subject (and semester when known).
     *
     * @return Collection<int, User>
     */
    private function teachersForFilter(int $instituteId, ?int $subjectId, ?CourseFeedbackAssignment $assignment): Collection
    {
        if ($subjectId === null && $assignment === null) {
            return User::query()
                ->where('role', 'teacher')
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        $query = DB::table('batch_subjects as bs')
            ->join('batches as b', 'b.id', '=', 'bs.batch_id')
            ->where('b.institute_id', $instituteId)
            ->select(['bs.teacher_user_id', 'bs.teacher_2_user_id']);

        if ($assignment !== null) {
            $query->where('b.academic_year_id', (int) $assignment->academic_year_id)
                ->where('b.academic_level_id', (int) $assignment->academic_level_id);
        }

        if ($subjectId !== null) {
            $query->where('bs.subject_id', $subjectId);
        }

        $teacherIds = $query->get()
            ->flatMap(fn ($row) => BatchSubjectTeaching::teacherIds($row))
            ->unique()
            ->values()
            ->all();

        if ($teacherIds === []) {
            return collect();
        }

        return User::query()
            ->where('role', 'teacher')
            ->whereIn('id', $teacherIds)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @param  Collection<int, object>  $questions
     * @return array<string, int>
     */
    private function aggregateChoiceCounts($questions): array
    {
        $counts = $this->emptyChoiceCounts();
        foreach ($questions as $row) {
            foreach (CourseFeedbackScale::codes() as $code) {
                $counts[$code] += (int) ($row->counts[$code] ?? 0);
            }
            $counts['all'] += (int) ($row->total ?? 0);
        }

        return $counts;
    }

    /** @return array<string, int> */
    private function emptyChoiceCounts(): array
    {
        $counts = ['all' => 0];
        foreach (CourseFeedbackScale::codes() as $code) {
            $counts[$code] = 0;
        }

        return $counts;
    }

    /** @return array<string, string> */
    private function chartColors(): array
    {
        return [
            'A' => '#059669',
            'B' => '#10b981',
            'C' => '#f59e0b',
            'D' => '#f97316',
            'E' => '#e11d48',
        ];
    }
}
