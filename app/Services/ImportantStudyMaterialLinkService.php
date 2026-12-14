<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\ImportantStudyMaterial;
use App\Models\ImportantStudyMaterialAttachment;
use App\Support\StoredPublicPath;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ImportantStudyMaterialLinkService
{
    public function __construct(
        private TeacherSiblingBatchService $siblings,
    ) {}

    public function findExistingCanonicalHub(int $batchId, int $subjectId, int $teacherUserId): ?ImportantStudyMaterial
    {
        $siblingIds = $this->siblings->siblingBatchIds($teacherUserId, $subjectId, $batchId);
        if ($siblingIds === []) {
            return null;
        }

        return ImportantStudyMaterial::query()
            ->where('subject_id', $subjectId)
            ->where('teacher_user_id', $teacherUserId)
            ->whereIn('batch_id', $siblingIds)
            ->whereNull('source_important_study_material_id')
            ->orderBy('id')
            ->first();
    }

    /**
     * On teacher resignation: move / merge important study materials from the
     * resigned teacher into the remaining co-teacher for one batch+subject.
     *
     * @return int Number of source hubs processed
     */
    public function transferTeacherHubsToCoTeacher(
        int $batchId,
        int $subjectId,
        int $fromTeacherUserId,
        int $toTeacherUserId,
    ): int {
        if ($fromTeacherUserId === 0 || $toTeacherUserId === 0 || $fromTeacherUserId === $toTeacherUserId) {
            return 0;
        }

        $sources = ImportantStudyMaterial::query()
            ->where('batch_id', $batchId)
            ->where('subject_id', $subjectId)
            ->where('teacher_user_id', $fromTeacherUserId)
            ->whereNull('source_important_study_material_id')
            ->orderBy('id')
            ->get();

        if ($sources->isEmpty()) {
            ImportantStudyMaterial::query()
                ->where('batch_id', $batchId)
                ->where('subject_id', $subjectId)
                ->where('teacher_user_id', $fromTeacherUserId)
                ->orderBy('id')
                ->each(fn (ImportantStudyMaterial $row) => $this->reassignOrDropHubRow($row, $toTeacherUserId));

            return 0;
        }

        $processed = 0;
        foreach ($sources as $source) {
            $this->absorbHubIntoTeacher($source, $toTeacherUserId);
            $processed++;
        }

        ImportantStudyMaterial::query()
            ->where('batch_id', $batchId)
            ->where('subject_id', $subjectId)
            ->where('teacher_user_id', $fromTeacherUserId)
            ->orderBy('id')
            ->each(fn (ImportantStudyMaterial $leftover) => $this->reassignOrDropHubRow($leftover, $toTeacherUserId));

        return $processed;
    }

    /**
     * Merge a standalone hub (and its attachments) into the target teacher's hub
     * for the same batch+subject, allowing cross-teacher ownership transfer.
     */
    private function absorbHubIntoTeacher(ImportantStudyMaterial $source, int $toTeacherUserId): void
    {
        $source = $source->contentMaterial();
        if ($source->isMirror()) {
            $this->reassignOrDropHubRow($source, $toTeacherUserId);

            return;
        }

        $target = ImportantStudyMaterial::query()
            ->where('batch_id', $source->batch_id)
            ->where('subject_id', $source->subject_id)
            ->where('teacher_user_id', $toTeacherUserId)
            ->whereNull('source_important_study_material_id')
            ->orderBy('id')
            ->first();

        if ($target === null) {
            // Unique is per (batch, subject, teacher) — reassign ownership in place.
            $source->update(['teacher_user_id' => $toTeacherUserId]);
            $this->repointMirrorsOfAbsorbedHub($source->id, $source->id, $toTeacherUserId);

            return;
        }

        if ((int) $target->id === (int) $source->id) {
            return;
        }

        $this->mergeAttachmentsAcrossTeachers($source, $target);
        $this->repointMirrorsOfAbsorbedHub($source->id, $target->id, $toTeacherUserId);

        $source->delete();
        $this->deduplicateCanonicalAttachments($target);
    }

    /**
     * Sibling-section mirrors of an absorbed hub must follow the surviving canonical hub.
     * Never bulk-update teacher_user_id — co-teacher may already own that batch+subject slot.
     */
    private function repointMirrorsOfAbsorbedHub(int $oldCanonicalId, int $newCanonicalId, int $toTeacherUserId): void
    {
        ImportantStudyMaterial::query()
            ->where('source_important_study_material_id', $oldCanonicalId)
            ->orderBy('id')
            ->each(function (ImportantStudyMaterial $mirror) use ($newCanonicalId, $toTeacherUserId): void {
                $existing = ImportantStudyMaterial::query()
                    ->where('batch_id', $mirror->batch_id)
                    ->where('subject_id', $mirror->subject_id)
                    ->where('teacher_user_id', $toTeacherUserId)
                    ->where('id', '!=', $mirror->id)
                    ->orderBy('id')
                    ->first();

                if ($existing !== null) {
                    // Co-teacher already has a hub/mirror on this section — drop resigned mirror.
                    $existingCanonical = $existing->contentMaterial();
                    if ((int) $existingCanonical->id !== $newCanonicalId
                        && (int) ($existing->source_important_study_material_id ?? 0) !== $newCanonicalId
                        && ! $existing->hasAttachments()) {
                        $existing->update([
                            'source_important_study_material_id' => $newCanonicalId,
                            'teacher_user_id' => $toTeacherUserId,
                        ]);
                    }
                    $mirror->delete();

                    return;
                }

                $mirror->update([
                    'source_important_study_material_id' => $newCanonicalId,
                    'teacher_user_id' => $toTeacherUserId,
                ]);
            });
    }

    /** Move a single hub/mirror to the co-teacher, or delete it if the unique slot is taken. */
    private function reassignOrDropHubRow(ImportantStudyMaterial $row, int $toTeacherUserId): void
    {
        $exists = ImportantStudyMaterial::query()
            ->where('batch_id', $row->batch_id)
            ->where('subject_id', $row->subject_id)
            ->where('teacher_user_id', $toTeacherUserId)
            ->where('id', '!=', $row->id)
            ->exists();

        if ($exists) {
            $row->delete();

            return;
        }

        $row->update(['teacher_user_id' => $toTeacherUserId]);
    }

    private function mergeAttachmentsAcrossTeachers(
        ImportantStudyMaterial $standalone,
        ImportantStudyMaterial $canonical,
    ): void {
        $standalone = $standalone->contentMaterial();
        $canonical = $canonical->contentMaterial();

        if ((int) $standalone->id === (int) $canonical->id) {
            return;
        }

        $nextSort = ((int) $canonical->attachments()->max('sort_order')) + 1;
        foreach ($standalone->attachments()->orderBy('sort_order')->orderBy('id')->get() as $attachment) {
            if ($this->canonicalHasMatchingAttachment($canonical, $attachment)) {
                $this->deleteAttachment($attachment);

                continue;
            }

            $attachment->update([
                'important_study_material_id' => $canonical->id,
                'sort_order' => $nextSort++,
            ]);
        }
    }

    public function linkToBatch(ImportantStudyMaterial $source, Batch $targetBatch): ImportantStudyMaterial
    {
        $source = $source->contentMaterial();

        if (! DB::table('batch_subjects')
            ->where('batch_id', $targetBatch->id)
            ->where('subject_id', $source->subject_id)
            ->exists()) {
            throw new \InvalidArgumentException('Target section is not assigned this subject.');
        }

        $existing = ImportantStudyMaterial::query()
            ->where('batch_id', $targetBatch->id)
            ->where('subject_id', $source->subject_id)
            ->where('teacher_user_id', $source->teacher_user_id)
            ->first();

        if ($existing !== null) {
            if ($existing->isMirror()) {
                return $existing;
            }

            if (! $existing->hasAttachments()) {
                $existing->update([
                    'source_important_study_material_id' => $source->id,
                    'teacher_user_id' => $source->teacher_user_id,
                ]);

                return $existing->fresh();
            }

            $canonical = $this->pickCanonicalHub($source, $existing);
            $standalone = (int) $canonical->id === (int) $source->id ? $existing : $source;
            DB::transaction(function () use ($standalone, $canonical): void {
                $this->mergeStandaloneHubIntoCanonical($standalone, $canonical);
            });

            return $existing->fresh();
        }

        return ImportantStudyMaterial::query()->create([
            'batch_id' => $targetBatch->id,
            'subject_id' => $source->subject_id,
            'teacher_user_id' => $source->teacher_user_id,
            'source_important_study_material_id' => $source->id,
            'sort_order' => 0,
        ]);
    }

    public function linkToAllSiblings(ImportantStudyMaterial $source): int
    {
        return $this->ensureSemesterSectionLinks($source);
    }

    public function ensureSemesterSectionLinks(ImportantStudyMaterial $hub): int
    {
        $canonical = $this->resolveCanonicalHub($hub);
        $teacherUserId = (int) ($canonical->teacher_user_id ?? 0);
        if ($teacherUserId === 0) {
            $teacherUserId = (int) ($this->siblings->teacherUserIdForBatchSubject(
                (int) $canonical->batch_id,
                (int) $canonical->subject_id,
            ) ?? 0);
            if ($teacherUserId > 0) {
                $canonical->update(['teacher_user_id' => $teacherUserId]);
            }
        }

        if ($teacherUserId === 0) {
            return 0;
        }

        $linked = 0;
        foreach ($this->siblings->siblingBatches(
            $teacherUserId,
            (int) $canonical->subject_id,
            (int) $canonical->batch_id,
        ) as $batch) {
            try {
                $this->linkToBatch($canonical, $batch);
                $linked++;
            } catch (\InvalidArgumentException) {
                continue;
            }
        }

        $this->deduplicateCanonicalAttachments($canonical);

        return $linked;
    }

    /**
     * Local hub for a section/subject owned by a specific teacher.
     */
    public function resolveHubForBatchSubject(Batch $batch, int $subjectId, ?int $teacherUserId = null): ?ImportantStudyMaterial
    {
        $teacherUserId = $teacherUserId
            ?? $this->siblings->teacherUserIdForBatchSubject((int) $batch->id, $subjectId);

        if ($teacherUserId === null) {
            return null;
        }

        $hub = ImportantStudyMaterial::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subjectId)
            ->where('teacher_user_id', $teacherUserId)
            ->first();

        if ($hub !== null) {
            $this->ensureSemesterSectionLinks($hub);

            return $hub->fresh(['attachments', 'sourceMaterial.attachments', 'teacher']);
        }

        $canonical = $this->findExistingCanonicalHub((int) $batch->id, $subjectId, $teacherUserId);
        if ($canonical === null) {
            return null;
        }

        try {
            return $this->linkToBatch($canonical, $batch)
                ->fresh(['attachments', 'sourceMaterial.attachments', 'teacher']);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    /**
     * All teacher-owned hubs for a section/subject (students see every teacher's materials).
     *
     * @return \Illuminate\Support\Collection<int, ImportantStudyMaterial>
     */
    public function resolveHubsForBatchSubject(Batch $batch, int $subjectId): Collection
    {
        $teacherIds = $this->siblings->teacherUserIdsForBatchSubject((int) $batch->id, $subjectId);
        if ($teacherIds === []) {
            return ImportantStudyMaterial::query()
                ->where('batch_id', $batch->id)
                ->where('subject_id', $subjectId)
                ->with(['attachments', 'sourceMaterial.attachments', 'teacher'])
                ->orderBy('id')
                ->get()
                ->filter(fn (ImportantStudyMaterial $hub) => $hub->hasAttachments())
                ->values();
        }

        $hubs = collect();
        foreach ($teacherIds as $teacherId) {
            $hub = $this->resolveHubForBatchSubject($batch, $subjectId, $teacherId);
            if ($hub !== null && $hub->hasAttachments()) {
                $hubs->push($hub);
            }
        }

        return $hubs->values();
    }

    /**
     * Other section names in this semester that share this subject hub.
     *
     * @return Collection<int, string>
     */
    public function sharedSectionNames(ImportantStudyMaterial $hub): Collection
    {
        $canonical = $hub->contentMaterial();

        return ImportantStudyMaterial::query()
            ->where('subject_id', $canonical->subject_id)
            ->where('teacher_user_id', $canonical->teacher_user_id)
            ->where(function ($query) use ($canonical): void {
                $query->where('id', $canonical->id)
                    ->orWhere('source_important_study_material_id', $canonical->id);
            })
            ->where('batch_id', '!=', $canonical->batch_id)
            ->with('batch')
            ->get()
            ->map(fn (ImportantStudyMaterial $row) => $row->batch?->name)
            ->filter()
            ->unique()
            ->values();
    }

    public function resolveCanonicalHub(ImportantStudyMaterial $hub): ImportantStudyMaterial
    {
        $hub = $hub->contentMaterial();
        $teacherUserId = (int) ($hub->teacher_user_id ?? 0);
        if ($teacherUserId === 0) {
            $teacherUserId = (int) ($this->siblings->teacherUserIdForBatchSubject(
                (int) $hub->batch_id,
                (int) $hub->subject_id,
            ) ?? 0);
        }

        if ($teacherUserId === 0) {
            return $hub;
        }

        $batchIds = array_merge(
            [(int) $hub->batch_id],
            $this->siblings->siblingBatchIds($teacherUserId, (int) $hub->subject_id, (int) $hub->batch_id),
        );

        // Keep each teacher's materials isolated — never merge hubs across co-teachers.
        $standaloneHubs = ImportantStudyMaterial::query()
            ->where('subject_id', $hub->subject_id)
            ->where('teacher_user_id', $teacherUserId)
            ->whereIn('batch_id', $batchIds)
            ->whereNull('source_important_study_material_id')
            ->orderBy('id')
            ->get();

        if ($standaloneHubs->count() <= 1) {
            return $standaloneHubs->first() ?? $hub;
        }

        $canonical = $standaloneHubs->first();
        foreach ($standaloneHubs->skip(1) as $standalone) {
            DB::transaction(function () use ($standalone, $canonical): void {
                $this->mergeStandaloneHubIntoCanonical($standalone, $canonical);
            });
        }

        $canonical = $canonical->fresh();
        $this->deduplicateCanonicalAttachments($canonical);

        return $canonical;
    }

    public function deduplicateCanonicalAttachments(ImportantStudyMaterial $hub): void
    {
        $canonical = $hub->contentMaterial();
        $seen = [];

        foreach ($canonical->attachments()->orderBy('sort_order')->orderBy('id')->get() as $attachment) {
            $key = $this->attachmentFingerprint($attachment);
            if (isset($seen[$key])) {
                $this->deleteAttachment($attachment);

                continue;
            }

            $seen[$key] = true;
        }
    }

    private function pickCanonicalHub(
        ImportantStudyMaterial $first,
        ImportantStudyMaterial $second,
    ): ImportantStudyMaterial {
        $first = $first->contentMaterial();
        $second = $second->contentMaterial();

        return (int) $first->id <= (int) $second->id ? $first : $second;
    }

    private function mergeStandaloneHubIntoCanonical(
        ImportantStudyMaterial $standalone,
        ImportantStudyMaterial $canonical,
    ): void {
        $standalone = $standalone->contentMaterial();
        $canonical = $canonical->contentMaterial();

        if ((int) $standalone->id === (int) $canonical->id) {
            return;
        }

        if ($standalone->isMirror()) {
            return;
        }

        // Co-teachers on the same subject keep separate hubs; never rewrite ownership.
        if ((int) ($standalone->teacher_user_id ?? 0) !== (int) ($canonical->teacher_user_id ?? 0)) {
            return;
        }

        $nextSort = ((int) $canonical->attachments()->max('sort_order')) + 1;
        foreach ($standalone->attachments()->orderBy('sort_order')->orderBy('id')->get() as $attachment) {
            if ($this->canonicalHasMatchingAttachment($canonical, $attachment)) {
                $this->deleteAttachment($attachment);

                continue;
            }

            $attachment->update([
                'important_study_material_id' => $canonical->id,
                'sort_order' => $nextSort++,
            ]);
        }

        $standalone->update([
            'source_important_study_material_id' => $canonical->id,
            'teacher_user_id' => $canonical->teacher_user_id,
        ]);
    }

    private function canonicalHasMatchingAttachment(
        ImportantStudyMaterial $canonical,
        ImportantStudyMaterialAttachment $attachment,
    ): bool {
        $fingerprint = $this->attachmentFingerprint($attachment);

        foreach ($canonical->attachments()->orderBy('sort_order')->orderBy('id')->get() as $existing) {
            if ($this->attachmentFingerprint($existing) === $fingerprint) {
                return true;
            }
        }

        return false;
    }

    private function attachmentFingerprint(ImportantStudyMaterialAttachment $attachment): string
    {
        if ($attachment->isVideo()) {
            return 'video:'.strtolower(trim((string) ($attachment->youtube_video_id ?: $attachment->video_url)));
        }

        $name = strtolower(trim((string) ($attachment->original_name ?: $attachment->title ?: '')));

        return $attachment->kind.':'.$name;
    }

    private function deleteAttachment(ImportantStudyMaterialAttachment $attachment): void
    {
        if (filled($attachment->file_path)) {
            StoredPublicPath::delete($attachment->file_path);
        }

        $attachment->delete();
    }
}
