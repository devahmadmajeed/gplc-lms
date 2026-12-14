<?php

namespace Tests\Feature;

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\CourseFeedbackAnswer;
use App\Models\CourseFeedbackAssignment;
use App\Models\CourseFeedbackQuestion;
use App\Models\CourseFeedbackSubmission;
use App\Models\Institute;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_fill_until_semester_assigned(): void
    {
        [$teacher, , $subject, $studentUser] = $this->seedCourseFeedbackSetup(assign: false);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.feedback.index'))
            ->assertOk()
            ->assertSee('No feedback assigned');

        $this->actingAs($studentUser, 'student')
            ->get(route('student.feedback.create', [$subject, $teacher]))
            ->assertNotFound();
    }

    public function test_student_can_submit_once_after_assignment(): void
    {
        [$teacher, $batch, $subject, $studentUser, $student, $questions, $assignment] = $this->seedCourseFeedbackSetup(assign: true);

        $answers = [];
        foreach ($questions as $question) {
            $answers[$question->id] = 'A';
        }

        $this->actingAs($studentUser, 'student')
            ->post(route('student.feedback.store', [$subject, $teacher]), ['answers' => $answers])
            ->assertRedirect(route('student.feedback.index'));

        $this->assertDatabaseHas('course_feedback_submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher->id,
        ]);
        $this->assertSame(count($questions), CourseFeedbackAnswer::query()->count());

        $this->actingAs($studentUser, 'student')
            ->get(route('student.feedback.index'))
            ->assertOk()
            ->assertSee('Submitted')
            ->assertDontSee('Give feedback');

        $this->actingAs($studentUser, 'student')
            ->post(route('student.feedback.store', [$subject, $teacher]), ['answers' => $answers])
            ->assertRedirect(route('student.feedback.index'));

        $this->assertSame(1, CourseFeedbackSubmission::query()->count());
        $this->assertSame($batch->id, CourseFeedbackSubmission::query()->first()->batch_id);
    }

    public function test_dual_teacher_subject_requires_feedback_for_both(): void
    {
        [$teacher1, $batch, $subject, $studentUser, $student, $questions, $assignment] = $this->seedCourseFeedbackSetup(assign: true);
        $teacher2 = User::factory()->teacher()->create(['name' => 'Second Feedback Teacher']);

        $batch->subjects()->updateExistingPivot($subject->id, [
            'teacher_2_user_id' => $teacher2->id,
        ]);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.feedback.index'))
            ->assertOk()
            ->assertSee($teacher1->name)
            ->assertSee($teacher2->name);

        $answers = [];
        foreach ($questions as $question) {
            $answers[$question->id] = 'B';
        }

        $this->actingAs($studentUser, 'student')
            ->post(route('student.feedback.store', [$subject, $teacher1]), ['answers' => $answers])
            ->assertRedirect(route('student.feedback.index'));

        $this->assertSame(1, CourseFeedbackSubmission::query()->count());

        $this->actingAs($studentUser, 'student')
            ->post(route('student.feedback.store', [$subject, $teacher2]), ['answers' => $answers])
            ->assertRedirect(route('student.feedback.index'));

        $this->assertSame(2, CourseFeedbackSubmission::query()->count());
        $this->assertDatabaseHas('course_feedback_submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher1->id,
        ]);
        $this->assertDatabaseHas('course_feedback_submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher2->id,
        ]);
    }

    public function test_teacher_cannot_access_course_feedback_or_reports(): void
    {
        [$teacher] = $this->seedCourseFeedbackSetup(assign: true);

        $this->actingAs($teacher, 'teacher')
            ->get(route('student.feedback.index'))
            ->assertRedirect();

        $this->actingAs($teacher, 'teacher')
            ->get(route('course-feedback.assignments.index'))
            ->assertRedirect();
    }

    public function test_admin_assigns_semester_and_views_pie_reports(): void
    {
        [$teacher, $batch, $subject, $studentUser, $student, $questions, $assignment] = $this->seedCourseFeedbackSetup(assign: true);
        $admin = User::factory()->create();

        $answers = [];
        foreach ($questions as $i => $question) {
            $answers[$question->id] = $i === 0 ? 'D' : 'A';
        }

        $this->actingAs($studentUser, 'student')
            ->post(route('student.feedback.store', [$subject, $teacher]), ['answers' => $answers]);

        $this->actingAs($admin)
            ->get(route('course-feedback.reports.index', [
                'assignment_id' => $assignment->id,
                'subject_id' => $subject->id,
            ]))
            ->assertOk()
            ->assertDontSee('conic-gradient', false)
            ->assertSee('Strongly Agree')
            ->assertSee('Summary —')
            ->assertSee($subject->name)
            ->assertSee($questions[0]->body)
            ->assertSee('Student responses —')
            ->assertSee($student->full_name)
            ->assertSee($questions[0]->body);

        $this->actingAs($admin)
            ->get(route('course-feedback.reports.print', [
                'assignment_id' => $assignment->id,
                'teacher_user_id' => $teacher->id,
            ]))
            ->assertOk()
            ->assertSee('Course Feedback Report')
            ->assertSee('Student responses —')
            ->assertSee($student->full_name)
            ->assertSee('Print');

        $this->actingAs($admin)
            ->get(route('course-feedback.reports.print', [
                'assignment_id' => $assignment->id,
                'choice' => 'D',
            ]))
            ->assertOk()
            ->assertSee($student->full_name)
            ->assertSee($questions[0]->body);
    }

    public function test_admin_can_manage_questions_without_sort(): void
    {
        Institute::query()->create(['name' => 'Feedback Inst', 'code' => 'FBI']);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('course-feedback.questions.store'), [
                'questions' => [
                    ['body' => 'The teacher explains clearly.'],
                    ['body' => 'Materials are useful.'],
                ],
            ])
            ->assertRedirect(route('course-feedback.questions.index'));

        $this->assertDatabaseHas('course_feedback_questions', [
            'body' => 'The teacher explains clearly.',
            'is_active' => 1,
        ]);
        $this->assertDatabaseHas('course_feedback_questions', [
            'body' => 'Materials are useful.',
            'is_active' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('course-feedback.questions.create'))
            ->assertOk()
            ->assertSee('Add another')
            ->assertDontSee('Active (shown to students)');
    }

    public function test_feedback_nav_always_visible_with_pending_badge(): void
    {
        [, , , $studentUser] = $this->seedCourseFeedbackSetup(assign: false);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee(route('student.feedback.index'), false);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.feedback.index'))
            ->assertOk()
            ->assertSee('No feedback assigned');

        [, , , $studentUser2] = $this->seedCourseFeedbackSetup(assign: true, codeSuffix: '2');

        $this->actingAs($studentUser2, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee(route('student.feedback.index'), false)
            ->assertSee('ring-2 ring-white', false);
    }

    public function test_announcements_no_longer_have_feedback_flag(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('announcements.create'))
            ->assertOk()
            ->assertDontSee('Shows in the side menu');
    }

    public function test_assigning_feedback_creates_announcement_and_notification(): void
    {
        [$teacher, $batch, $subject, $studentUser, $student, $questions] = $this->seedCourseFeedbackSetup(assign: false);
        $admin = User::factory()->create();
        $expires = now()->addDays(7)->format('Y-m-d\TH:i');

        $this->actingAs($admin)
            ->post(route('course-feedback.assignments.store'), [
                'academic_year_id' => $batch->academic_year_id,
                'academic_level_id' => $batch->academic_level_id,
                'expires_at' => $expires,
            ])
            ->assertRedirect(route('course-feedback.assignments.index'));

        $assignment = CourseFeedbackAssignment::query()->first();
        $this->assertNotNull($assignment);
        $this->assertNotNull($assignment->announcement_id);
        $this->assertDatabaseHas('announcements', [
            'id' => $assignment->announcement_id,
            'type' => 'students',
            'title' => 'Course feedback — '.$assignment->displayTitle(),
        ]);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Course feedback', false);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.notifications'))
            ->assertOk()
            ->assertSee('Feedback')
            ->assertSee($assignment->displayTitle());
    }

    public function test_report_teacher_filter_only_for_dual_teacher_subject(): void
    {
        [$teacher, $batch, $subject, , , , $assignment] = $this->seedCourseFeedbackSetup(assign: true);
        $secondTeacher = User::factory()->teacher()->create(['name' => 'Second Dual Teacher']);
        $otherTeacher = User::factory()->teacher()->create(['name' => 'Other Subject Teacher']);
        $otherSubject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Other Law Subject',
        ]);
        $batch->subjects()->attach($otherSubject->id, [
            'teacher_name' => $otherTeacher->name,
            'teacher_user_id' => $otherTeacher->id,
        ]);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('course-feedback.reports.index', [
                'assignment_id' => $assignment->id,
                'subject_id' => $subject->id,
            ]))
            ->assertOk()
            ->assertDontSee('All teachers')
            ->assertDontSee($otherTeacher->name);

        $batch->subjects()->updateExistingPivot($subject->id, [
            'teacher_2_user_id' => $secondTeacher->id,
        ]);

        $this->actingAs($admin)
            ->get(route('course-feedback.reports.index', [
                'assignment_id' => $assignment->id,
                'subject_id' => $subject->id,
            ]))
            ->assertOk()
            ->assertSee('All teachers')
            ->assertSee($teacher->name)
            ->assertSee($secondTeacher->name)
            ->assertDontSee($otherTeacher->name);
    }

    /**
     * @return array{0: User, 1: Batch, 2: Subject, 3: User, 4: Student, 5: list<CourseFeedbackQuestion>, 6: ?CourseFeedbackAssignment}
     */
    private function seedCourseFeedbackSetup(bool $assign = true, string $codeSuffix = ''): array
    {
        $institute = Institute::query()->create([
            'name' => 'Feedback Inst'.$codeSuffix,
            'code' => 'FB'.$codeSuffix,
        ]);
        $year = AcademicYear::query()->create([
            'institute_id' => $institute->id,
            'title' => '2026-2027',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'is_current' => true,
        ]);
        $level = AcademicLevel::query()->create([
            'institute_id' => $institute->id,
            'name' => 'LLB Semester 1',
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
            'name' => 'Constitutional Law'.$codeSuffix,
        ]);
        $teacher = User::factory()->teacher()->create(['name' => 'Feedback Teacher'.$codeSuffix]);
        $batch->subjects()->attach($subject->id, [
            'teacher_name' => $teacher->name,
            'teacher_user_id' => $teacher->id,
        ]);

        $student = Student::query()->create([
            'institute_id' => $institute->id,
            'full_name' => 'Feedback Student'.$codeSuffix,
            'father_name' => 'Father',
            'gender' => 'male',
            'status' => 'active',
        ]);
        $studentUser = User::factory()->student()->create(['name' => $student->full_name]);
        $student->update(['user_id' => $studentUser->id]);
        StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $batch->id,
            'roll_no' => 'FB-'.$codeSuffix.'001',
            'status' => 'active',
            'enrolled_on' => now()->toDateString(),
        ]);

        $questions = [
            CourseFeedbackQuestion::query()->create([
                'institute_id' => $institute->id,
                'body' => 'The teacher explains concepts clearly.',
                'sort_order' => 0,
                'is_active' => true,
            ]),
            CourseFeedbackQuestion::query()->create([
                'institute_id' => $institute->id,
                'body' => 'Course materials are helpful.',
                'sort_order' => 0,
                'is_active' => true,
            ]),
        ];

        $assignment = null;
        if ($assign) {
            $assignment = CourseFeedbackAssignment::query()->create([
                'institute_id' => $institute->id,
                'academic_year_id' => $year->id,
                'academic_level_id' => $level->id,
                'is_open' => true,
                'assigned_at' => now(),
                'expires_at' => now()->addDays(14),
            ]);
        }

        return [$teacher, $batch, $subject, $studentUser, $student, $questions, $assignment];
    }
}
