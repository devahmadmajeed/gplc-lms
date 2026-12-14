<?php

namespace App\Services;

use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Support\BatchStudentRoster;
use App\Support\LmsDate;
use App\Support\StudentRoll;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class StudentAttendanceReportService
{
    /**
     * @return array{
     *     student: Student,
     *     enrollment: StudentBatchEnrollment,
     *     batch: Batch,
     *     roll: string,
     *     periodLabel: string,
     *     dateFrom: string,
     *     dateTo: string,
     *     subjects: list<array{
     *         id: int,
     *         name: string,
     *         total: int,
     *         attended: int,
     *         percentage: ?float,
     *         cell: string
     *     }>,
     *     totals: array{total: int, attended: int, percentage: ?float, cell: string},
     *     sheet: array{
     *         entries: list<array{
     *             date: string,
     *             date_label: string,
     *             subject_id: int,
     *             subject_name: string,
     *             status: string,
     *             status_label: string
     *         }>
     *     }
     * }
     */
    public function build(Student $student, string $from, string $to, ?array $onlySubjectIds = null): array
    {
        $enrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->with(['batch.academicLevel', 'batch.academicYear'])
            ->orderByDesc('id')
            ->firstOrFail();

        $batch = $enrollment->batch;
        $batchId = (int) $batch->id;
        $studentId = (int) $student->id;

        $subjects = DB::table('batch_subjects as bs')
            ->join('subjects as s', 's.id', '=', 'bs.subject_id')
            ->where('bs.batch_id', $batchId)
            ->when($onlySubjectIds !== null, fn ($q) => $q->whereIn('s.id', $onlySubjectIds))
            ->orderBy('s.name')
            ->select(['s.id', 's.name'])
            ->get();

        $sessions = AttendanceSession::query()
            ->where('batch_id', $batchId)
            ->whereDate('session_on', '>=', $from)
            ->whereDate('session_on', '<=', $to)
            ->when($onlySubjectIds !== null, fn ($q) => $q->whereIn('subject_id', $onlySubjectIds))
            ->whereHas('entries')
            ->with(['entries' => fn ($q) => $q->where('student_id', $studentId)])
            ->get(['id', 'subject_id', 'session_on']);

        /** @var Collection<int, Collection<int, AttendanceSession>> $sessionsBySubject */
        $sessionsBySubject = $sessions->groupBy(fn (AttendanceSession $session): int => (int) $session->subject_id);

        $subjectRows = [];
        $grandTotal = 0;
        $grandAttended = 0;

        foreach ($subjects as $subject) {
            $subjectId = (int) $subject->id;
            $subjectSessions = $sessionsBySubject->get($subjectId, collect());
            $total = $subjectSessions->count();
            $attended = $subjectSessions->filter(
                fn (AttendanceSession $session): bool => $session->entries->contains(
                    fn ($entry): bool => (string) $entry->status === AttendanceEntry::PRESENT,
                ),
            )->count();

            $grandTotal += $total;
            $grandAttended += $attended;

            $subjectRows[] = [
                'id' => $subjectId,
                'name' => (string) $subject->name,
                'total' => $total,
                'attended' => $attended,
                'percentage' => $this->percentage($attended, $total),
                'cell' => $this->formatCell($attended, $total),
            ];
        }

        $fromLabel = LmsDate::format(Carbon::parse($from), LmsDate::shortDateFormat());
        $toLabel = LmsDate::format(Carbon::parse($to), LmsDate::shortDateFormat());
        $periodLabel = $from === $to ? $fromLabel : $fromLabel.' – '.$toLabel;

        return [
            'student' => $student,
            'enrollment' => $enrollment,
            'batch' => $batch,
            'roll' => StudentRoll::display((string) $enrollment->roll_no),
            'periodLabel' => $periodLabel,
            'dateFrom' => $from,
            'dateTo' => $to,
            'subjects' => $subjectRows,
            'totals' => [
                'total' => $grandTotal,
                'attended' => $grandAttended,
                'percentage' => $this->percentage($grandAttended, $grandTotal),
                'cell' => $this->formatTotals($grandAttended, $grandTotal),
            ],
            'sheet' => $this->buildDetailedSheet($batch, $studentId, $from, $to, $onlySubjectIds),
        ];
    }

    /**
     * Vertical attendance sheet: one row per marked session (date, subject, P/A/L).
     *
     * @return array{
     *     entries: list<array{
     *         date: string,
     *         date_label: string,
     *         subject_id: int,
     *         subject_name: string,
     *         status: string,
     *         status_label: string
     *     }>
     * }
     */
    public function buildDetailedSheet(
        Batch $batch,
        int $studentId,
        string $from,
        string $to,
        ?array $onlySubjectIds = null,
    ): array {
        $batchId = (int) $batch->id;
        $statusLabels = AttendanceEntry::statusLabels();

        $sessions = AttendanceSession::query()
            ->where('batch_id', $batchId)
            ->whereDate('session_on', '>=', $from)
            ->whereDate('session_on', '<=', $to)
            ->when($onlySubjectIds !== null, fn ($q) => $q->whereIn('subject_id', $onlySubjectIds))
            ->whereHas('entries', fn ($q) => $q->where('student_id', $studentId))
            ->with([
                'entries' => fn ($q) => $q->where('student_id', $studentId),
                'subject:id,name',
            ])
            ->orderBy('session_on')
            ->orderBy('id')
            ->get(['id', 'subject_id', 'session_on']);

        $entries = [];
        foreach ($sessions as $session) {
            $entry = $session->entries->first();
            if ($entry === null) {
                continue;
            }

            $status = (string) $entry->status;
            $entries[] = [
                'date' => $session->session_on->toDateString(),
                'date_label' => LmsDate::format($session->session_on, LmsDate::shortDateFormat()),
                'subject_id' => (int) $session->subject_id,
                'subject_name' => (string) ($session->subject?->name ?? ''),
                'status' => $status,
                'status_label' => $statusLabels[$status] ?? $status,
            ];
        }

        return [
            'entries' => $entries,
        ];
    }

    /**
     * @return array{
     *     batch: Batch,
     *     periodLabel: string,
     *     dateFrom: string,
     *     dateTo: string,
     *     subjects: list<array{id: int, name: string}>,
     *     students: list<array{
     *         student_id: int,
     *         roll: string,
     *         name: string,
     *         subjects: list<array{cell: string}>,
     *         totals: array{total: int, attended: int, cell: string, ratio: string, percent: string}
     *     }>
     * }
     */
    public function buildForBatch(Batch $batch, string $from, string $to, ?array $onlySubjectIds = null): array
    {
        $batchId = (int) $batch->id;
        $batch->loadMissing(['academicLevel', 'academicYear']);

        $enrollments = BatchStudentRoster::attendanceEnrollments($batch, $to);
        $studentIds = $enrollments
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $subjects = DB::table('batch_subjects as bs')
            ->join('subjects as s', 's.id', '=', 'bs.subject_id')
            ->where('bs.batch_id', $batchId)
            ->when($onlySubjectIds !== null, fn ($q) => $q->whereIn('s.id', $onlySubjectIds))
            ->orderBy('s.name')
            ->select(['s.id', 's.name'])
            ->get();

        $sessions = AttendanceSession::query()
            ->where('batch_id', $batchId)
            ->whereDate('session_on', '>=', $from)
            ->whereDate('session_on', '<=', $to)
            ->when($onlySubjectIds !== null, fn ($q) => $q->whereIn('subject_id', $onlySubjectIds))
            ->whereHas('entries')
            ->when($studentIds !== [], fn ($q) => $q->with([
                'entries' => fn ($entryQuery) => $entryQuery->whereIn('student_id', $studentIds),
            ]))
            ->get(['id', 'subject_id', 'session_on']);

        /** @var Collection<int, Collection<int, AttendanceSession>> $sessionsBySubject */
        $sessionsBySubject = $sessions->groupBy(
            fn (AttendanceSession $session): int => (int) $session->subject_id,
        );

        $subjectHeaders = $subjects
            ->map(static fn ($subject): array => [
                'id' => (int) $subject->id,
                'name' => (string) $subject->name,
            ])
            ->values()
            ->all();

        $studentRows = [];
        foreach ($enrollments as $enrollment) {
            $student = $enrollment->student;
            if ($student === null) {
                continue;
            }

            $studentId = (int) $student->id;
            $subjectCells = [];
            $grandTotal = 0;
            $grandAttended = 0;

            foreach ($subjects as $subject) {
                $subjectId = (int) $subject->id;
                $subjectSessions = $sessionsBySubject->get($subjectId, collect());
                $total = $subjectSessions->count();
                $attended = $subjectSessions->filter(
                    fn (AttendanceSession $session): bool => $session->entries->contains(
                        fn ($entry): bool => (int) $entry->student_id === $studentId
                            && (string) $entry->status === AttendanceEntry::PRESENT,
                    ),
                )->count();

                $grandTotal += $total;
                $grandAttended += $attended;

                $subjectCells[] = [
                    'cell' => $this->formatCell($attended, $total),
                ];
            }

            $studentRows[] = [
                'student_id' => $studentId,
                'roll' => StudentRoll::display((string) $enrollment->roll_no),
                'name' => (string) $student->full_name,
                'subjects' => $subjectCells,
                'totals' => [
                    'total' => $grandTotal,
                    'attended' => $grandAttended,
                    'cell' => $this->formatCell($grandAttended, $grandTotal),
                    'ratio' => $this->formatRatio($grandAttended, $grandTotal),
                    'percent' => $this->formatPercentLabel($grandAttended, $grandTotal),
                ],
            ];
        }

        $fromLabel = LmsDate::format(Carbon::parse($from), LmsDate::shortDateFormat());
        $toLabel = LmsDate::format(Carbon::parse($to), LmsDate::shortDateFormat());
        $periodLabel = $from === $to ? $fromLabel : $fromLabel.' – '.$toLabel;

        return [
            'batch' => $batch,
            'periodLabel' => $periodLabel,
            'dateFrom' => $from,
            'dateTo' => $to,
            'subjects' => $subjectHeaders,
            'students' => $studentRows,
        ];
    }

    /**
     * @return list<array{student_id: int, roll: string, name: string}>
     */
    public function studentsForBatch(Batch $batch): array
    {
        return BatchStudentRoster::attendanceRows($batch);
    }

    private function percentage(int $attended, int $total): ?float
    {
        if ($total === 0) {
            return null;
        }

        return round(($attended / $total) * 100, 1);
    }

    private function formatCell(int $attended, int $total): string
    {
        if ($total === 0) {
            return '—';
        }

        $pct = $this->percentage($attended, $total);

        return sprintf('%d/%d (%s%%)', $attended, $total, number_format((float) $pct, 1));
    }

    private function formatRatio(int $attended, int $total): string
    {
        if ($total === 0) {
            return '—';
        }

        return sprintf('%d/%d', $attended, $total);
    }

    private function formatPercentLabel(int $attended, int $total): string
    {
        if ($total === 0) {
            return '—';
        }

        $pct = $this->percentage($attended, $total);

        return number_format((float) $pct, 1).'%';
    }

    private function formatTotals(int $attended, int $total): string
    {
        return $this->formatPercentLabel($attended, $total);
    }
}
