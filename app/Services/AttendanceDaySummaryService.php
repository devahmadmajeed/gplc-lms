<?php

namespace App\Services;

use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Support\BatchStudentRoster;
use App\Support\LmsDate;
use App\Support\StudentRoll;
use Carbon\Carbon;
use Illuminate\Support\Collection;

final class AttendanceDaySummaryService
{
    /**
     * @return array{total: int, present: int, absent: int, percentage: ?float, marked: int}
     */
    public function batchSummary(Batch $batch, string $date): array
    {
        $studentIds = $this->attendanceStudentIdsForBatch($batch, $date);
        $total = $studentIds->count();

        if ($total === 0) {
            return [
                'total' => 0,
                'present' => 0,
                'absent' => 0,
                'percentage' => null,
                'marked' => 0,
                'has_sessions' => false,
            ];
        }

        $hasSessions = $this->batchHasSessionsOnDate((int) $batch->id, $date);
        if (! $hasSessions) {
            return [
                'total' => $total,
                'present' => 0,
                'absent' => 0,
                'percentage' => null,
                'marked' => 0,
                'has_sessions' => false,
                'not_marked' => true,
            ];
        }

        $statusByStudent = $this->studentStatusesForBatchOnDate((int) $batch->id, $date, $studentIds);
        $present = $statusByStudent->filter(
            fn (string $status): bool => $status === AttendanceEntry::PRESENT
        )->count();
        $marked = $statusByStudent->count();
        $absent = $total - $present;

        return [
            'total' => $total,
            'present' => $present,
            'absent' => $absent,
            'percentage' => round(($present / $total) * 100, 1),
            'marked' => $marked,
            'has_sessions' => true,
            'not_marked' => false,
        ];
    }

    /**
     * @return list<array{
     *     batch: Batch,
     *     total: int,
     *     present: int,
     *     absent: int,
     *     percentage: ?float,
     *     marked: int,
     *     has_sessions: bool
     * }>
     */
    public function activeBatchSummaries(int $instituteId, string $date): array
    {
        $batches = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->with(['academicLevel', 'academicYear'])
            ->orderForPicker()
            ->get();

        $rows = [];
        foreach ($batches as $batch) {
            $summary = $this->batchSummary($batch, $date);
            if ($summary['total'] === 0) {
                continue;
            }
            $rows[] = array_merge(['batch' => $batch], $summary);
        }

        return $rows;
    }

    /**
     * Per-student attendance marks for one batch on one date (latest mark wins).
     *
     * @return list<array{
     *     student_id: int,
     *     roll: string,
     *     name: string,
     *     status: ?string,
     *     marked_display: string
     * }>
     */
    public function studentAttendanceRowsForBatch(Batch $batch, string $date): array
    {
        $batchId = (int) $batch->id;
        $studentIds = $this->attendanceStudentIdsForBatch($batch, $date);
        $statuses = $this->studentStatusesForBatchOnDate($batchId, $date, $studentIds);
        $statusLabels = AttendanceEntry::statusLabels();

        $rows = [];
        foreach (BatchStudentRoster::attendanceEnrollments($batch, $date) as $enrollment) {
            $student = $enrollment->student;
            if ($student === null) {
                continue;
            }

            $studentId = (int) $student->id;
            $status = $statuses->get($studentId);
            $statusCode = is_string($status) ? $status : null;

            $rows[] = [
                'student_id' => $studentId,
                'roll' => StudentRoll::display((string) $enrollment->roll_no) ?: '—',
                'name' => (string) $student->full_name,
                'status' => $statusCode,
                'marked_display' => $statusCode !== null
                    ? $statusCode.' — '.($statusLabels[$statusCode] ?? $statusCode)
                    : 'Not marked',
            ];
        }

        return $rows;
    }

    /**
     * Unique active students institute-wide for one date (present / absent vs roster).
     *
     * @return array{total: int, present: int, absent: int, percentage: ?float, not_marked: bool, marked: int}
     */
    public function instituteDaySummary(int $instituteId, string $date): array
    {
        if (! $this->instituteHasSessionsOnDate($instituteId, $date)) {
            $total = 0;
            foreach ($this->activeBatchesForInstitute($instituteId) as $batch) {
                $total += $this->attendanceStudentIdsForBatch($batch, $date)->count();
            }

            return [
                'total' => $total,
                'present' => 0,
                'absent' => 0,
                'percentage' => null,
                'not_marked' => true,
                'marked' => 0,
            ];
        }

        $presentStudentIds = [];
        $markedStudentIds = [];
        $allStudentIds = [];

        foreach ($this->activeBatchSummaries($instituteId, $date) as $row) {
            /** @var Batch $batch */
            $batch = $row['batch'];
            $batchId = (int) $batch->id;
            $studentIds = $this->attendanceStudentIdsForBatch($batch, $date);
            foreach ($studentIds as $studentId) {
                $allStudentIds[(int) $studentId] = true;
            }
            $statuses = $this->studentStatusesForBatchOnDate($batchId, $date, $studentIds);
            foreach ($statuses as $studentId => $status) {
                $markedStudentIds[(int) $studentId] = true;
                if ($status === AttendanceEntry::PRESENT) {
                    $presentStudentIds[(int) $studentId] = true;
                }
            }
        }

        $total = count($allStudentIds);
        if ($total === 0) {
            return ['total' => 0, 'present' => 0, 'absent' => 0, 'percentage' => null, 'not_marked' => false, 'marked' => 0];
        }

        $present = count($presentStudentIds);
        $absent = $total - $present;
        $marked = count($markedStudentIds);

        return [
            'total' => $total,
            'present' => $present,
            'absent' => $absent,
            'percentage' => round(($present / $total) * 100, 1),
            'not_marked' => false,
            'marked' => $marked,
        ];
    }

    /**
     * @return array{from: string, to: string, label: string}
     */
    public function resolveDateFilter(?string $preset, ?string $date, ?string $from = null, ?string $to = null): array
    {
        $today = now()->startOfDay();
        $customFrom = $this->parseDateString($from);
        $customTo = $this->parseDateString($to);
        if ($customFrom !== null && $customTo !== null) {
            $fromDate = $customFrom <= $customTo ? $customFrom : $customTo;
            $toDate = $customFrom <= $customTo ? $customTo : $customFrom;

            return [
                'from' => $fromDate,
                'to' => $toDate,
                'label' => $fromDate === $toDate ? $fromDate : $fromDate.' – '.$toDate,
            ];
        }

        return match ($preset) {
            'today' => [
                'from' => $today->toDateString(),
                'to' => $today->toDateString(),
                'label' => 'Today',
            ],
            'yesterday' => [
                'from' => $today->copy()->subDay()->toDateString(),
                'to' => $today->copy()->subDay()->toDateString(),
                'label' => 'Yesterday',
            ],
            'this_week' => [
                'from' => $today->copy()->startOfWeek()->toDateString(),
                'to' => $today->toDateString(),
                'label' => 'This week',
            ],
            'last_7_days' => [
                'from' => $today->copy()->subDays(6)->toDateString(),
                'to' => $today->toDateString(),
                'label' => 'Last 7 days',
            ],
            'this_month' => [
                'from' => $today->copy()->startOfMonth()->toDateString(),
                'to' => $today->toDateString(),
                'label' => 'This month',
            ],
            default => $this->resolveSingleDate($date, $today),
        };
    }

    /**
     * Semester window from class-section dates set in Batches (start / end).
     *
     * @return array{from: string, to: string, label: string}|null
     */
    public function semesterDateFilterForBatch(Batch $batch): ?array
    {
        $batch->loadMissing(['academicLevel', 'academicYear']);

        $from = $batch->semester_starts_on?->toDateString();
        $to = $batch->semester_ends_on?->toDateString();

        if ($from === null || $to === null) {
            return null;
        }

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $semesterLabel = $batch->programSemesterLabel();
        $fromLabel = LmsDate::format(Carbon::parse($from), LmsDate::shortDateFormat());
        $toLabel = LmsDate::format(Carbon::parse($to), LmsDate::shortDateFormat());

        return [
            'from' => $from,
            'to' => $to,
            'label' => 'Semester · '.$semesterLabel.' ('.$fromLabel.' – '.$toLabel.')',
        ];
    }

    /**
     * Average daily present count and percentage across a date range.
     *
     * @return array{total: int, present: int, absent: int, percentage: ?float, days_with_sessions: int}
     */
    public function batchSummaryForRange(Batch $batch, string $from, string $to): array
    {
        $cursor = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();
        $presentSum = 0;
        $percentageSum = 0.0;
        $daysWithSessions = 0;

        while ($cursor->lte($end)) {
            $day = $this->batchSummary($batch, $cursor->toDateString());
            if ($day['has_sessions']) {
                $presentSum += $day['present'];
                $percentageSum += (float) ($day['percentage'] ?? 0);
                $daysWithSessions++;
            }
            $cursor->addDay();
        }

        $total = $this->attendanceStudentIdsForBatch($batch, $to)->count();
        if ($total === 0) {
            return [
                'total' => 0,
                'present' => 0,
                'absent' => 0,
                'percentage' => null,
                'days_with_sessions' => 0,
                'has_sessions' => false,
            ];
        }

        if ($daysWithSessions === 0) {
            return [
                'total' => $total,
                'present' => 0,
                'absent' => 0,
                'percentage' => null,
                'days_with_sessions' => 0,
                'has_sessions' => false,
                'not_marked' => true,
            ];
        }

        $avgPresent = (int) round($presentSum / $daysWithSessions);
        $avgPercentage = round($percentageSum / $daysWithSessions, 1);

        return [
            'total' => $total,
            'present' => $avgPresent,
            'absent' => max(0, $total - $avgPresent),
            'percentage' => $avgPercentage,
            'days_with_sessions' => $daysWithSessions,
            'has_sessions' => true,
        ];
    }

    /**
     * @return list<array{
     *     batch: Batch,
     *     total: int,
     *     present: int,
     *     absent: int,
     *     percentage: ?float,
     *     days_with_sessions: int,
     *     has_sessions: bool
     * }>
     */
    public function activeBatchSummariesForRange(int $instituteId, string $from, string $to): array
    {
        $batches = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->with(['academicLevel', 'academicYear'])
            ->orderForPicker()
            ->get();

        $rows = [];
        foreach ($batches as $batch) {
            $summary = $this->batchSummaryForRange($batch, $from, $to);
            if ($summary['total'] === 0) {
                continue;
            }
            $rows[] = array_merge(['batch' => $batch], $summary);
        }

        return $rows;
    }

    /**
     * @return Collection<int, int>
     */
    private function attendanceStudentIdsForBatch(Batch $batch, string $date): Collection
    {
        return BatchStudentRoster::attendanceEnrollments($batch, $date)
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    /**
     * @return Collection<int, Batch>
     */
    private function activeBatchesForInstitute(int $instituteId): Collection
    {
        return Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->orderForPicker()
            ->get();
    }

    private function batchHasSessionsOnDate(int $batchId, string $date): bool
    {
        return AttendanceSession::query()
            ->where('batch_id', $batchId)
            ->whereDate('session_on', $date)
            ->exists();
    }

    private function instituteHasSessionsOnDate(int $instituteId, string $date): bool
    {
        return AttendanceSession::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $instituteId))
            ->whereDate('session_on', $date)
            ->exists();
    }

    /**
     * Latest attendance mark per student for one batch on one date.
     *
     * @return Collection<int, string>
     */
    private function studentStatusesForBatchOnDate(int $batchId, string $date, Collection $studentIds): Collection
    {
        if ($studentIds->isEmpty()) {
            return collect();
        }

        $sessionIds = AttendanceSession::query()
            ->where('batch_id', $batchId)
            ->whereDate('session_on', $date)
            ->pluck('id');

        if ($sessionIds->isEmpty()) {
            return collect();
        }

        return AttendanceEntry::query()
            ->whereIn('attendance_session_id', $sessionIds)
            ->whereIn('student_id', $studentIds)
            ->orderByDesc('attendance_session_id')
            ->orderByDesc('id')
            ->get()
            ->unique('student_id')
            ->mapWithKeys(fn (AttendanceEntry $entry): array => [
                (int) $entry->student_id => (string) $entry->status,
            ]);
    }

    /**
     * @return array{from: string, to: string, label: string}
     */
    private function resolveSingleDate(?string $date, Carbon $today): array
    {
        $parsed = $this->parseDateString($date) ?? $today->toDateString();

        $label = $parsed === $today->toDateString()
            ? 'Today'
            : ($parsed === $today->copy()->subDay()->toDateString() ? 'Yesterday' : $parsed);

        return [
            'from' => $parsed,
            'to' => $parsed,
            'label' => $label,
        ];
    }

    private function parseDateString(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
