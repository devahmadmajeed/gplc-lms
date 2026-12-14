<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Student portal: only show teaching content owned by teachers still assigned
 * on batch_subjects (after a co-teacher resigns, their owned rows stay hidden).
 */
final class StudentVisibleTeachingContent
{
    /**
     * @param  Builder<*>  $query
     * @return Builder<*>
     */
    public static function whereOwnedByAssignedTeachers(
        Builder $query,
        int $batchId,
        string $ownerColumn = 'created_by_user_id',
        ?string $table = null,
    ): Builder {
        $table = $table ?? $query->getModel()->getTable();

        return $query->where(function ($outer) use ($batchId, $ownerColumn, $table): void {
            $outer->whereNull("{$table}.{$ownerColumn}")
                ->orWhere("{$table}.{$ownerColumn}", 0)
                ->orWhereExists(function ($sub) use ($batchId, $ownerColumn, $table): void {
                    $sub->selectRaw('1')
                        ->from('batch_subjects')
                        ->whereColumn('batch_subjects.subject_id', "{$table}.subject_id")
                        ->where('batch_subjects.batch_id', $batchId)
                        ->where(function ($teachers) use ($ownerColumn, $table): void {
                            $teachers->whereColumn('batch_subjects.teacher_user_id', "{$table}.{$ownerColumn}")
                                ->orWhereColumn('batch_subjects.teacher_2_user_id', "{$table}.{$ownerColumn}");
                        });
                });
        });
    }
}
