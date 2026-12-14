<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\CourseOutline;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CourseOutlineLinkService
{
    public function __construct(
        private TeacherSiblingBatchService $siblings,
    ) {}

    /**
     * Sibling sections with no outline yet for this subject.
     *
     * @return Collection<int, Batch>
     */
    public function linkTargets(CourseOutline $source): Collection
    {
        $source = $source->contentOutline();
        $teacherUserId = (int) ($source->teacher_user_id ?? 0);
        if ($teacherUserId === 0) {
            return collect();
        }

        $batchIds = $this->siblings->siblingBatchIds(
            $teacherUserId,
            (int) $source->subject_id,
            (int) $source->batch_id,
        );

        if ($batchIds === []) {
            return collect();
        }

        $occupiedBatchIds = CourseOutline::query()
            ->where('subject_id', (int) $source->subject_id)
            ->where('teacher_user_id', $teacherUserId)
            ->whereIn('batch_id', $batchIds)
            ->pluck('batch_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $availableIds = array_values(array_diff($batchIds, $occupiedBatchIds));
        if ($availableIds === []) {
            return collect();
        }

        return Batch::query()
            ->whereIn('id', $availableIds)
            ->active()
            ->with('academicLevel')
            ->orderBy('name')
            ->get();
    }

    public function findExistingCanonicalOutline(int $batchId, int $subjectId, int $teacherUserId): ?CourseOutline
    {
        $siblingIds = $this->siblings->siblingBatchIds($teacherUserId, $subjectId, $batchId);
        if ($siblingIds === []) {
            return null;
        }

        return CourseOutline::query()
            ->where('subject_id', $subjectId)
            ->where('teacher_user_id', $teacherUserId)
            ->whereIn('batch_id', $siblingIds)
            ->whereNull('source_course_outline_id')
            ->orderBy('id')
            ->first();
    }

    public function linkToBatch(CourseOutline $source, Batch $targetBatch): CourseOutline
    {
        $source = $source->contentOutline();

        if (! DB::table('batch_subjects')
            ->where('batch_id', $targetBatch->id)
            ->where('subject_id', $source->subject_id)
            ->exists()) {
            throw new \InvalidArgumentException('Target section is not assigned this subject.');
        }

        if (CourseOutline::query()
            ->where('batch_id', $targetBatch->id)
            ->where('subject_id', $source->subject_id)
            ->where('teacher_user_id', $source->teacher_user_id)
            ->exists()) {
            throw new \InvalidArgumentException('Target section already has an outline for this subject.');
        }

        return CourseOutline::query()->create([
            'batch_id' => $targetBatch->id,
            'subject_id' => $source->subject_id,
            'teacher_user_id' => $source->teacher_user_id,
            'source_course_outline_id' => $source->id,
        ]);
    }

    public function linkToAllSiblings(CourseOutline $source): int
    {
        $linked = 0;
        foreach ($this->linkTargets($source) as $batch) {
            try {
                $this->linkToBatch($source, $batch);
                $linked++;
            } catch (\InvalidArgumentException) {
                continue;
            }
        }

        return $linked;
    }
}
