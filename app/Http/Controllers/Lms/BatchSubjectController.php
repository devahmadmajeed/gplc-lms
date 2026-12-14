<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Batch;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BatchSubjectController extends Controller
{
    use ResolvesDefaultInstitute;

    public function store(Request $request, Batch $batch): RedirectResponse
    {
        $this->assertSameInstitute($batch);

        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'teacher_2_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'teacher_name' => ['nullable', 'string', 'max:128'],
        ]);

        $subject = Subject::query()->findOrFail($validated['subject_id']);
        abort_unless((int) $subject->institute_id === (int) $batch->institute_id, 404);

        if ($batch->subjects()->where('subjects.id', $subject->id)->exists()) {
            return redirect()
                ->route('batches.edit', $batch)
                ->withErrors(['subject_id' => 'That subject is already on this batch.']);
        }

        [$teacherUserId, $teacher2UserId, $teacherName] = $this->resolvedTeachers($validated);

        $batch->subjects()->attach($subject->id, [
            'teacher_name' => $teacherName,
            'teacher_user_id' => $teacherUserId,
            'teacher_2_user_id' => $teacher2UserId,
        ]);

        return redirect()->route('batches.edit', $batch)->with('status', 'Subject added to batch.');
    }

    public function update(Request $request, Batch $batch, Subject $subject): RedirectResponse
    {
        $this->assertSameInstitute($batch);
        abort_unless((int) $subject->institute_id === (int) $batch->institute_id, 404);

        if (! $batch->subjects()->where('subjects.id', $subject->id)->exists()) {
            return redirect()
                ->route('batches.edit', $batch)
                ->withErrors(['subject_id' => 'That subject is not on this batch.']);
        }

        $validated = $request->validate([
            'teacher_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'teacher_2_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'teacher_name' => ['nullable', 'string', 'max:128'],
        ]);

        [$teacherUserId, $teacher2UserId, $teacherName] = $this->resolvedTeachers($validated);

        $batch->subjects()->updateExistingPivot($subject->id, [
            'teacher_user_id' => $teacherUserId,
            'teacher_2_user_id' => $teacher2UserId,
            'teacher_name' => $teacherName,
        ]);

        return redirect()->route('batches.edit', $batch)->with('status', 'Subject teacher assignment updated.');
    }

    public function destroy(Batch $batch, Subject $subject): RedirectResponse
    {
        $this->assertSameInstitute($batch);
        abort_unless((int) $subject->institute_id === (int) $batch->institute_id, 404);

        $batch->subjects()->detach($subject->id);

        return redirect()->route('batches.edit', $batch)->with('status', 'Subject removed from batch.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: ?int, 1: ?int, 2: ?string}
     */
    private function resolvedTeachers(array $validated): array
    {
        $teacherUserId = isset($validated['teacher_user_id']) && $validated['teacher_user_id'] !== ''
            ? (int) $validated['teacher_user_id']
            : null;
        $teacher2UserId = isset($validated['teacher_2_user_id']) && $validated['teacher_2_user_id'] !== ''
            ? (int) $validated['teacher_2_user_id']
            : null;

        if ($teacherUserId !== null && ! $this->isTeacherUserId($teacherUserId)) {
            throw ValidationException::withMessages([
                'teacher_user_id' => 'Selected account must be a teacher.',
            ]);
        }
        if ($teacher2UserId !== null && ! $this->isTeacherUserId($teacher2UserId)) {
            throw ValidationException::withMessages([
                'teacher_2_user_id' => 'Selected account must be a teacher.',
            ]);
        }
        if ($teacherUserId !== null && $teacher2UserId !== null && $teacherUserId === $teacher2UserId) {
            throw ValidationException::withMessages([
                'teacher_2_user_id' => 'Teacher 1 and Teacher 2 must be different people.',
            ]);
        }

        $teacherName = $validated['teacher_name'] ?? null;
        if ($teacherUserId !== null && ($teacherName === null || trim((string) $teacherName) === '')) {
            $teacherName = User::query()->find($teacherUserId)?->name;
        }

        return [$teacherUserId, $teacher2UserId, $teacherName];
    }

    private function assertSameInstitute(Batch $batch): void
    {
        abort_unless(
            (int) $batch->institute_id === (int) $this->defaultInstitute()->id,
            404
        );
    }

    private function isTeacherUserId(int $userId): bool
    {
        return User::query()->where('id', $userId)->where('role', 'teacher')->exists();
    }
}
