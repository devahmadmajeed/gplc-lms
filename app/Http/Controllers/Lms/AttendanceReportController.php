<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Services\AttendanceDaySummaryService;
use App\Support\BatchStudentRoster;
use App\Support\StudentRoll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceReportController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(Request $request): View
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $summaryService = app(AttendanceDaySummaryService::class);
        $dateFilter = $summaryService->resolveDateFilter(
            $request->input('preset'),
            $request->input('date'),
            $request->input('from'),
            $request->input('to'),
        );
        $isRange = $dateFilter['from'] !== $dateFilter['to'];
        $sectionRows = $isRange
            ? $summaryService->activeBatchSummariesForRange($instituteId, $dateFilter['from'], $dateFilter['to'])
            : array_map(
                fn (array $row): array => $row,
                $summaryService->activeBatchSummaries($instituteId, $dateFilter['from']),
            );

        $isTeacher = Auth::user()?->role === 'teacher';
        $teacherBatchIds = $isTeacher
            ? DB::table('batch_subjects')
                ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
                ->pluck('batch_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        $batches = Batch::forDropdown(
            $instituteId,
            $isTeacher ? static fn ($query) => $query->whereIn('id', $teacherBatchIds) : null,
        );

        if ($isTeacher) {
            $sectionRows = array_values(array_filter(
                $sectionRows,
                fn (array $row): bool => in_array((int) $row['batch']->id, $teacherBatchIds, true),
            ));
        }

        $batchId = $request->filled('batch_id') ? $request->integer('batch_id') : null;
        if ($batchId !== null) {
            $sectionRows = array_values(array_filter(
                $sectionRows,
                fn (array $row): bool => (int) $row['batch']->id === $batchId,
            ));
        }

        $sessions = AttendanceSession::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $this->defaultInstitute()->id))
            ->whereDate('session_on', '>=', $dateFilter['from'])
            ->whereDate('session_on', '<=', $dateFilter['to'])
            ->when($batchId !== null, fn ($q) => $q->where('batch_id', $batchId))
            ->when($isTeacher, function ($q): void {
                $q->whereExists(function ($sub): void {
                    $sub->select(DB::raw(1))
                        ->from('batch_subjects')
                        ->whereColumn('batch_subjects.batch_id', 'attendance_sessions.batch_id')
                        ->whereColumn('batch_subjects.subject_id', 'attendance_sessions.subject_id')
                        ->where(function ($q): void { $id = (int) Auth::id(); $q->where('batch_subjects.teacher_user_id', $id)->orWhere('batch_subjects.teacher_2_user_id', $id); });
                });
            })
            ->with(['batch.academicLevel', 'subject'])
            ->withCount('entries')
            ->orderByDesc('session_on')
            ->paginate(30)
            ->withQueryString();

        $hasCustomRange = $request->filled('from') && $request->filled('to');

        $studentRows = [];
        $studentRowsBatch = null;
        if ($batchId !== null && ! $isRange) {
            $studentRowsBatch = $batches->firstWhere('id', $batchId);
            if ($studentRowsBatch !== null) {
                $studentRows = $summaryService->studentAttendanceRowsForBatch(
                    $studentRowsBatch,
                    $dateFilter['from'],
                );
            }
        }

        return view('lms.attendance.report', [
            'sessions' => $sessions,
            'sectionRows' => $sectionRows,
            'studentRows' => $studentRows,
            'studentRowsBatch' => $studentRowsBatch,
            'batches' => $batches,
            'batchId' => $batchId,
            'dateFilter' => $dateFilter,
            'isRange' => $isRange,
            'selectedPreset' => $request->input('preset'),
            'selectedFrom' => $hasCustomRange ? $dateFilter['from'] : ($request->input('from') ?? ''),
            'selectedTo' => $hasCustomRange ? $dateFilter['to'] : ($request->input('to') ?? ''),
            'selectedDate' => $dateFilter['from'],
            'activePreset' => $hasCustomRange
                ? null
                : ($request->filled('preset')
                    ? (string) $request->input('preset')
                    : ($request->filled('date') ? null : 'today')),
        ]);
    }

    public function show(AttendanceSession $attendanceSession): View
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $isTeacher = Auth::user()?->role === 'teacher';

        $attendanceSession->load([
            'batch.academicLevel',
            'batch.academicYear',
            'subject',
            'entries',
        ]);

        $this->assertCanAccessSession($attendanceSession, $isTeacher, $instituteId);

        $batch = $attendanceSession->batch;
        abort_unless($batch !== null, 404);

        $statusByStudent = $attendanceSession->entries
            ->mapWithKeys(fn (AttendanceEntry $entry): array => [
                (int) $entry->student_id => (string) $entry->status,
            ]);
        $statusLabels = AttendanceEntry::statusLabels();

        $rows = [];
        foreach (BatchStudentRoster::attendanceEnrollments($batch, $attendanceSession->session_on) as $enrollment) {
            $student = $enrollment->student;
            if ($student === null) {
                continue;
            }

            $studentId = (int) $student->id;
            $status = $statusByStudent->get($studentId);

            $rows[] = [
                'roll' => StudentRoll::display((string) $enrollment->roll_no) ?: '—',
                'name' => (string) $student->full_name,
                'status' => is_string($status) ? $status : null,
                'marked_display' => is_string($status)
                    ? $status.' — '.($statusLabels[$status] ?? $status)
                    : 'Not marked',
            ];
        }

        return view('lms.attendance.session-show', [
            'session' => $attendanceSession,
            'batch' => $batch,
            'rows' => $rows,
        ]);
    }

    public function destroy(AttendanceSession $attendanceSession): RedirectResponse
    {
        abort_unless(Auth::user()?->role === 'admin', 403);

        $attendanceSession->loadMissing('batch');
        abort_unless(
            (int) optional($attendanceSession->batch)->institute_id === (int) $this->defaultInstitute()->id,
            404
        );

        $attendanceSession->delete();

        return redirect(staff_route('attendance.report'))
            ->with('status', 'Attendance session deleted.');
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

        abort_unless(
            DB::table('batch_subjects')
                ->where('batch_id', $session->batch_id)
                ->where('subject_id', $subjectId)
                ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
                ->exists(),
            403
        );
    }
}
