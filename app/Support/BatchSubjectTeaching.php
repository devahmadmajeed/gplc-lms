<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class BatchSubjectTeaching
{
    /**
     * Restrict a batch_subjects query/join to rows where the user is teacher 1 or teacher 2.
     *
     * @param  Builder<*>|QueryBuilder  $query
     * @return Builder<*>|QueryBuilder
     */
    public static function whereTeacher(Builder|QueryBuilder $query, int $teacherUserId, string $table = 'batch_subjects'): Builder|QueryBuilder
    {
        return $query->where(function ($q) use ($teacherUserId, $table): void {
            $q->where("{$table}.teacher_user_id", $teacherUserId)
                ->orWhere("{$table}.teacher_2_user_id", $teacherUserId);
        });
    }

    /** Whether admin must compile an official sheet from two teacher working sheets. */
    public static function requiresAdminFinalizeSheet(array $subjectTeachers): bool
    {
        return count($subjectTeachers) === 2;
    }

    /** @return list<int> */
    public static function teacherIds(?object $pivot): array
    {
        if ($pivot === null) {
            return [];
        }

        $ids = [];
        $t1 = (int) ($pivot->teacher_user_id ?? 0);
        $t2 = (int) ($pivot->teacher_2_user_id ?? 0);
        if ($t1 > 0) {
            $ids[] = $t1;
        }
        if ($t2 > 0 && $t2 !== $t1) {
            $ids[] = $t2;
        }

        return $ids;
    }

    public static function teaches(int $batchId, int $subjectId, int $teacherUserId): bool
    {
        return DB::table('batch_subjects')
            ->where('batch_id', $batchId)
            ->where('subject_id', $subjectId)
            ->where(function ($q) use ($teacherUserId): void {
                $q->where('teacher_user_id', $teacherUserId)
                    ->orWhere('teacher_2_user_id', $teacherUserId);
            })
            ->exists();
    }

    /** @return list<int> */
    public static function batchIdsForTeacher(int $teacherUserId): array
    {
        return DB::table('batch_subjects')
            ->where(function ($q) use ($teacherUserId): void {
                $q->where('teacher_user_id', $teacherUserId)
                    ->orWhere('teacher_2_user_id', $teacherUserId);
            })
            ->distinct()
            ->pluck('batch_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /** @return list<int> */
    public static function subjectIdsForTeacherOnBatch(int $teacherUserId, int $batchId): array
    {
        return DB::table('batch_subjects')
            ->where('batch_id', $batchId)
            ->where(function ($q) use ($teacherUserId): void {
                $q->where('teacher_user_id', $teacherUserId)
                    ->orWhere('teacher_2_user_id', $teacherUserId);
            })
            ->pluck('subject_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Content rows keyed by batch_id + subject_id that this teacher is assigned to teach.
     *
     * @param  Builder<*>  $query
     * @return Builder<*>
     */
    public static function whereAssignedToContent(Builder $query, int $teacherUserId, string $contentTable): Builder
    {
        return $query->whereExists(function ($sub) use ($teacherUserId, $contentTable): void {
            $sub->selectRaw('1')
                ->from('batch_subjects')
                ->whereColumn('batch_subjects.batch_id', "{$contentTable}.batch_id")
                ->whereColumn('batch_subjects.subject_id', "{$contentTable}.subject_id")
                ->where(function ($t) use ($teacherUserId): void {
                    $t->where('batch_subjects.teacher_user_id', $teacherUserId)
                        ->orWhere('batch_subjects.teacher_2_user_id', $teacherUserId);
                });
        });
    }

    /**
     * Online classes / similar: teacher owns the row, or teaches the batch (and subject when set).
     *
     * @param  Builder<*>  $query
     * @return Builder<*>
     */
    public static function whereOwnsOrTeachesContent(Builder $query, int $teacherUserId, string $contentTable): Builder
    {
        return $query->where(function ($outer) use ($teacherUserId, $contentTable): void {
            $outer->where("{$contentTable}.teacher_user_id", $teacherUserId)
                ->orWhereExists(function ($sub) use ($teacherUserId, $contentTable): void {
                    $sub->selectRaw('1')
                        ->from('batch_subjects')
                        ->whereColumn('batch_subjects.batch_id', "{$contentTable}.batch_id")
                        ->where(function ($t) use ($teacherUserId): void {
                            $t->where('batch_subjects.teacher_user_id', $teacherUserId)
                                ->orWhere('batch_subjects.teacher_2_user_id', $teacherUserId);
                        })
                        ->where(function ($subjectMatch) use ($contentTable): void {
                            $subjectMatch->whereNull("{$contentTable}.subject_id")
                                ->orWhereColumn('batch_subjects.subject_id', "{$contentTable}.subject_id");
                        });
                });
        });
    }
}
