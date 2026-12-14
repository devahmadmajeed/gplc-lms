<?php

namespace App\Services;

use App\Models\User;
use App\Support\BatchSubjectTeaching;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mark a teacher resigned: merge important study materials to co-teachers,
 * remove teaching slots, keep marksheets/assignments/outlines owned by the
 * resigned teacher (hidden from students once unassigned).
 */
final class TeacherResignationService
{
    public function __construct(
        private ImportantStudyMaterialLinkService $materials,
    ) {}

    public function resign(User $teacher): array
    {
        if ($teacher->role !== 'teacher') {
            throw ValidationException::withMessages([
                'teacher' => 'Only teacher accounts can be marked resigned.',
            ]);
        }

        if ($teacher->hasResigned()) {
            throw ValidationException::withMessages([
                'teacher' => 'This teacher is already marked as resigned.',
            ]);
        }

        $summary = [
            'subjects_cleared' => 0,
            'materials_merged' => 0,
            'subjects_without_co_teacher' => 0,
        ];

        DB::transaction(function () use ($teacher, &$summary): void {
            $teacherId = (int) $teacher->id;

            $pivots = DB::table('batch_subjects')
                ->where(function ($q) use ($teacherId): void {
                    $q->where('teacher_user_id', $teacherId)
                        ->orWhere('teacher_2_user_id', $teacherId);
                })
                ->get(['id', 'batch_id', 'subject_id', 'teacher_user_id', 'teacher_2_user_id']);

            foreach ($pivots as $pivot) {
                $ids = BatchSubjectTeaching::teacherIds($pivot);
                $coTeacherId = collect($ids)->first(fn (int $id) => $id !== $teacherId);

                if ($coTeacherId !== null) {
                    $summary['materials_merged'] += $this->materials->transferTeacherHubsToCoTeacher(
                        (int) $pivot->batch_id,
                        (int) $pivot->subject_id,
                        $teacherId,
                        (int) $coTeacherId,
                    );
                    $this->leaveRemainingTeacherAsPrimary($pivot, $teacherId, (int) $coTeacherId);
                } else {
                    $summary['subjects_without_co_teacher']++;
                    $this->clearTeacherSlot($pivot, $teacherId);
                }

                $summary['subjects_cleared']++;
            }

            $teacher->forceFill(['resigned_at' => now()])->save();
        });

        return $summary;
    }

    private function leaveRemainingTeacherAsPrimary(object $pivot, int $resignedId, int $remainingId): void
    {
        DB::table('batch_subjects')->where('id', $pivot->id)->update([
            'teacher_user_id' => $remainingId,
            'teacher_2_user_id' => null,
            'updated_at' => now(),
        ]);
    }

    private function clearTeacherSlot(object $pivot, int $teacherId): void
    {
        $update = ['updated_at' => now()];
        if ((int) ($pivot->teacher_user_id ?? 0) === $teacherId) {
            $update['teacher_user_id'] = null;
        }
        if ((int) ($pivot->teacher_2_user_id ?? 0) === $teacherId) {
            $update['teacher_2_user_id'] = null;
        }

        DB::table('batch_subjects')->where('id', $pivot->id)->update($update);
    }
}
