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
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceDuplicateSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_cannot_mark_attendance_twice_for_same_subject_on_same_day(): void
    {
        $this->seed(DatabaseSeeder::class);
        [$teacher, $batch, $subject, $student] = $this->seedTeacherContext();

        $sessionOn = now()->toDateString();
        $payload = $this->attendancePayload($batch, $subject, $student, $sessionOn);

        $this->actingAs($teacher, 'teacher')
            ->post(route('teacher.attendance.store'), $payload)
            ->assertRedirect();

        $this->actingAs($teacher, 'teacher')
            ->from(route('teacher.attendance.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'session_on' => $sessionOn,
                'session_number' => 1,
            ]))
            ->post(route('teacher.attendance.store'), $payload)
            ->assertRedirect(route('teacher.attendance.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'session_on' => $sessionOn,
                'session_number' => 1,
            ]))
            ->assertSessionHasErrors('attendance');

        $this->assertSame(
            1,
            AttendanceSession::query()
                ->where('batch_id', $batch->id)
                ->where('subject_id', $subject->id)
                ->whereDate('session_on', $sessionOn)
                ->where('session_number', 1)
                ->count(),
        );
    }

    public function test_admin_cannot_mark_attendance_twice_for_same_subject_on_same_day(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        [$batch, $subject, $student] = $this->seedBatchSubjectStudent();

        $sessionOn = now()->toDateString();
        $payload = $this->attendancePayload($batch, $subject, $student, $sessionOn);

        $this->actingAs($admin)
            ->post(route('attendance.store'), $payload)
            ->assertRedirect();

        $this->actingAs($admin)
            ->from(route('attendance.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'session_on' => $sessionOn,
            ]))
            ->post(route('attendance.store'), $payload)
            ->assertSessionHasErrors('attendance');

        $this->assertSame(
            1,
            AttendanceSession::query()
                ->where('batch_id', $batch->id)
                ->where('subject_id', $subject->id)
                ->whereDate('session_on', $sessionOn)
                ->where('session_number', 1)
                ->count(),
        );
    }

    public function test_teacher_can_mark_consecutive_class_on_same_day(): void
    {
        $this->seed(DatabaseSeeder::class);
        [$teacher, $batch, $subject, $student] = $this->seedTeacherContext();

        $sessionOn = now()->toDateString();

        $this->actingAs($teacher, 'teacher')
            ->post(route('teacher.attendance.store'), $this->attendancePayload($batch, $subject, $student, $sessionOn, 1))
            ->assertRedirect();

        $this->actingAs($teacher, 'teacher')
            ->post(route('teacher.attendance.store'), $this->attendancePayload($batch, $subject, $student, $sessionOn, 2))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(
            2,
            AttendanceSession::query()
                ->where('batch_id', $batch->id)
                ->where('subject_id', $subject->id)
                ->whereDate('session_on', $sessionOn)
                ->count(),
        );
    }

    public function test_loading_existing_attendance_opens_edit_mode_instead_of_new_entry(): void
    {
        $this->seed(DatabaseSeeder::class);
        [$teacher, $batch, $subject, $student] = $this->seedTeacherContext();

        $sessionOn = now()->toDateString();
        $session = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'session_on' => $sessionOn,
            'session_number' => 1,
        ]);
        AttendanceEntry::query()->create([
            'attendance_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => AttendanceEntry::ABSENT,
        ]);

        $this->actingAs($teacher, 'teacher')
            ->get(route('teacher.attendance.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'session_on' => $sessionOn,
                'session_number' => 1,
            ]))
            ->assertOk()
            ->assertSee('Edit attendance', false)
            ->assertSee('Update attendance', false)
            ->assertSee('already marked on', false)
            ->assertDontSee('Save attendance', false);
    }

    /** @return array{0: User, 1: Batch, 2: Subject, 3: Student} */
    private function seedTeacherContext(): array
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        [$batch, $subject, $student] = $this->seedBatchSubjectStudent($teacher);

        return [$teacher, $batch, $subject, $student];
    }

    /** @return array{0: Batch, 1: Subject, 2: Student} */
    private function seedBatchSubjectStudent(?User $teacher = null): array
    {
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Attendance Law',
            'code' => 'AL101',
        ]);
        $batch->subjects()->attach($subject->id, [
            'teacher_user_id' => $teacher?->id,
            'teacher_name' => $teacher?->name,
        ]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        return [$batch, $subject, $student];
    }

    /** @return array<string, mixed> */
    private function attendancePayload(Batch $batch, Subject $subject, Student $student, string $sessionOn, int $sessionNumber = 1): array
    {
        return [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'session_on' => $sessionOn,
            'session_number' => $sessionNumber,
            'status' => [
                $student->id => AttendanceEntry::PRESENT,
            ],
        ];
    }
}
