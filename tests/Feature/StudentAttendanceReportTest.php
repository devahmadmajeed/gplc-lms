<?php

namespace Tests\Feature;

use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Models\Institute;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\Subject;
use App\Models\User;
use App\Services\StudentAttendanceReportService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_attendance_report_shows_subject_breakdown(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Constitutional Law',
            'code' => 'CL101',
        ]);
        $batch->subjects()->attach($subject->id);
        $subjectId = (int) $subject->id;

        $session = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subjectId,
            'session_on' => Carbon::now()->startOfMonth()->toDateString(),
        ]);

        AttendanceEntry::query()->create([
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => AttendanceEntry::PRESENT,
        ]);

        $from = Carbon::now()->startOfMonth()->toDateString();
        $to = Carbon::now()->endOfMonth()->toDateString();

        $report = app(StudentAttendanceReportService::class)->build($student, $from, $to);
        $subjectRow = collect($report['subjects'])->firstWhere('id', $subjectId);

        $this->assertNotNull($subjectRow);
        $this->assertSame(1, $subjectRow['total']);
        $this->assertSame(1, $subjectRow['attended']);
        $this->assertSame('1/1 (100.0%)', $subjectRow['cell']);
        $this->assertSame(1, $report['totals']['total']);
        $this->assertSame(1, $report['totals']['attended']);
        $this->assertSame('100.0%', $report['totals']['cell']);

        $this->actingAs($admin)
            ->get(route('attendance.report.student.print', [
                'student_id' => $student->id,
                'preset' => 'this_month',
            ]))
            ->assertOk()
            ->assertSee('Student Attendance Sheet', false)
            ->assertSee($student->full_name)
            ->assertSee('Attendance sheet', false)
            ->assertSee('1/1 (100.0%)', false);
    }

    public function test_student_attendance_report_includes_date_sheet_with_p_a_l_marks(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Evidence Law',
            'code' => 'EVD101',
        ]);
        $batch->subjects()->attach($subject->id);

        $presentSession = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => (int) $subject->id,
            'session_on' => '2026-03-10',
        ]);
        AttendanceEntry::query()->create([
            'attendance_session_id' => $presentSession->id,
            'student_id' => $student->id,
            'status' => AttendanceEntry::PRESENT,
        ]);

        $absentSession = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => (int) $subject->id,
            'session_on' => '2026-03-12',
        ]);
        AttendanceEntry::query()->create([
            'attendance_session_id' => $absentSession->id,
            'student_id' => $student->id,
            'status' => AttendanceEntry::ABSENT,
        ]);

        $leaveSession = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => (int) $subject->id,
            'session_on' => '2026-03-15',
        ]);
        AttendanceEntry::query()->create([
            'attendance_session_id' => $leaveSession->id,
            'student_id' => $student->id,
            'status' => AttendanceEntry::LEAVE,
        ]);

        $report = app(StudentAttendanceReportService::class)->build($student, '2026-03-01', '2026-03-31');
        $entries = $report['sheet']['entries'];

        $this->assertCount(3, $entries);
        $this->assertSame('2026-03-10', $entries[0]['date']);
        $this->assertSame(AttendanceEntry::PRESENT, $entries[0]['status']);
        $this->assertSame('2026-03-12', $entries[1]['date']);
        $this->assertSame(AttendanceEntry::ABSENT, $entries[1]['status']);
        $this->assertSame('2026-03-15', $entries[2]['date']);
        $this->assertSame(AttendanceEntry::LEAVE, $entries[2]['status']);

        $this->actingAs($admin)
            ->get(route('attendance.report.student', [
                'student_id' => $student->id,
                'from' => '2026-03-01',
                'to' => '2026-03-31',
            ]))
            ->assertOk()
            ->assertSee('Session log', false)
            ->assertSee('Evidence Law', false)
            ->assertSee('Present', false)
            ->assertSee('Absent', false)
            ->assertSee('Leave', false);
    }

    public function test_student_report_form_has_class_filter_and_search(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();

        $this->actingAs($admin)
            ->get(route('attendance.report.student'))
            ->assertOk()
            ->assertSee('Class', false)
            ->assertSee('All sections', false)
            ->assertSee('Search by roll no. or name', false)
            ->assertSee('Semester', false)
            ->assertSee('From', false)
            ->assertSee('To', false)
            ->assertSee($batch->displayLabel(), false);
    }

    public function test_student_report_semester_filter_uses_batch_dates_and_shows_all_subjects(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $batch->update([
            'semester_starts_on' => '2026-01-01',
            'semester_ends_on' => '2026-06-30',
        ]);
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Semester Subject',
            'code' => 'SEM101',
        ]);
        $batch->subjects()->attach($subject->id);

        $session = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => (int) $subject->id,
            'session_on' => '2026-02-10',
        ]);

        AttendanceEntry::query()->create([
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => AttendanceEntry::PRESENT,
        ]);

        $this->actingAs($admin)
            ->get(route('attendance.report.student', [
                'student_id' => $student->id,
                'preset' => 'semester',
            ]))
            ->assertOk()
            ->assertSee('Semester Subject', false)
            ->assertSee('1/1 (100.0%)', false)
            ->assertSee('Printable sheet', false)
            ->assertSee('2026-01-01', false)
            ->assertSee('2026-06-30', false);

        $this->actingAs($admin)
            ->get(route('attendance.report.student.print', [
                'student_id' => $student->id,
                'preset' => 'semester',
            ]))
            ->assertOk()
            ->assertSee('Semester Subject', false)
            ->assertSee('1/1 (100.0%)', false);
    }

    public function test_student_report_preset_today_filters_attendance_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Today Subject',
            'code' => 'TOD101',
        ]);
        $batch->subjects()->attach($subject->id);

        $todaySession = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => (int) $subject->id,
            'session_on' => now()->toDateString(),
        ]);
        AttendanceEntry::query()->create([
            'attendance_session_id' => $todaySession->id,
            'student_id' => $student->id,
            'status' => AttendanceEntry::PRESENT,
        ]);

        $oldSession = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => (int) $subject->id,
            'session_on' => now()->subDays(3)->toDateString(),
        ]);
        AttendanceEntry::query()->create([
            'attendance_session_id' => $oldSession->id,
            'student_id' => $student->id,
            'status' => AttendanceEntry::PRESENT,
        ]);

        $this->actingAs($admin)
            ->get(route('attendance.report.student', [
                'student_id' => $student->id,
                'preset' => 'today',
            ]))
            ->assertOk()
            ->assertSee('1/1 (100.0%)', false)
            ->assertSee('Today', false);

        $monthFilter = app(\App\Services\AttendanceDaySummaryService::class)
            ->resolveDateFilter('this_month', null, null, null);
        $monthReport = app(StudentAttendanceReportService::class)->build(
            $student,
            $monthFilter['from'],
            $monthFilter['to'],
        );
        $subjectRow = collect($monthReport['subjects'])->firstWhere('name', 'Today Subject');
        $this->assertNotNull($subjectRow);
        $this->assertSame(2, $subjectRow['total']);
    }

    public function test_student_report_print_uses_custom_date_range(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Torts',
            'code' => 'TORT101',
        ]);
        $batch->subjects()->attach($subject->id);

        $sessionDate = '2026-02-15';
        $session = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => (int) $subject->id,
            'session_on' => $sessionDate,
        ]);

        AttendanceEntry::query()->create([
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => AttendanceEntry::PRESENT,
        ]);

        $this->actingAs($admin)
            ->get(route('attendance.report.student.print', [
                'student_id' => $student->id,
                'from' => '2026-02-01',
                'to' => '2026-02-28',
            ]))
            ->assertOk()
            ->assertSee('1/1 (100.0%)', false);

        $this->actingAs($admin)
            ->get(route('attendance.report.student.print', [
                'student_id' => $student->id,
                'from' => '2026-03-01',
                'to' => '2026-03-31',
            ]))
            ->assertOk()
            ->assertDontSee('1/1 (100.0%)', false);
    }

    public function test_student_search_endpoint_returns_batch_roster(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        $this->actingAs($admin)
            ->getJson(route('attendance.report.student.students', ['batch_id' => $batch->id]))
            ->assertOk()
            ->assertJsonFragment([
                'student_id' => $student->id,
                'full_name' => $student->full_name,
            ]);

        $this->actingAs($admin)
            ->getJson(route('attendance.report.student.students', [
                'batch_id' => $batch->id,
                'q' => $student->full_name,
            ]))
            ->assertOk()
            ->assertJsonFragment(['student_id' => $student->id]);

        $this->actingAs($admin)
            ->getJson(route('attendance.report.student.students', [
                'q' => $student->full_name,
            ]))
            ->assertOk()
            ->assertJsonFragment(['student_id' => $student->id]);
    }

    public function test_section_attendance_report_lists_all_students_in_batch(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Criminal Law',
            'code' => 'CRL101',
        ]);
        $batch->subjects()->attach($subject->id);

        $session = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => (int) $subject->id,
            'session_on' => Carbon::now()->startOfMonth()->toDateString(),
        ]);

        AttendanceEntry::query()->create([
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => AttendanceEntry::PRESENT,
        ]);

        $this->actingAs($admin)
            ->get(route('attendance.report.section.print', [
                'batch_id' => $batch->id,
                'preset' => 'this_month',
            ]))
            ->assertOk()
            ->assertSee('Attendance Summary', false)
            ->assertSee('A4 landscape', false)
            ->assertSee($batch->displayLabel(), false)
            ->assertSee($student->full_name, false)
            ->assertSee('Total Ratio', false)
            ->assertSee('Total %', false)
            ->assertSee('>1/1<', false)
            ->assertSee('100.0%', false);

        $response = $this->actingAs($admin)
            ->get(route('attendance.report.student', [
                'batch_id' => $batch->id,
                'preset' => 'this_month',
            ]));

        $response->assertOk()
            ->assertSee('Open printable section report', false);

        $summaryBlock = substr(
            $response->getContent(),
            0,
            (int) strpos($response->getContent(), 'Open printable section report'),
        );

        $this->assertStringContainsString($batch->displayLabel(), $summaryBlock);
    }

    public function test_teacher_cannot_print_unassigned_student_report(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = Student::query()->firstOrFail();

        $this->actingAs($teacher, 'teacher')
            ->get(route('teacher.attendance.report.student.print', [
                'student_id' => $student->id,
                'preset' => 'this_month',
            ]))
            ->assertForbidden();
    }
}
