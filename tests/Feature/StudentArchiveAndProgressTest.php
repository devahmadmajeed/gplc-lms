<?php

namespace Tests\Feature;

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Batch;
use App\Models\Institute;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentArchiveAndProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_archive_shows_transferred_semester_assignment_and_courses_stay_current(): void
    {
        $ctx = $this->makeTransferredStudentWithPastAssignment();

        $this->actingAs($ctx['studentUser'], 'student')
            ->get(route('student.archive'))
            ->assertOk()
            ->assertSee('Archive', false)
            ->assertSee($ctx['pastBatch']->displayLabel(), false)
            ->assertDontSee($ctx['currentBatch']->displayLabel(), false);

        $this->actingAs($ctx['studentUser'], 'student')
            ->get(route('student.archive.semester', $ctx['pastEnrollment']))
            ->assertOk()
            ->assertSee($ctx['pastSubject']->name, false)
            ->assertSee('Sessional & mid-term marks', false)
            ->assertSee('Assignments, quizzes &amp; files', false)
            ->assertSee('Archived Past Assignment', false);

        $this->actingAs($ctx['studentUser'], 'student')
            ->get(route('student.archive.subject', [$ctx['pastEnrollment'], $ctx['pastSubject']]))
            ->assertOk()
            ->assertSee('Archived Past Assignment', false)
            ->assertSee('Read-only', false);

        $this->actingAs($ctx['studentUser'], 'student')
            ->get(route('student.courses'))
            ->assertOk()
            ->assertSee($ctx['currentSubject']->name, false)
            ->assertDontSee($ctx['pastSubject']->name, false);

        $this->actingAs($ctx['studentUser'], 'student')
            ->get(route('student.archive.semester', $ctx['currentEnrollment']))
            ->assertNotFound();
    }

    public function test_admin_progress_lists_previous_and_current_semesters(): void
    {
        $ctx = $this->makeTransferredStudentWithPastAssignment();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('students.progress', $ctx['student']))
            ->assertOk()
            ->assertSee('Academic progress', false)
            ->assertSee('Sessional & mid-term marks', false)
            ->assertSee($ctx['pastBatch']->displayLabel(), false)
            ->assertSee($ctx['currentBatch']->displayLabel(), false)
            ->assertSee($ctx['pastSubject']->name, false)
            ->assertSee($ctx['currentSubject']->name, false)
            ->assertSee('Archived Past Assignment', false)
            ->assertSee('8/10', false)
            ->assertSee('Student file', false)
            ->assertSee('Teacher file', false);

        $this->actingAs($admin)
            ->get(route('students.show', $ctx['student']))
            ->assertOk()
            ->assertSee('View academic progress', false)
            ->assertSee(route('students.progress', $ctx['student'], false), false);
    }

    public function test_academic_record_links_previous_semester_to_archive(): void
    {
        $ctx = $this->makeTransferredStudentWithPastAssignment();

        $this->actingAs($ctx['studentUser'], 'student')
            ->get(route('student.academic-record'))
            ->assertOk()
            ->assertSee(route('student.archive', absolute: false), false);
    }

    /**
     * @return array{
     *     student: Student,
     *     studentUser: User,
     *     pastBatch: Batch,
     *     currentBatch: Batch,
     *     pastEnrollment: StudentBatchEnrollment,
     *     currentEnrollment: StudentBatchEnrollment,
     *     pastSubject: Subject,
     *     currentSubject: Subject,
     *     assignment: Assignment
     * }
     */
    private function makeTransferredStudentWithPastAssignment(): array
    {
        $institute = Institute::query()->create(['name' => 'Archive Institute', 'code' => 'ARC']);
        $year = AcademicYear::query()->create([
            'institute_id' => $institute->id,
            'title' => '2025-2026',
            'starts_on' => '2025-01-01',
            'ends_on' => '2025-12-31',
            'is_current' => true,
        ]);
        $level1 = AcademicLevel::query()->create([
            'institute_id' => $institute->id,
            'name' => '1st Semester',
            'sort_order' => 1,
        ]);
        $level2 = AcademicLevel::query()->create([
            'institute_id' => $institute->id,
            'name' => '2nd Semester',
            'sort_order' => 2,
        ]);
        $pastBatch = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_year_id' => $year->id,
            'academic_level_id' => $level1->id,
            'semester_term' => 'fall',
            'name' => 'Section A',
            'is_active' => true,
        ]);
        $currentBatch = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_year_id' => $year->id,
            'academic_level_id' => $level2->id,
            'semester_term' => 'spring',
            'name' => 'Section A',
            'is_active' => true,
        ]);

        $pastSubject = Subject::query()->create([
            'institute_id' => $institute->id,
            'name' => 'Archived Tort Law',
            'code' => 'ATL1',
        ]);
        $currentSubject = Subject::query()->create([
            'institute_id' => $institute->id,
            'name' => 'Current Contract Law',
            'code' => 'CCL2',
        ]);

        $teacher = User::factory()->teacher()->create();
        $pastBatch->subjects()->attach($pastSubject->id, [
            'teacher_name' => $teacher->name,
            'teacher_user_id' => $teacher->id,
        ]);
        $currentBatch->subjects()->attach($currentSubject->id, [
            'teacher_name' => $teacher->name,
            'teacher_user_id' => $teacher->id,
        ]);

        $student = Student::query()->create([
            'institute_id' => $institute->id,
            'full_name' => 'Archive History Student',
            'father_name' => 'Father',
            'gender' => 'male',
            'status' => 'active',
        ]);
        $studentUser = User::factory()->student()->create(['name' => $student->full_name]);
        $student->update(['user_id' => $studentUser->id]);

        $pastEnrollment = StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $pastBatch->id,
            'roll_no' => 'ARC-001',
            'status' => 'transferred',
            'enrolled_on' => '2025-01-10',
            'left_on' => '2025-08-31',
        ]);
        $currentEnrollment = StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $currentBatch->id,
            'roll_no' => 'ARC-001',
            'status' => 'active',
            'enrolled_on' => '2025-09-01',
            'left_on' => null,
        ]);

        $assignment = Assignment::query()->create([
            'batch_id' => $pastBatch->id,
            'subject_id' => $pastSubject->id,
            'created_by_user_id' => $teacher->id,
            'title' => 'Archived Past Assignment',
            'due_at' => '2025-06-01 12:00:00',
            'submissions_closed' => true,
            'grading_scheme' => Assignment::GRADING_MARKS,
            'max_marks' => 10,
        ]);

        AssignmentSubmission::query()->create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'file_path' => 'assignments/submissions/archive-test.pdf',
            'submitted_at' => '2025-05-28 10:00:00',
            'marks' => 8,
        ]);

        return [
            'student' => $student->fresh(),
            'studentUser' => $studentUser,
            'pastBatch' => $pastBatch->fresh(['academicLevel', 'academicYear']),
            'currentBatch' => $currentBatch->fresh(['academicLevel', 'academicYear']),
            'pastEnrollment' => $pastEnrollment,
            'currentEnrollment' => $currentEnrollment,
            'pastSubject' => $pastSubject,
            'currentSubject' => $currentSubject,
            'assignment' => $assignment,
        ];
    }
}
