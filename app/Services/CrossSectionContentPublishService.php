<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Batch;
use App\Models\Quiz;
use App\Support\StoredPublicPath;
use Illuminate\Support\Collection;

/**
 * Publishes assignments and quizzes to sibling sections (one row per section).
 */
final class CrossSectionContentPublishService
{
    public function __construct(
        private TeacherSiblingBatchService $siblings,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function publishAssignment(array $validated, int $teacherUserId, bool $share): Assignment
    {
        if ($teacherUserId > 0) {
            $validated['created_by_user_id'] = $teacherUserId;
        }

        $assignment = Assignment::query()->create($validated);
        $this->duplicateAssignmentToSiblings($assignment, $validated, $teacherUserId, $share);

        return $assignment;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function publishQuiz(array $validated, int $teacherUserId, bool $share): Quiz
    {
        if ($teacherUserId > 0) {
            $validated['created_by_user_id'] = $teacherUserId;
        }

        $quiz = Quiz::query()->create($validated);
        $this->duplicateQuizToSiblings($quiz, $validated, $teacherUserId, $share);

        return $quiz;
    }

    /**
     * Sibling sections where this quiz is not assigned yet.
     *
     * @return Collection<int, Batch>
     */
    public function quizAssignTargets(Quiz $quiz, ?int $teacherUserId = null): Collection
    {
        if ($quiz->student_id !== null || $quiz->subject_id === null) {
            return collect();
        }

        if (! $this->isPrimarySectionQuiz($quiz)) {
            return collect();
        }

        $teacherUserId ??= (int) ($this->siblings->teacherUserIdForBatchSubject(
            (int) $quiz->batch_id,
            (int) $quiz->subject_id,
        ) ?? 0);

        if ($teacherUserId === 0) {
            return collect();
        }

        return $this->siblings
            ->siblingBatches($teacherUserId, (int) $quiz->subject_id, (int) $quiz->batch_id)
            ->filter(fn (Batch $batch) => (int) $batch->id !== (int) $quiz->batch_id)
            ->filter(fn (Batch $batch) => ! $this->quizExistsInBatch($quiz, (int) $batch->id))
            ->values();
    }

    public function assignQuizToBatch(Quiz $source, Batch $targetBatch, ?int $teacherUserId = null): Quiz
    {
        if ($source->student_id !== null) {
            throw new \InvalidArgumentException('Individual student quizzes cannot be assigned to another section.');
        }

        if ($source->subject_id === null) {
            throw new \InvalidArgumentException('Assign a subject to this quiz before sharing it with another section.');
        }

        $teacherUserId ??= (int) ($this->siblings->teacherUserIdForBatchSubject(
            (int) $source->batch_id,
            (int) $source->subject_id,
        ) ?? 0);

        $allowed = $this->quizAssignTargets($source, $teacherUserId)
            ->contains(fn (Batch $batch) => (int) $batch->id === (int) $targetBatch->id);

        if (! $allowed) {
            throw new \InvalidArgumentException('That section is not available for this quiz.');
        }

        $payload = $this->quizPayloadFromModel($source);
        $payload['batch_id'] = $targetBatch->id;
        $payload['student_id'] = null;

        if (filled($payload['pdf_path'] ?? null)) {
            $payload['pdf_path'] = StoredPublicPath::duplicate((string) $payload['pdf_path'], 'quizzes/pdf');
        }

        return Quiz::query()->create($payload);
    }

    public function quizExistsInBatch(Quiz $source, int $batchId): bool
    {
        if ((int) $source->batch_id === $batchId) {
            return true;
        }

        if ($source->subject_id === null) {
            return false;
        }

        $query = Quiz::query()
            ->where('batch_id', $batchId)
            ->where('subject_id', $source->subject_id)
            ->where('title', $source->title);

        $this->applyMatchingSchedule($query, $source);

        return $query->exists();
    }

    /** Only the first matching quiz row may offer cross-section assign actions. */
    public function isPrimarySectionQuiz(Quiz $quiz): bool
    {
        if ($quiz->subject_id === null) {
            return true;
        }

        $primaryId = $this->matchingQuizQuery($quiz)->min('id');

        return $primaryId !== null && (int) $primaryId === (int) $quiz->id;
    }

    private function matchingQuizQuery(Quiz $quiz)
    {
        $query = Quiz::query()
            ->where('subject_id', $quiz->subject_id)
            ->where('title', $quiz->title);

        $this->applyMatchingSchedule($query, $quiz);

        return $query;
    }

    private function applyMatchingSchedule($query, Quiz $quiz): void
    {
        if ($quiz->scheduled_at === null) {
            $query->whereNull('scheduled_at');

            return;
        }

        $scheduled = $quiz->scheduled_at->copy()->startOfMinute();

        $query->where('scheduled_at', '>=', $scheduled)
            ->where('scheduled_at', '<', $scheduled->copy()->addMinute());
    }

    /** @return array<string, mixed> */
    private function quizPayloadFromModel(Quiz $quiz): array
    {
        return [
            'batch_id' => $quiz->batch_id,
            'subject_id' => $quiz->subject_id,
            'student_id' => $quiz->student_id,
            'title' => $quiz->title,
            'scheduled_at' => $quiz->scheduled_at,
            'instructions' => $quiz->instructions,
            'resource_mode' => $quiz->resource_mode ?? Quiz::RESOURCE_FILE,
            'link_url' => $quiz->link_url,
            'pdf_path' => $quiz->pdf_path,
            'grading_scheme' => $quiz->grading_scheme,
            'max_marks' => $quiz->max_marks,
            'allow_late_submission' => (bool) $quiz->allow_late_submission,
            'late_due_at' => $quiz->late_due_at,
            'submissions_closed' => (bool) $quiz->submissions_closed,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function duplicateAssignmentToSiblings(
        Assignment $primary,
        array $validated,
        int $teacherUserId,
        bool $share,
    ): void {
        if (! $share || ! empty($validated['student_id'])) {
            return;
        }

        $subjectId = (int) ($validated['subject_id'] ?? 0);
        if ($subjectId === 0) {
            return;
        }

        foreach ($this->targetBatches($teacherUserId, $subjectId, (int) $validated['batch_id']) as $batch) {
            $copy = $validated;
            $copy['batch_id'] = $batch->id;
            $copy['student_id'] = null;
            if (filled($copy['pdf_path'] ?? null)) {
                $copy['pdf_path'] = StoredPublicPath::duplicate((string) $copy['pdf_path'], 'assignments/pdf');
            }
            Assignment::query()->create($copy);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function duplicateQuizToSiblings(
        Quiz $primary,
        array $validated,
        int $teacherUserId,
        bool $share,
    ): void {
        if (! $share || ! empty($validated['student_id'])) {
            return;
        }

        $subjectId = (int) ($validated['subject_id'] ?? 0);
        if ($subjectId === 0) {
            return;
        }

        foreach ($this->targetBatches($teacherUserId, $subjectId, (int) $validated['batch_id']) as $batch) {
            $copy = $validated;
            $copy['batch_id'] = $batch->id;
            $copy['student_id'] = null;
            if (filled($copy['pdf_path'] ?? null)) {
                $copy['pdf_path'] = StoredPublicPath::duplicate((string) $copy['pdf_path'], 'quizzes/pdf');
            }
            Quiz::query()->create($copy);
        }
    }

    /** @return iterable<int, Batch> */
    private function targetBatches(int $teacherUserId, int $subjectId, int $excludeBatchId): iterable
    {
        if ($teacherUserId === 0) {
            return [];
        }

        return $this->siblings->siblingBatches($teacherUserId, $subjectId, $excludeBatchId);
    }
}
