<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Models\Student;
use App\Models\Subject;
use App\Support\BatchStudentRoster;
use App\Support\LmsDate;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $isTeacher = Auth::user()?->role === 'teacher';
        $teacherBatchIds = $isTeacher
            ? DB::table('batch_subjects')->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })->pluck('batch_id')->all()
            : [];

        $batches = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->when($isTeacher, fn ($q) => $q->whereIn('id', $teacherBatchIds))
            ->with(['academicLevel', 'academicYear', 'subjects'])
            ->orderForPicker()
            ->get();

        $subjectsByBatch = $this->subjectsByBatch($batches, $isTeacher);

        $editSessionId = $request->integer('edit_session_id');
        $classLoaded = $request->filled('batch_id') || $editSessionId > 0;
        $batchId = $request->filled('batch_id') ? $request->integer('batch_id') : null;
        $sessionOn = $request->input('session_on', now()->toDateString());
        $subjectId = $request->filled('subject_id') ? $request->integer('subject_id') : null;
        $sessionNumber = $this->resolvedSessionNumber($request);

        $students = collect();
        $batch = null;
        $subjects = collect();
        $rollNos = [];
        $sessionStatuses = [];
        $editingSession = null;

        if ($classLoaded && $batchId) {
            $batch = Batch::query()->where('institute_id', $instituteId)->with('subjects')->find($batchId);
            if ($batch) {
                if ($isTeacher && ! $batches->pluck('id')->contains($batch->id)) {
                    $batch = null;
                }
            }
            if ($batch) {
                $subjects = $isTeacher
                    ? $batch->subjects->filter(fn ($s) => (int) ($s->pivot->teacher_user_id ?? 0) === (int) Auth::id() || (int) ($s->pivot->teacher_2_user_id ?? 0) === (int) Auth::id())->values()
                    : $batch->subjects;
                if ($subjectId && ! $subjects->pluck('id')->contains($subjectId)) {
                    $subjectId = null;
                }
                [$students, $rollNos] = $this->batchRosterStudentsAndRolls($batch, $sessionOn);
            }
        }

        if ($editSessionId > 0) {
            $candidate = AttendanceSession::query()
                ->with(['entries', 'batch.subjects', 'subject'])
                ->findOrFail($editSessionId);
            $this->assertCanAccessSession($candidate, $isTeacher, $instituteId);

            $editingSession = $candidate;
            $batch = $candidate->batch;
            $batchId = $batch->id;
            $sessionOn = $candidate->session_on->toDateString();
            $subjectId = $candidate->subject_id ? (int) $candidate->subject_id : null;
            $sessionNumber = (int) ($candidate->session_number ?? 1);
            $subjects = $isTeacher
                ? $batch->subjects->filter(fn ($s) => (int) ($s->pivot->teacher_user_id ?? 0) === (int) Auth::id() || (int) ($s->pivot->teacher_2_user_id ?? 0) === (int) Auth::id())->values()
                : $batch->subjects;

            [$students, $rollNos] = $this->batchRosterStudentsAndRolls($batch, $sessionOn);
            $sessionStatuses = $candidate->entries
                ->mapWithKeys(fn ($entry) => [(int) $entry->student_id => (string) $entry->status])
                ->all();
        }

        $attendanceAlreadyMarked = false;

        if ($editSessionId === 0 && $batch !== null) {
            $resolvedSubjectId = $subjectId !== null ? (int) $subjectId : null;
            $shouldResolveExisting = $isTeacher ? $resolvedSubjectId !== null : true;

            if ($shouldResolveExisting) {
                $existingForDay = AttendanceSession::forBatchSubjectOnDate(
                    (int) $batch->id,
                    $resolvedSubjectId,
                    $sessionOn,
                    $sessionNumber,
                    null,
                    $this->attendanceOwnerId($isTeacher),
                );

                if ($existingForDay !== null) {
                    $existingForDay->load(['entries', 'subject']);
                    $editingSession = $existingForDay;
                    $sessionStatuses = $existingForDay->entries
                        ->mapWithKeys(fn ($entry) => [(int) $entry->student_id => (string) $entry->status])
                        ->all();
                    $attendanceAlreadyMarked = true;
                }
            }
        }

        $recentSessions = AttendanceSession::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $instituteId))
            ->when($isTeacher, fn ($q) => $q->where('created_by_user_id', (int) Auth::id()))
            ->with(['batch', 'subject'])
            ->withCount('entries')
            ->orderByDesc('session_on')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $sessionSourceForShift = null;
        $siblingSubjectsForShift = collect();

        if ($batch && $subjectId && $students->isNotEmpty()) {
            $sessionSourceForShift = $editingSession
                ?? AttendanceSession::query()
                    ->where('batch_id', $batch->id)
                    ->where('subject_id', $subjectId)
                    ->whereDate('session_on', Carbon::parse($sessionOn)->toDateString())
                    ->where('session_number', $sessionNumber)
                    ->when($isTeacher, fn ($q) => $q->where('created_by_user_id', (int) Auth::id()))
                    ->with(['entries', 'subject'])
                    ->orderByDesc('id')
                    ->first();

            if ($sessionSourceForShift && $isTeacher) {
                $siblingSubjectsForShift = $subjects->filter(fn ($s) => (int) $s->id !== (int) $subjectId)->values();
            } elseif ($sessionSourceForShift && ! $isTeacher) {
                $siblingSubjectsForShift = $batch->subjects->filter(fn ($s) => (int) $s->id !== (int) $subjectId)->values();
            }
        }

        return view('lms.attendance.index', [
            'isTeacher' => $isTeacher,
            'classLoaded' => $classLoaded,
            'batches' => $batches,
            'batch' => $batch,
            'batchId' => $batchId,
            'sessionOn' => $sessionOn,
            'subjectId' => $subjectId,
            'sessionNumber' => $sessionNumber,
            'sessionNumberOptions' => AttendanceSession::sessionNumberOptions(),
            'students' => $students,
            'rollNos' => $rollNos,
            'subjects' => $subjects,
            'subjectsByBatch' => $subjectsByBatch,
            'recentSessions' => $recentSessions,
            'statusLabels' => AttendanceEntry::statusLabels(),
            'editingSession' => $editingSession,
            'sessionStatuses' => $sessionStatuses,
            'sessionSourceForShift' => $sessionSourceForShift,
            'siblingSubjectsForShift' => $siblingSubjectsForShift,
            'attendanceAlreadyMarked' => $attendanceAlreadyMarked,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $isTeacher = Auth::user()?->role === 'teacher';

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'session_on' => ['required', 'date'],
            'session_number' => ['nullable', 'integer', 'min:1', 'max:'.AttendanceSession::MAX_SESSION_NUMBER],
            'subject_id' => [$isTeacher ? 'required' : 'nullable', 'integer', 'exists:subjects,id'],
            'status' => ['required', 'array'],
            'status.*' => ['required', 'string', 'in:P,A,L'],
        ]);

        $batch = Batch::query()->where('institute_id', $instituteId)->findOrFail($validated['batch_id']);
        if ($isTeacher) {
            abort_unless(
                DB::table('batch_subjects')
                    ->where('batch_id', $batch->id)
                    ->where('subject_id', (int) $validated['subject_id'])
                    ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
                    ->exists(),
                403
            );
        }

        $subjectId = $this->resolvedSubjectId($validated, $isTeacher);
        $sessionNumber = $this->resolvedSessionNumber($request, $validated);
        $ownerId = $this->attendanceOwnerId($isTeacher);
        $duplicate = AttendanceSession::forBatchSubjectOnDate(
            (int) $batch->id,
            $subjectId,
            $validated['session_on'],
            $sessionNumber,
            null,
            $ownerId,
        );

        if ($duplicate !== null) {
            return back()
                ->withInput()
                ->withErrors([
                    'attendance' => $this->duplicateAttendanceMessage($batch, $subjectId, $validated['session_on'], $sessionNumber),
                ]);
        }

        $allowedIds = BatchStudentRoster::attendanceEnrollments($batch, $validated['session_on'])
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($allowedIds === []) {
            return back()
                ->withInput()
                ->withErrors([
                    'attendance' => $batch->semester_starts_on !== null && ! $batch->semesterHasStarted($validated['session_on'])
                        ? 'This section’s semester has not started yet (starts '.$batch->semester_starts_on->format('d M Y').'). Students cannot be marked until then.'
                        : 'No active students are available for attendance in this section.',
                ]);
        }

        DB::transaction(function () use ($validated, $batch, $allowedIds, $subjectId, $sessionNumber, $ownerId): void {
            $session = AttendanceSession::query()->create([
                'batch_id' => $batch->id,
                'subject_id' => $subjectId,
                'session_on' => $validated['session_on'],
                'session_number' => $sessionNumber,
                'created_by_user_id' => $ownerId,
                'notes' => null,
            ]);

            foreach ($validated['status'] as $studentId => $status) {
                $studentId = (int) $studentId;
                if (! in_array($studentId, $allowedIds, true)) {
                    continue;
                }
                AttendanceEntry::query()->create([
                    'attendance_session_id' => $session->id,
                    'student_id' => $studentId,
                    'status' => $status,
                ]);
            }
        });

        return redirect(staff_route('attendance.index', [
            'batch_id' => $batch->id,
            'session_on' => $validated['session_on'],
            'subject_id' => $validated['subject_id'] ?? null,
            'session_number' => $sessionNumber,
        ]))
            ->with('status', 'Attendance saved for this session.');
    }

    /** Copy attendance marks from one subject session to another in the same class (teacher must teach both subjects). */
    public function shiftToSubject(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $isTeacher = Auth::user()?->role === 'teacher';

        $validated = $request->validate([
            'source_session_id' => ['required', 'integer', 'exists:attendance_sessions,id'],
            'target_subject_id' => ['required', 'integer', 'exists:subjects,id'],
        ]);

        $source = AttendanceSession::query()
            ->with(['entries', 'batch'])
            ->findOrFail($validated['source_session_id']);

        $source->loadMissing(['batch.subjects', 'subject']);
        $this->assertCanAccessSession($source, $isTeacher, $instituteId);

        if ($source->entries->isEmpty()) {
            return back()->withErrors([
                'shift' => 'There is nothing to copy until you save attendance for this session first.',
            ]);
        }
        if ($source->subject_id === null) {
            return back()->withErrors([
                'shift' => 'Attendance must be tied to a subject before it can be copied to another subject.',
            ]);
        }

        $targetSubjectId = (int) $validated['target_subject_id'];
        if ((int) $source->subject_id === $targetSubjectId) {
            return back()->withErrors(['target_subject_id' => 'Pick a different subject than the session you are copying from.']);
        }

        $batch = $source->batch;
        abort_unless($batch !== null && (int) $batch->institute_id === $instituteId, 404);

        $targetInBatch = DB::table('batch_subjects')
            ->where('batch_id', $batch->id)
            ->where('subject_id', $targetSubjectId)
            ->exists();
        if (! $targetInBatch) {
            return back()->withErrors([
                'shift' => 'The chosen subject does not belong to this class section.',
            ]);
        }

        if ($isTeacher) {
            $teachesTarget = DB::table('batch_subjects')
                ->where('batch_id', $batch->id)
                ->where('subject_id', $targetSubjectId)
                ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
                ->exists();
            if (! $teachesTarget) {
                abort(403, 'You are not assigned to teach the target subject in this section.');
            }
        }

        $targetSubject = Subject::query()->where('institute_id', $instituteId)->findOrFail($targetSubjectId);

        DB::transaction(function () use ($source, $batch, $targetSubjectId): void {
            $ownerId = (int) ($source->created_by_user_id ?: Auth::id() ?: 0);
            $targetSession = AttendanceSession::query()
                ->where('batch_id', $batch->id)
                ->where('subject_id', $targetSubjectId)
                ->whereDate('session_on', $source->session_on->toDateString())
                ->where('session_number', (int) ($source->session_number ?? 1))
                ->where('created_by_user_id', $ownerId)
                ->orderByDesc('id')
                ->first();

            if ($targetSession === null) {
                $targetSession = AttendanceSession::query()->create([
                    'batch_id' => $batch->id,
                    'subject_id' => $targetSubjectId,
                    'session_on' => $source->session_on,
                    'session_number' => (int) ($source->session_number ?? 1),
                    'created_by_user_id' => $ownerId,
                    'notes' => $source->notes,
                ]);
            } else {
                $targetSession->update(['notes' => $source->notes]);
            }

            AttendanceEntry::query()->where('attendance_session_id', $targetSession->id)->delete();

            foreach ($source->entries as $entry) {
                AttendanceEntry::query()->create([
                    'attendance_session_id' => $targetSession->id,
                    'student_id' => $entry->student_id,
                    'status' => $entry->status,
                ]);
            }
        });

        return redirect(staff_route('attendance.index', [
            'batch_id' => $batch->id,
            'session_on' => $source->session_on->toDateString(),
            'subject_id' => $targetSubjectId,
            'session_number' => (int) ($source->session_number ?? 1),
        ]))
            ->with(
                'status',
                'Marks copied within '.$batch->displayLabel().' only: from the source subject to '.$targetSubject->name.' on '.LmsDate::format($source->session_on).'. Open the roster to review or edit.'
            );
    }

    public function update(Request $request, AttendanceSession $attendanceSession): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;
        $isTeacher = Auth::user()?->role === 'teacher';
        $this->assertCanAccessSession($attendanceSession->load('batch.subjects'), $isTeacher, $instituteId);

        $validated = $request->validate([
            'session_on' => ['required', 'date'],
            'session_number' => ['nullable', 'integer', 'min:1', 'max:'.AttendanceSession::MAX_SESSION_NUMBER],
            'subject_id' => [$isTeacher ? 'required' : 'nullable', 'integer', 'exists:subjects,id'],
            'status' => ['required', 'array'],
            'status.*' => ['required', 'string', 'in:P,A,L'],
        ]);

        if ($isTeacher) {
            abort_unless(
                DB::table('batch_subjects')
                    ->where('batch_id', $attendanceSession->batch_id)
                    ->where('subject_id', (int) $validated['subject_id'])
                    ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
                    ->exists(),
                403
            );
        } elseif (! empty($validated['subject_id'])) {
            Subject::query()->findOrFail((int) $validated['subject_id']);
        }

        $subjectId = $this->resolvedSubjectId($validated, $isTeacher);
        $sessionNumber = $this->resolvedSessionNumber($request, $validated);
        $ownerId = $isTeacher
            ? (int) ($attendanceSession->created_by_user_id ?: Auth::id())
            : (int) ($attendanceSession->created_by_user_id ?: 0);
        $duplicate = AttendanceSession::forBatchSubjectOnDate(
            (int) $attendanceSession->batch_id,
            $subjectId,
            $validated['session_on'],
            $sessionNumber,
            (int) $attendanceSession->id,
            $ownerId,
        );

        if ($duplicate !== null) {
            return back()
                ->withInput()
                ->withErrors([
                    'attendance' => $this->duplicateAttendanceMessage(
                        $attendanceSession->batch,
                        $subjectId,
                        $validated['session_on'],
                        $sessionNumber,
                    ),
                ]);
        }

        $allowedIds = BatchStudentRoster::attendanceEnrollments($attendanceSession->batch, $validated['session_on'])
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($allowedIds === []) {
            $batch = $attendanceSession->batch;
            return back()
                ->withInput()
                ->withErrors([
                    'attendance' => $batch->semester_starts_on !== null && ! $batch->semesterHasStarted($validated['session_on'])
                        ? 'This section’s semester has not started yet (starts '.$batch->semester_starts_on->format('d M Y').'). Students cannot be marked until then.'
                        : 'No active students are available for attendance in this section.',
                ]);
        }

        DB::transaction(function () use ($attendanceSession, $validated, $allowedIds, $subjectId, $sessionNumber): void {
            $attendanceSession->update([
                'session_on' => $validated['session_on'],
                'subject_id' => $subjectId,
                'session_number' => $sessionNumber,
            ]);

            AttendanceEntry::query()
                ->where('attendance_session_id', $attendanceSession->id)
                ->whereNotIn('student_id', $allowedIds)
                ->delete();

            foreach ($validated['status'] as $studentId => $status) {
                $studentId = (int) $studentId;
                if (! in_array($studentId, $allowedIds, true)) {
                    continue;
                }
                AttendanceEntry::query()->updateOrCreate(
                    [
                        'attendance_session_id' => $attendanceSession->id,
                        'student_id' => $studentId,
                    ],
                    ['status' => $status]
                );
            }
        });

        return redirect(staff_route('attendance.index', [
            'batch_id' => $attendanceSession->batch_id,
            'session_on' => $validated['session_on'],
            'subject_id' => $validated['subject_id'] ?? null,
            'session_number' => $sessionNumber,
        ]))
            ->with('status', 'Attendance session updated.');
    }

    /**
     * @return array{0: Collection<int, Student>, 1: array<int, string>}
     */
    private function batchRosterStudentsAndRolls(Batch $batch, ?string $asOf = null): array
    {
        return BatchStudentRoster::studentsAndRolls($batch, $asOf);
    }

    /**
     * @param  Collection<int, Batch>  $batches
     * @return array<int, list<array{id: int, name: string}>>
     */
    private function subjectsByBatch($batches, bool $isTeacher): array
    {
        $rows = [];
        foreach ($batches as $batch) {
            $subjects = $isTeacher
                ? $batch->subjects->filter(fn ($s) => (int) ($s->pivot->teacher_user_id ?? 0) === (int) Auth::id() || (int) ($s->pivot->teacher_2_user_id ?? 0) === (int) Auth::id())->values()
                : $batch->subjects;
            $rows[(int) $batch->id] = $subjects
                ->map(fn (Subject $subject) => ['id' => (int) $subject->id, 'name' => (string) $subject->name])
                ->values()
                ->all();
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolvedSubjectId(array $validated, bool $isTeacher): ?int
    {
        if ($isTeacher) {
            return (int) $validated['subject_id'];
        }

        return isset($validated['subject_id']) && $validated['subject_id'] !== null && $validated['subject_id'] !== ''
            ? (int) $validated['subject_id']
            : null;
    }

    private function duplicateAttendanceMessage(Batch $batch, ?int $subjectId, string $sessionOn, int $sessionNumber = 1): string
    {
        $subjectLabel = $subjectId !== null
            ? (Subject::query()->find($subjectId)?->name ?? 'this subject')
            : 'this class section';

        $sessionLabel = AttendanceSession::sessionNumberOptions()[$sessionNumber] ?? 'this class session';

        return sprintf(
            'Attendance for %s in %s is already marked on %s (%s). Only one entry is allowed per class session on the same day.',
            $subjectLabel,
            $batch->displayLabel(),
            LmsDate::format($sessionOn),
            strtolower($sessionLabel),
        );
    }

    /**
     * @param  array<string, mixed>|null  $validated
     */
    private function resolvedSessionNumber(Request $request, ?array $validated = null): int
    {
        $raw = $validated['session_number'] ?? $request->input('session_number', 1);
        $number = (int) $raw;

        return max(1, min(AttendanceSession::MAX_SESSION_NUMBER, $number));
    }

    private function assertCanAccessSession(AttendanceSession $session, bool $isTeacher, int $instituteId): void
    {
        abort_unless((int) optional($session->batch)->institute_id === $instituteId, 404);
        if (! $isTeacher) {
            return;
        }

        $subjectId = $session->subject_id ? (int) $session->subject_id : null;
        if ($subjectId === null) {
            abort(403);
        }

        $teacherId = (int) Auth::id();
        $ownerId = (int) ($session->created_by_user_id ?? 0);
        abort_unless($ownerId === 0 || $ownerId === $teacherId, 403);

        abort_unless(
            DB::table('batch_subjects')
                ->where('batch_id', $session->batch_id)
                ->where('subject_id', $subjectId)
                ->where(function ($q) use ($teacherId): void {
                    $q->where('teacher_user_id', $teacherId)->orWhere('teacher_2_user_id', $teacherId);
                })
                ->exists(),
            403
        );
    }

    private function attendanceOwnerId(bool $isTeacher): int
    {
        return $isTeacher ? (int) Auth::id() : (int) (Auth::id() ?? 0);
    }
}
