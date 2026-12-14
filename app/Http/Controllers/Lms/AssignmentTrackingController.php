<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Controllers\Lms\Concerns\RestrictsTeacherAssignments;
use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Quiz;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssignmentTrackingController extends Controller
{
    use ResolvesDefaultInstitute;
    use RestrictsTeacherAssignments;

    public function index(Request $request): View
    {
        $instituteId = (int) $this->defaultInstitute()->id;

        $years = AcademicYear::query()
            ->where('institute_id', $instituteId)
            ->when($this->isTeacher(), fn ($q) => $q->whereIn('id', $this->teacherAcademicYearIds()))
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get();

        $defaultYearId = $years->firstWhere('is_current', true)?->id
            ?? $years->first()?->id;

        $academicYearIdFromRequest = $request->filled('academic_year_id')
            ? (int) $request->input('academic_year_id')
            : null;

        $academicYearId = $academicYearIdFromRequest !== null
            && $years->contains('id', $academicYearIdFromRequest)
            ? $academicYearIdFromRequest
            : (int) ($defaultYearId ?? 0);

        $levels = AcademicLevel::query()
            ->where('institute_id', $instituteId)
            ->when($this->isTeacher(), fn ($q) => $q->whereIn('id', $this->teacherAcademicLevelIds()))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $academicLevelId = $request->filled('academic_level_id')
            ? (int) $request->input('academic_level_id')
            : null;

        if ($academicLevelId !== null && ! $levels->contains('id', $academicLevelId)) {
            $academicLevelId = null;
        }

        $batchIds = collect();

        if ($academicYearId > 0) {
            $batchQuery = Batch::query()
                ->where('institute_id', $instituteId)
                ->active()
                ->where('academic_year_id', $academicYearId);

            if ($academicLevelId !== null) {
                $batchQuery->where('academic_level_id', $academicLevelId);
            }

            $batchIds = $batchQuery->pluck('id');

            if ($this->isTeacher()) {
                $batchIds = $batchIds->intersect($this->teacherBatchIds())->values();
            }
        }

        $batchSubjectsQuery = DB::table('batch_subjects')
            ->whereIn('batch_id', $batchIds);

        if ($this->isTeacher()) {
            $batchSubjectsQuery->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); });
        }

        $subjectIdsInScope = $batchIds->isNotEmpty()
            ? $batchSubjectsQuery->distinct()->pluck('subject_id')
            : collect();

        $subjects = $subjectIdsInScope->isNotEmpty()
            ? Subject::query()
                ->where('institute_id', $instituteId)
                ->whereIn('id', $subjectIdsInScope)
                ->orderBy('name')
                ->get()
            : collect();

        $subjectId = $request->filled('subject_id')
            ? (int) $request->input('subject_id')
            : null;

        if ($subjectId !== null && ! $subjects->contains('id', $subjectId)) {
            $subjectId = null;
        }

        $assignments = collect();
        $quizzes = collect();

        if ($batchIds->isNotEmpty()) {
            $assignments = Assignment::query()
                ->whereIn('batch_id', $batchIds)
                ->when($this->isTeacher(), fn ($q) => $q->forTeacher((int) Auth::id()))
                ->with([
                    'submissions' => fn ($q) => $q->orderByDesc('submitted_at')->with(['student.enrollments']),
                    'subject',
                    'batch.academicLevel',
                    'batch.academicYear',
                    'student',
                ])
                ->when($subjectId !== null, fn ($q) => $q->where('subject_id', $subjectId))
                ->orderByDesc('due_at')
                ->orderByDesc('id')
                ->get();

            $quizzes = Quiz::query()
                ->whereIn('batch_id', $batchIds)
                ->when($this->isTeacher(), fn ($q) => $q->forTeacher((int) Auth::id()))
                ->with([
                    'submissions' => fn ($q) => $q->orderByDesc('submitted_at')->with(['student.enrollments']),
                    'subject',
                    'batch.academicLevel',
                    'batch.academicYear',
                    'student',
                ])
                ->when($subjectId !== null, fn ($q) => $q->where('subject_id', $subjectId))
                ->orderByDesc('scheduled_at')
                ->orderByDesc('id')
                ->get();
        }

        return view('lms.assignments.tracking', [
            'years' => $years,
            'levels' => $levels,
            'subjects' => $subjects,
            'academicYearId' => $academicYearId,
            'academicLevelId' => $academicLevelId,
            'subjectId' => $subjectId,
            'assignments' => $assignments,
            'quizzes' => $quizzes,
            'hasBatchScope' => $batchIds->isNotEmpty(),
        ]);
    }
}
