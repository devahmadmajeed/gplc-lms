<?php

namespace Tests\Feature;

use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_delete_attendance_session_from_report(): void
    {
        $session = $this->seedAttendanceSession();
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)->delete(route('attendance.sessions.destroy', $session));

        $response->assertRedirect(route('attendance.report'));
        $response->assertSessionHas('status');
        $this->assertDatabaseMissing('attendance_sessions', ['id' => $session->id]);
        $this->assertDatabaseMissing('attendance_entries', ['attendance_session_id' => $session->id]);
    }

    public function test_teacher_cannot_delete_attendance_session_from_report(): void
    {
        [$session, $teacher] = $this->seedAttendanceSession(withTeacher: true);

        $response = $this->actingAs($teacher, 'teacher')->delete(route('teacher.attendance.sessions.destroy', $session));

        $response->assertForbidden();
        $this->assertDatabaseHas('attendance_sessions', ['id' => $session->id]);
    }

    public function test_admin_report_lists_delete_action(): void
    {
        $session = $this->seedAttendanceSession();
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('attendance.report'));

        $response->assertOk();
        $response->assertSee('View', false);
        $response->assertSee('Edit', false);
        $response->assertSee('Delete', false);
        $response->assertSee(
            route('attendance.sessions.show', $session),
            false
        );
    }

    public function test_attendance_session_view_page_shows_details_and_marked_table(): void
    {
        $session = $this->seedAttendanceSession();
        $session->load(['batch.academicLevel', 'batch.academicYear', 'subject']);
        $studentId = AttendanceEntry::query()
            ->where('attendance_session_id', $session->id)
            ->value('student_id');
        $student = \App\Models\Student::query()->findOrFail($studentId);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('attendance.sessions.show', $session))
            ->assertOk()
            ->assertSee('Marked attendance', false)
            ->assertSee($session->subject?->name ?? '', false)
            ->assertSee($session->batch->programSemesterLabel(), false)
            ->assertSee($session->batch->displayLabel(), false)
            ->assertSee('Roll no', false)
            ->assertSee('Student name', false)
            ->assertSee($student->full_name, false)
            ->assertSee('P — Present', false)
            ->assertDontSee('Save attendance', false);
    }

    public function test_attendance_report_supports_section_and_custom_date_range(): void
    {
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $batch->subjects()->value('subjects.id'),
            'session_on' => $yesterday,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('attendance.report', [
                'batch_id' => $batch->id,
                'from' => $yesterday,
                'to' => $today,
            ]));

        $response->assertOk()
            ->assertSee('All sections', false)
            ->assertSee($batch->displayLabel(), false)
            ->assertSee($yesterday, false);

        $this->actingAs($admin)
            ->get(route('attendance.report', [
                'batch_id' => $batch->id,
                'from' => now()->subDays(30)->toDateString(),
                'to' => now()->subDays(20)->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('No sessions in this period', false);
    }

    public function test_attendance_report_shows_student_rows_when_section_and_single_day_selected(): void
    {
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subjectId = $batch->subjects()->value('subjects.id');
        $studentId = $batch->activeEnrollments()->value('student_id');
        $this->assertNotNull($studentId);

        $session = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subjectId,
            'session_on' => now()->toDateString(),
        ]);

        AttendanceEntry::query()->create([
            'attendance_session_id' => $session->id,
            'student_id' => $studentId,
            'status' => AttendanceEntry::PRESENT,
        ]);

        $student = \App\Models\Student::query()->findOrFail($studentId);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('attendance.report', [
                'batch_id' => $batch->id,
                'preset' => 'today',
            ]))
            ->assertOk()
            ->assertSee('Roll no', false)
            ->assertSee('Student name', false)
            ->assertSee('Marked attendance', false)
            ->assertSee($student->full_name, false)
            ->assertSee('P — Present', false)
            ->assertSee('View', false);
    }

    /** @return AttendanceSession|array{0: AttendanceSession, 1: User} */
    private function seedAttendanceSession(bool $withTeacher = false): AttendanceSession|array
    {
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subjectId = $batch->subjects()->value('subjects.id');

        $teacher = null;
        if ($withTeacher) {
            $teacher = User::factory()->teacher()->create();
            if ($subjectId) {
                $batch->subjects()->updateExistingPivot($subjectId, [
                    'teacher_name' => $teacher->name,
                    'teacher_user_id' => $teacher->id,
                ]);
            }
        }

        $session = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subjectId,
            'session_on' => now()->toDateString(),
        ]);

        $studentId = $batch->activeEnrollments()->value('student_id');
        if ($studentId) {
            AttendanceEntry::query()->create([
                'attendance_session_id' => $session->id,
                'student_id' => $studentId,
                'status' => AttendanceEntry::PRESENT,
            ]);
        }

        return $withTeacher ? [$session, $teacher] : $session;
    }
}
