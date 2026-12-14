<?php

namespace App\Http\Controllers\Lms\Concerns;

use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Quiz;
use App\Support\BatchSubjectTeaching;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait RestrictsTeacherAssignments
{
    protected function isTeacher(): bool
    {
        return Auth::user()?->isTeacher() ?? false;
    }

    /** @return list<int> */
    protected function teacherBatchIds(): array
    {
        return BatchSubjectTeaching::batchIdsForTeacher((int) Auth::id());
    }

    protected function allowedTeacherBatches()
    {
        return Batch::query()
            ->where('institute_id', $this->defaultInstitute()->id)
            ->where('is_active', true)
            ->when($this->isTeacher(), fn ($q) => $q->whereIn('id', $this->teacherBatchIds()));
    }

    protected function allowedAssignmentBatches()
    {
        return $this->allowedTeacherBatches();
    }

    /** @return list<int> */
    protected function teacherAcademicLevelIds(): array
    {
        $batchIds = $this->teacherBatchIds();
        if ($batchIds === []) {
            return [];
        }

        return Batch::query()
            ->whereIn('id', $batchIds)
            ->pluck('academic_level_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /** @return list<int> */
    protected function teacherAcademicYearIds(): array
    {
        $batchIds = $this->teacherBatchIds();
        if ($batchIds === []) {
            return [];
        }

        return Batch::query()
            ->whereIn('id', $batchIds)
            ->pluck('academic_year_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    protected function assertAssignmentAccess(Assignment $assignment): void
    {
        $assignment->loadMissing('batch');
        abort_unless((int) $assignment->batch->institute_id === (int) $this->defaultInstitute()->id, 404);

        if ($this->isTeacher()) {
            abort_unless($assignment->isAccessibleByTeacher((int) Auth::id()), 403);
        }
    }

    protected function assertQuizAccess(Quiz $quiz): void
    {
        $quiz->loadMissing('batch');
        abort_unless((int) $quiz->batch->institute_id === (int) $this->defaultInstitute()->id, 404);

        if ($this->isTeacher()) {
            abort_unless($quiz->isAccessibleByTeacher((int) Auth::id()), 403);
        }
    }

    protected function assertTeacherCanManageAssignment(int $batchId, ?int $subjectId): void
    {
        if (! $this->isTeacher()) {
            return;
        }

        $query = DB::table('batch_subjects')
            ->where('batch_id', $batchId)
            ->where(function ($q): void {
                $teacherId = (int) Auth::id();
                $q->where('teacher_user_id', $teacherId)
                    ->orWhere('teacher_2_user_id', $teacherId);
            });

        if ($subjectId !== null) {
            $query->where('subject_id', $subjectId);
        }

        abort_unless($query->exists(), 403);
    }
}
