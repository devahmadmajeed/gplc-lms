<?php

namespace Tests\Feature;

use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Models\Institute;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use App\Services\AttendanceDaySummaryService;
use App\Support\BatchStudentRoster;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceDaySummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_batch_summary_shows_zero_present_and_absent_when_not_marked(): void
    {
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();

        $summary = app(AttendanceDaySummaryService::class)->batchSummary($batch, now()->toDateString());

        $this->assertGreaterThan(0, $summary['total']);
        $this->assertSame(0, $summary['present']);
        $this->assertSame(0, $summary['absent']);
        $this->assertTrue($summary['not_marked']);
    }

    public function test_batch_summary_counts_present_and_unmarked_as_absent(): void
    {
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $enrollments = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->limit(3)
            ->get();

        $this->assertGreaterThanOrEqual(2, $enrollments->count());

        $session = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $batch->subjects()->value('subjects.id'),
            'session_on' => now()->toDateString(),
        ]);

        AttendanceEntry::query()->create([
            'attendance_session_id' => $session->id,
            'student_id' => $enrollments[0]->student_id,
            'status' => AttendanceEntry::PRESENT,
        ]);
        AttendanceEntry::query()->create([
            'attendance_session_id' => $session->id,
            'student_id' => $enrollments[1]->student_id,
            'status' => AttendanceEntry::ABSENT,
        ]);

        $summary = app(AttendanceDaySummaryService::class)->batchSummary($batch, now()->toDateString());

        $this->assertGreaterThanOrEqual(2, $summary['total']);
        $this->assertSame(1, $summary['present']);
        $this->assertSame($summary['total'] - 1, $summary['absent']);
    }

    public function test_institute_day_summary_shows_zero_when_attendance_not_marked(): void
    {
        $instituteId = (int) Institute::query()->value('id');

        $summary = app(AttendanceDaySummaryService::class)->instituteDaySummary($instituteId, now()->toDateString());

        $this->assertSame(0, $summary['present']);
        $this->assertSame(0, $summary['absent']);
        $this->assertSame(0, $summary['marked']);
        $this->assertTrue($summary['not_marked']);
    }

    public function test_admin_dashboard_shows_not_marked_when_no_attendance_today(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Attendance not marked yet', false);
    }

    public function test_admin_dashboard_shows_today_present_and_absent(): void
    {
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();

        $session = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $batch->subjects()->value('subjects.id'),
            'session_on' => now()->toDateString(),
        ]);

        AttendanceEntry::query()->create([
            'attendance_session_id' => $session->id,
            'student_id' => $enrollment->student_id,
            'status' => AttendanceEntry::PRESENT,
        ]);

        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Present')
            ->assertSee('Absent')
            ->assertSee('Marked Today 1', false);
    }

    public function test_attendance_report_shows_section_summary_table(): void
    {
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();

        $session = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $batch->subjects()->value('subjects.id'),
            'session_on' => now()->toDateString(),
        ]);

        AttendanceEntry::query()->create([
            'attendance_session_id' => $session->id,
            'student_id' => $enrollment->student_id,
            'status' => AttendanceEntry::PRESENT,
        ]);

        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('attendance.report', ['preset' => 'today']))
            ->assertOk()
            ->assertSee('Section attendance summary')
            ->assertSee('Total students')
            ->assertSee($batch->displayLabel())
            ->assertSee('Yesterday');
    }

    public function test_future_semester_batch_is_excluded_from_attendance_roster(): void
    {
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $this->assertGreaterThan(0, BatchStudentRoster::activeEnrollments($batch)->count());

        $batch->update(['semester_starts_on' => now()->addMonths(2)->toDateString()]);
        $batch->refresh();

        $this->assertFalse($batch->semesterHasStarted(now()));
        $this->assertTrue(BatchStudentRoster::attendanceEnrollments($batch, now())->isEmpty());
        $this->assertSame(0, app(AttendanceDaySummaryService::class)->batchSummary($batch, now()->toDateString())['total']);
    }

    public function test_attendance_page_hides_students_until_semester_starts(): void
    {
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->with('student')
            ->firstOrFail();
        $studentName = (string) $enrollment->student->full_name;

        $batch->update(['semester_starts_on' => now()->addMonth()->toDateString()]);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('attendance.index', [
                'batch_id' => $batch->id,
                'session_on' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Attendance is not available yet', false)
            ->assertDontSee($studentName, false);
    }

    public function test_attendance_roster_includes_students_on_and_after_semester_start(): void
    {
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $start = now()->toDateString();
        $batch->update(['semester_starts_on' => $start]);
        $batch->refresh();

        $this->assertTrue($batch->semesterHasStarted($start));
        $this->assertGreaterThan(0, BatchStudentRoster::attendanceEnrollments($batch, $start)->count());
    }
}
