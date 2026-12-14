<?php

namespace Tests\Feature;

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\CourseOutline;
use App\Models\CourseOutlineAttachment;
use App\Models\CourseOutlineTopic;
use App\Models\Institute;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use App\Support\StoredPublicPath;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseOutlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_outline_for_assigned_subject(): void
    {
        [$teacher, $batch, $subject] = $this->seedAssignedTeacherSetup();

        $response = $this->actingAs($teacher, 'teacher')->post(route('teacher.course-outlines.store'), [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('course_outlines', [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher->id,
        ]);
    }

    public function test_teacher_can_copy_outline_to_sibling_section_with_same_subject(): void
    {
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        $outlineA = CourseOutline::query()->create([
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher->id,
        ]);

        CourseOutlineTopic::query()->create([
            'course_outline_id' => $outlineA->id,
            'title' => 'Introduction to constitutional law',
            'week_number' => 1,
            'sort_order' => 1,
        ]);

        $this->assertDatabaseMissing('course_outlines', [
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
        ]);

        $response = $this->actingAs($teacher, 'teacher')->post(route('teacher.course-outlines.copy', $outlineA), [
            'target_batch_id' => $batchB->id,
        ]);

        $response->assertRedirect();

        $copy = CourseOutline::query()
            ->where('batch_id', $batchB->id)
            ->where('subject_id', $subject->id)
            ->firstOrFail();

        $this->assertNotSame($outlineA->id, $copy->id);
        $this->assertNull($copy->source_course_outline_id);
        $this->assertSame(
            'Introduction to constitutional law',
            $copy->topics()->first()?->title,
        );
    }

    public function test_creating_outline_for_second_section_stays_independent_without_copy(): void
    {
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        CourseOutline::query()->create([
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher->id,
        ]);

        $response = $this->actingAs($teacher, 'teacher')->post(route('teacher.course-outlines.store'), [
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
            'share_with_sections' => '0',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('course_outlines', [
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
            'source_course_outline_id' => null,
        ]);
    }

    public function test_teacher_can_mark_topic_completed_and_incomplete_with_reason(): void
    {
        [$teacher, $batch, $subject] = $this->seedAssignedTeacherSetup();
        $outline = CourseOutline::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher->id,
        ]);
        $topic = CourseOutlineTopic::query()->create([
            'course_outline_id' => $outline->id,
            'title' => 'Introduction',
            'week_number' => 1,
            'sort_order' => 1,
        ]);

        $this->actingAs($teacher, 'teacher')->patch(route('teacher.course-outlines.topics.completion', [$outline, $topic]), [
            'completion_status' => 'completed',
        ])->assertRedirect();

        $topic->refresh();
        $this->assertSame(CourseOutlineTopic::STATUS_COMPLETED, $topic->completion_status);
        $this->assertNull($topic->incomplete_reason);

        $this->actingAs($teacher, 'teacher')->patch(route('teacher.course-outlines.topics.completion', [$outline, $topic]), [
            'completion_status' => 'incomplete',
            'incomplete_reason' => 'Class cancelled due to holiday',
        ])->assertRedirect();

        $topic->refresh();
        $this->assertSame(CourseOutlineTopic::STATUS_INCOMPLETE, $topic->completion_status);
        $this->assertSame('Class cancelled due to holiday', $topic->incomplete_reason);
    }

    public function test_incomplete_topic_requires_reason(): void
    {
        [$teacher, $batch, $subject] = $this->seedAssignedTeacherSetup();
        $outline = CourseOutline::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher->id,
        ]);
        $topic = CourseOutlineTopic::query()->create([
            'course_outline_id' => $outline->id,
            'title' => 'Week 2 topic',
            'week_number' => 2,
            'sort_order' => 1,
        ]);

        $this->actingAs($teacher, 'teacher')
            ->from(route('teacher.course-outlines.edit', $outline))
            ->patch(route('teacher.course-outlines.topics.completion', [$outline, $topic]), [
                'completion_status' => 'incomplete',
            ])
            ->assertSessionHasErrors('incomplete_reason');
    }

    public function test_teacher_cannot_upload_course_outline_files(): void
    {
        Storage::fake('public');
        [$teacher, $batch, $subject] = $this->seedAssignedTeacherSetup();

        $this->actingAs($teacher, 'teacher')->post(route('course-outline-files.attachments.store'), [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'files' => [
                UploadedFile::fake()->create('outline.pdf', 100, 'application/pdf'),
            ],
        ])->assertRedirect(route('teacher.dashboard'));
    }

    public function test_admin_upload_makes_course_outline_files_visible_to_students(): void
    {
        Storage::fake('public');
        [$teacher, $batch, $subject] = $this->seedAssignedTeacherSetup();
        $admin = User::factory()->create();

        $this->actingAs($admin, 'admin')->post(route('course-outline-files.attachments.store'), [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'document_title' => 'Semester outline',
            'files' => [
                UploadedFile::fake()->create('outline.pdf', 100, 'application/pdf'),
            ],
        ])->assertRedirect();

        $outline = CourseOutline::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->firstOrFail();

        $this->assertDatabaseHas('course_outline_attachments', [
            'course_outline_id' => $outline->id,
            'title' => 'Semester outline',
            'kind' => CourseOutlineAttachment::KIND_PDF,
        ]);

        $outline->refresh();
        $this->assertTrue($outline->visible_to_students);
    }

    public function test_student_sees_outline_files_when_uploaded(): void
    {
        Storage::fake('public');
        [$teacher, $batch, $subject, $studentUser] = $this->seedStudentCourseSetup();
        $outline = CourseOutline::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher->id,
        ]);

        $path = StoredPublicPath::store(
            UploadedFile::fake()->create('outline.pdf', 100, 'application/pdf'),
            'course-outlines/pdf',
        );
        $outline->attachments()->create([
            'kind' => CourseOutlineAttachment::KIND_PDF,
            'title' => 'Semester outline',
            'file_path' => $path,
            'original_name' => 'outline.pdf',
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($studentUser, 'student')->get(route('student.courses.show', $subject));
        $response->assertOk();
        $response->assertSee('Semester outline');
        $response->assertSee('Course outline');
    }

    public function test_teacher_attendance_page_only_shows_assigned_subjects(): void
    {
        [$teacher, $batch, $subject] = $this->seedAssignedTeacherSetup();
        $otherSubject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Unassigned Subject',
        ]);
        $batch->subjects()->attach($otherSubject->id, [
            'teacher_name' => null,
            'teacher_user_id' => null,
        ]);

        $response = $this->actingAs($teacher, 'teacher')->get(route('teacher.attendance.index', [
            'batch_id' => $batch->id,
        ]));

        $response->assertOk();
        $response->assertSee($subject->name);
        $response->assertDontSee($otherSubject->name);
    }

    private function seedAssignedTeacherSetup(): array
    {
        $institute = Institute::query()->create(['name' => 'Test Institute', 'code' => 'TST']);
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
            'name' => 'Constitutional Law',
        ]);
        $teacher = User::factory()->teacher()->create();

        $batch->subjects()->attach($subject->id, [
            'teacher_name' => $teacher->name,
            'teacher_user_id' => $teacher->id,
        ]);

        return [$teacher, $batch, $subject];
    }

    /** @return array{0: User, 1: Batch, 2: Subject, 3: User} */
    private function seedStudentCourseSetup(): array
    {
        [$teacher, $batch, $subject] = $this->seedAssignedTeacherSetup();
        $student = Student::query()->create([
            'institute_id' => $batch->institute_id,
            'full_name' => 'Test Student',
            'father_name' => 'Father',
            'gender' => 'male',
            'status' => 'active',
        ]);
        $studentUser = User::factory()->student()->create(['name' => $student->full_name]);
        $student->update(['user_id' => $studentUser->id]);
        StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'roll_no' => 'TST-001',
            'status' => 'active',
            'enrolled_on' => now()->toDateString(),
        ]);

        return [$teacher, $batch, $subject, $studentUser];
    }

    /** @return array{0: User, 1: Batch, 2: Subject, 3: Batch} */
    private function seedTeacherWithTwoSections(): array
    {
        [$teacher, $batchA, $subject] = $this->seedAssignedTeacherSetup();

        $batchB = Batch::query()->create([
            'institute_id' => $batchA->institute_id,
            'academic_year_id' => $batchA->academic_year_id,
            'academic_level_id' => $batchA->academic_level_id,
            'semester_term' => $batchA->semester_term,
            'name' => 'Section B',
            'is_active' => true,
        ]);

        $batchB->subjects()->attach($subject->id, [
            'teacher_name' => $teacher->name,
            'teacher_user_id' => $teacher->id,
        ]);

        return [$teacher, $batchA, $subject, $batchB];
    }
}
