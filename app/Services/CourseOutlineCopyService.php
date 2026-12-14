<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\CourseOutline;
use App\Models\CourseOutlineAttachment;
use App\Models\CourseOutlineModule;
use App\Models\CourseOutlineTopic;
use App\Support\StoredPublicPath;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CourseOutlineCopyService
{
    /**
     * Sections where this teacher teaches the same subject and no outline exists yet.
     *
     * @return Collection<int, Batch>
     */
    public function copyTargets(CourseOutline $source): Collection
    {
        $teacherUserId = (int) ($source->teacher_user_id ?? 0);
        if ($teacherUserId === 0) {
            return collect();
        }

        $batchIds = DB::table('batch_subjects')
            ->where('subject_id', (int) $source->subject_id)
            ->where(function ($q) use ($teacherUserId): void {
                $q->where('teacher_user_id', $teacherUserId)
                    ->orWhere('teacher_2_user_id', $teacherUserId);
            })
            ->where('batch_id', '!=', (int) $source->batch_id)
            ->pluck('batch_id')
            ->map(fn ($id) => (int) $id)
            ->all();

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

    public function copyToBatch(CourseOutline $source, Batch $targetBatch): CourseOutline
    {
        $source = $source->contentOutline();
        $source->load(['topics.modules', 'attachments']);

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

        return DB::transaction(function () use ($source, $targetBatch): CourseOutline {
            $copy = CourseOutline::query()->create([
                'batch_id' => $targetBatch->id,
                'subject_id' => $source->subject_id,
                'teacher_user_id' => $source->teacher_user_id,
                'book_title' => $source->book_title,
                'book_reference' => $source->book_reference,
                'notes' => $source->notes,
                'book_pdf_path' => StoredPublicPath::duplicate($source->book_pdf_path, 'course-outlines/books'),
                'visible_to_students' => $source->visible_to_students,
            ]);

            foreach ($source->attachments as $attachment) {
                CourseOutlineAttachment::query()->create([
                    'course_outline_id' => $copy->id,
                    'kind' => $attachment->kind,
                    'title' => $attachment->title,
                    'file_path' => StoredPublicPath::duplicate($attachment->file_path, 'course-outlines/'.$attachment->kind),
                    'original_name' => $attachment->original_name,
                    'sort_order' => $attachment->sort_order,
                ]);
            }

            foreach ($source->topics as $topic) {
                $newTopic = CourseOutlineTopic::query()->create([
                    'course_outline_id' => $copy->id,
                    'title' => $topic->title,
                    'week_number' => $topic->week_number,
                    'sort_order' => $topic->sort_order,
                    'completion_status' => null,
                    'incomplete_reason' => null,
                ]);

                foreach ($topic->modules as $module) {
                    CourseOutlineModule::query()->create([
                        'course_outline_topic_id' => $newTopic->id,
                        'title' => $module->title,
                        'week_number' => $module->week_number,
                        'video_url' => $module->video_url,
                        'notes' => $module->notes,
                        'sort_order' => $module->sort_order,
                        'pdf_path' => StoredPublicPath::duplicate($module->pdf_path, 'course-outlines/pdf'),
                        'pptx_path' => StoredPublicPath::duplicate($module->pptx_path, 'course-outlines/pptx'),
                    ]);
                }
            }

            return $copy->fresh(['batch.academicLevel', 'subject', 'topics.modules']);
        });
    }
}
