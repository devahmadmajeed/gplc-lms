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
use App\Support\StoredPublicPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentAssignmentSubmitTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_submit_assignment(): void
    {
        $assignment = $this->makeAssignment();

        $this->post(route('student.assignments.submit', $assignment), [
            'submission_file' => UploadedFile::fake()->create('work.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('login', ['portal' => 'student']));
    }

    public function test_student_can_submit_assignment_pdf(): void
    {
        Storage::fake('public');
        [$studentUser, $assignment] = $this->makeEnrolledStudentWithAssignment();

        $response = $this->actingAs($studentUser, 'student')->post(
            route('student.assignments.submit', $assignment),
            [
                'submission_file' => UploadedFile::fake()->create('work.pdf', 100, 'application/pdf'),
                'return' => 'assignments',
            ]
        );

        $response->assertRedirect(route('student.assignments'));
        $response->assertSessionHas('status', 'Assignment submitted.');

        $this->assertDatabaseHas('assignment_submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => Student::query()->where('user_id', $studentUser->id)->value('id'),
        ]);

        $submission = AssignmentSubmission::query()
            ->where('assignment_id', $assignment->id)
            ->firstOrFail();

        $this->assertNotEmpty($submission->file_path);
        Storage::disk('public')->assertExists(StoredPublicPath::diskRelative($submission->file_path));
    }

    public function test_submit_requires_file(): void
    {
        [$studentUser, $assignment] = $this->makeEnrolledStudentWithAssignment();

        $this->actingAs($studentUser, 'student')
            ->from(route('student.assignments'))
            ->post(route('student.assignments.submit', $assignment), [
                'return' => 'assignments',
            ])
            ->assertRedirect(route('student.assignments'))
            ->assertSessionHasErrors('submission_file');
    }

    public function test_student_cannot_submit_closed_assignment(): void
    {
        Storage::fake('public');
        [$studentUser, $assignment] = $this->makeEnrolledStudentWithAssignment([
            'submissions_closed' => true,
        ]);

        $this->actingAs($studentUser, 'student')
            ->from(route('student.assignments'))
            ->post(route('student.assignments.submit', $assignment), [
                'submission_file' => UploadedFile::fake()->create('work.pdf', 100, 'application/pdf'),
                'return' => 'assignments',
            ])
            ->assertRedirect(route('student.assignments'))
            ->assertSessionHasErrors('submission_file');

        $this->assertDatabaseMissing('assignment_submissions', [
            'assignment_id' => $assignment->id,
        ]);
    }

    public function test_student_can_download_assignment_file_and_not_another_batch(): void
    {
        Storage::fake('public');
        [$studentUser, $assignment] = $this->makeEnrolledStudentWithAssignment();
        Storage::disk('public')->put('assignments/brief.pdf', 'assignment-bytes');
        $assignment->update(['pdf_path' => 'app/public/assignments/brief.pdf']);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.assignments'))
            ->assertOk()
            ->assertSee('Download', false);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.assignments.file.download', $assignment))
            ->assertOk()
            ->assertDownload('Submit me.pdf');

        $other = $this->makeAssignment(['title' => 'Other batch assignment', 'pdf_path' => 'app/public/assignments/brief.pdf']);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.assignments.file.download', $other))
            ->assertNotFound();
    }

    public function test_student_from_other_batch_gets_not_found(): void
    {
        Storage::fake('public');
        [$studentUser] = $this->makeEnrolledStudentWithAssignment();
        $other = $this->makeAssignment(['title' => 'Other batch assignment']);

        $this->actingAs($studentUser, 'student')
            ->post(route('student.assignments.submit', $other), [
                'submission_file' => UploadedFile::fake()->create('work.pdf', 100, 'application/pdf'),
            ])
            ->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $assignmentAttrs
     * @return array{0: User, 1: Assignment}
     */
    private function makeEnrolledStudentWithAssignment(array $assignmentAttrs = []): array
    {
        [$teacher, $batch, $subject] = $this->makeBatchSubjectTeacher();

        $student = Student::query()->create([
            'institute_id' => $batch->institute_id,
            'full_name' => 'Submit Test Student',
            'father_name' => 'Father',
            'gender' => 'male',
            'status' => 'active',
        ]);
        $studentUser = User::factory()->student()->create(['name' => $student->full_name]);
        $student->update(['user_id' => $studentUser->id]);

        StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'roll_no' => 'SUB-001',
            'status' => 'active',
            'enrolled_on' => now()->toDateString(),
        ]);

        $assignment = Assignment::query()->create(array_merge([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'created_by_user_id' => $teacher->id,
            'title' => 'Submit me',
            'due_at' => now()->addDays(3),
            'submissions_closed' => false,
            'grading_scheme' => Assignment::GRADING_MARKS,
            'max_marks' => 10,
        ], $assignmentAttrs));

        return [$studentUser, $assignment];
    }

    /**
     * @param  array<string, mixed>  $assignmentAttrs
     */
    private function makeAssignment(array $assignmentAttrs = []): Assignment
    {
        [$teacher, $batch, $subject] = $this->makeBatchSubjectTeacher();

        return Assignment::query()->create(array_merge([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'created_by_user_id' => $teacher->id,
            'title' => 'Standalone',
            'due_at' => now()->addDays(3),
            'submissions_closed' => false,
        ], $assignmentAttrs));
    }

    /** @return array{0: User, 1: Batch, 2: Subject} */
    private function makeBatchSubjectTeacher(): array
    {
        $institute = Institute::query()->create(['name' => 'Submit Institute', 'code' => 'SUB']);
        $year = AcademicYear::query()->create([
            'institute_id' => $institute->id,
            'title' => '2026-2027',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'is_current' => true,
        ]);
        $level = AcademicLevel::query()->create([
            'institute_id' => $institute->id,
            'name' => 'Semester 1',
            'sort_order' => 1,
        ]);
        $batch = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_year_id' => $year->id,
            'academic_level_id' => $level->id,
            'semester_term' => 'fall',
            'name' => 'Section A',
            'is_active' => true,
        ]);
        $subject = Subject::query()->create([
            'institute_id' => $institute->id,
            'name' => 'Submit Subject',
        ]);
        $teacher = User::factory()->teacher()->create();
        $batch->subjects()->attach($subject->id, [
            'teacher_name' => $teacher->name,
            'teacher_user_id' => $teacher->id,
        ]);

        return [$teacher, $batch, $subject];
    }
}
