<?php

namespace App\Services;

use App\Models\Batch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Sections (batches) in the same semester where the same teacher teaches the same subject.
 */
final class TeacherSiblingBatchService
{
    /**
     * @return list<int>
     */
    public function siblingBatchIds(int $teacherUserId, int $subjectId, int $excludeBatchId): array
    {
        if ($teacherUserId === 0 || $subjectId === 0) {
            return [];
        }

        $sourceBatch = Batch::query()->find($excludeBatchId);
        if ($sourceBatch === null) {
            return [];
        }

        return DB::table('batch_subjects as bs')
            ->join('batches as b', 'b.id', '=', 'bs.batch_id')
            ->where('bs.subject_id', $subjectId)
            ->where(function ($q) use ($teacherUserId): void {
                $q->where('bs.teacher_user_id', $teacherUserId)
                    ->orWhere('bs.teacher_2_user_id', $teacherUserId);
            })
            ->where('bs.batch_id', '!=', $excludeBatchId)
            ->where('b.academic_year_id', $sourceBatch->academic_year_id)
            ->where('b.academic_level_id', $sourceBatch->academic_level_id)
            ->where('b.semester_term', $sourceBatch->semester_term)
            ->pluck('bs.batch_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, Batch>
     */
    public function siblingBatches(int $teacherUserId, int $subjectId, int $excludeBatchId): Collection
    {
        $ids = $this->siblingBatchIds($teacherUserId, $subjectId, $excludeBatchId);
        if ($ids === []) {
            return collect();
        }

        return Batch::query()
            ->whereIn('id', $ids)
            ->active()
            ->with(['academicLevel', 'academicYear'])
            ->orderForPicker()
            ->get();
    }

    /** @return list<int> */
    public function teacherUserIdsForBatchSubject(int $batchId, int $subjectId): array
    {
        $row = DB::table('batch_subjects')
            ->where('batch_id', $batchId)
            ->where('subject_id', $subjectId)
            ->first(['teacher_user_id', 'teacher_2_user_id']);

        if ($row === null) {
            return [];
        }

        $ids = [];
        if ($row->teacher_user_id) {
            $ids[] = (int) $row->teacher_user_id;
        }
        if ($row->teacher_2_user_id && (int) $row->teacher_2_user_id !== (int) ($row->teacher_user_id ?? 0)) {
            $ids[] = (int) $row->teacher_2_user_id;
        }

        return $ids;
    }

    public function teacherUserIdForBatchSubject(int $batchId, int $subjectId): ?int
    {
        $ids = $this->teacherUserIdsForBatchSubject($batchId, $subjectId);

        return $ids[0] ?? null;
    }
}
