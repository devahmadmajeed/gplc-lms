<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Assignment;
use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Models\Enquiry;
use App\Models\FeePayment;
use App\Models\Quiz;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use App\Services\AttendanceDaySummaryService;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(): View
    {
        $institute = $this->defaultInstitute();
        $instituteId = (int) $institute->id;

        $activeStudentIds = StudentBatchEnrollment::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $instituteId))
            ->where('status', 'active')
            ->whereNull('left_on')
            ->distinct()
            ->pluck('student_id');

        $activeStudentsCount = $activeStudentIds->count();

        $totalStudents = Student::query()->where('institute_id', $instituteId)->count();

        $today = now()->toDateString();

        $feeTodayQuery = FeePayment::query()
            ->where('institute_id', $instituteId)
            ->whereNull('voided_at')
            ->whereDate('paid_on', $today);

        $feeToday = (float) (clone $feeTodayQuery)->sum('amount');
        $feeTodayReceiptCount = (clone $feeTodayQuery)->count();

        $from7 = now()->copy()->subDays(7)->startOfDay();
        $sessionIds7 = AttendanceSession::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $instituteId))
            ->where('session_on', '>=', $from7->toDateString())
            ->pluck('id');

        $entries7 = AttendanceEntry::query()->whereIn('attendance_session_id', $sessionIds7);
        $attendanceTotal7 = (clone $entries7)->count();
        $attendancePresent7 = (clone $entries7)->where('status', AttendanceEntry::PRESENT)->count();
        $attendanceRate7 = $attendanceTotal7 > 0
            ? round(($attendancePresent7 / $attendanceTotal7) * 100, 1)
            : null;

        $openEnquiriesCount = Enquiry::query()
            ->where('institute_id', $instituteId)
            ->whereNotIn('status', [Enquiry::STATUS_CONVERTED, Enquiry::STATUS_LOST])
            ->count();

        $activeBatchesCount = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->count();

        $teachersCount = User::query()->where('role', 'teacher')->count();

        $assignmentsOpen = Assignment::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $instituteId))
            ->where(function ($q) {
                $q->whereNull('due_at')->orWhere('due_at', '>=', now());
            })
            ->count();

        $quizzesUpcoming = Quiz::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $instituteId))
            ->where('scheduled_at', '>=', now())
            ->count();

        $sessionsToday = AttendanceSession::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $instituteId))
            ->whereDate('session_on', now()->toDateString())
            ->count();

        $attendanceToday = app(AttendanceDaySummaryService::class)->instituteDaySummary($instituteId, $today);

        $feeChartLabels = [];
        $feeChartValues = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = now()->copy()->subMonths($i)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $feeChartLabels[] = $monthStart->format('M Y');
            $feeChartValues[] = round((float) FeePayment::query()
                ->where('institute_id', $instituteId)
                ->whereNull('voided_at')
                ->whereBetween('paid_on', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->sum('amount'), 2);
        }

        $attendanceDailyLabels = [];
        $attendanceDailyRates = [];
        for ($d = 13; $d >= 0; $d--) {
            $day = now()->copy()->subDays($d)->startOfDay();
            $attendanceDailyLabels[] = $day->format('D j');
            $daySessionIds = AttendanceSession::query()
                ->whereHas('batch', fn ($q) => $q->where('institute_id', $instituteId))
                ->whereDate('session_on', $day->toDateString())
                ->pluck('id');
            $dayEntries = AttendanceEntry::query()->whereIn('attendance_session_id', $daySessionIds);
            $tot = (clone $dayEntries)->count();
            $pres = (clone $dayEntries)->where('status', AttendanceEntry::PRESENT)->count();
            $attendanceDailyRates[] = $tot > 0 ? round(($pres / $tot) * 100, 1) : null;
        }

        $batchEnrollmentCounts = StudentBatchEnrollment::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $instituteId))
            ->where('status', 'active')
            ->whereNull('left_on')
            ->selectRaw('batch_id, count(*) as c')
            ->groupBy('batch_id')
            ->orderByDesc('c')
            ->limit(8)
            ->get();

        $batchIds = $batchEnrollmentCounts->pluck('batch_id')->all();
        $batchNames = Batch::query()->whereIn('id', $batchIds)->pluck('name', 'id');
        $enrollmentChartLabels = [];
        $enrollmentChartValues = [];
        foreach ($batchEnrollmentCounts as $row) {
            $enrollmentChartLabels[] = (string) ($batchNames[(int) $row->batch_id] ?? 'Section '.$row->batch_id);
            $enrollmentChartValues[] = (int) $row->c;
        }

        $recentPayments = FeePayment::query()
            ->where('institute_id', $instituteId)
            ->whereNull('voided_at')
            ->with(['student:id,full_name'])
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $recentEnquiries = Enquiry::query()
            ->where('institute_id', $instituteId)
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $recentAttendanceSessions = AttendanceSession::query()
            ->whereHas('batch', fn ($q) => $q->where('institute_id', $instituteId))
            ->with(['batch:id,name', 'subject:id,name'])
            ->orderByDesc('session_on')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('lms.dashboard', [
            'institute' => $institute,
            'activeStudentsCount' => $activeStudentsCount,
            'totalStudents' => $totalStudents,
            'feeToday' => $feeToday,
            'feeTodayReceiptCount' => $feeTodayReceiptCount,
            'attendanceRate7' => $attendanceRate7,
            'attendanceEntries7' => $attendanceTotal7,
            'openEnquiriesCount' => $openEnquiriesCount,
            'activeBatchesCount' => $activeBatchesCount,
            'teachersCount' => $teachersCount,
            'assignmentsOpen' => $assignmentsOpen,
            'quizzesUpcoming' => $quizzesUpcoming,
            'sessionsToday' => $sessionsToday,
            'attendanceToday' => $attendanceToday,
            'feeChartLabels' => $feeChartLabels,
            'feeChartValues' => $feeChartValues,
            'attendanceDailyLabels' => $attendanceDailyLabels,
            'attendanceDailyRates' => $attendanceDailyRates,
            'enrollmentChartLabels' => $enrollmentChartLabels,
            'enrollmentChartValues' => $enrollmentChartValues,
            'recentPayments' => $recentPayments,
            'recentEnquiries' => $recentEnquiries,
            'recentAttendanceSessions' => $recentAttendanceSessions,
            'enquiryStatusLabels' => Enquiry::statusLabels(),
        ]);
    }
}
