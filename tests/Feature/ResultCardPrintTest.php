<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Institute;
use App\Models\SessionalMarksheet;
use App\Models\SessionalMarksheetEntry;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\Subject;
use App\Models\User;
use App\Services\ResultCardService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResultCardPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_mid_term_pass_mark_from_institute_settings(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $batch->update(['semester_term' => 'fall']);

        $institute = Institute::query()->findOrFail($batch->institute_id);
        $institute->update(['mid_term_pass_mark' => 16]);

        $subject = Subject::query()->create([
            'institute_id' => $institute->id,
            'name' => 'Jurisprudence',
            'code' => 'JU301',
        ]);
        $batch->subjects()->attach([$subject->id => ['teacher_user_id' => null]]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        $this->seedMidTermMarksheet((int) $institute->id, $batch, $subject, $student, 15.0);

        $this->actingAs($admin)
            ->get(route('result-cards.print', [
                'batch_id' => $batch->id,
                'student_id' => $student->id,
            ]))
            ->assertOk()
            ->assertSee('Fail', false)
            ->assertSee('Unsatisfactory', false);
    }

    public function test_admin_can_open_result_cards_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('result-cards.index'))
            ->assertRedirect(route('mid-term-results.index').'#generate-result-cards');

        $this->actingAs($admin)
            ->get(route('mid-term-results.index'))
            ->assertOk()
            ->assertSee('Mid Term results', false)
            ->assertSee('Generate Individual', false)
            ->assertSee('Generate Section', false)
            ->assertSee('Full Report', false)
            ->assertSee('Exam title on card', false);
    }

    public function test_print_uses_custom_exam_label_when_provided(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $batch->update(['semester_term' => 'fall']);

        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Custom Label Law',
            'code' => 'CLL1',
        ]);
        $batch->subjects()->attach($subject->id, ['teacher_user_id' => null]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);
        $this->seedMidTermMarksheet($instituteId, $batch, $subject, $student, 15.0);

        $this->actingAs($admin)
            ->get(route('result-cards.print', [
                'batch_id' => $batch->id,
                'student_id' => $student->id,
                'exam_label' => 'Mid Term Spring 2026',
            ]))
            ->assertOk()
            ->assertSee('Mid Term Spring 2026', false);
    }

    public function test_section_result_cards_show_pass_fail_and_overall_remarks(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $batch->update(['semester_term' => 'fall']);

        $instituteId = (int) Institute::query()->value('id');
        $passSubject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Constitutional Law',
            'code' => 'CL201',
        ]);
        $failSubject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Criminal Law',
            'code' => 'CR201',
        ]);
        $batch->subjects()->attach([
            $passSubject->id => ['teacher_user_id' => null],
            $failSubject->id => ['teacher_user_id' => null],
        ]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);
        $student->update(['father_name' => 'Test Father']);

        $this->seedMidTermMarksheet($instituteId, $batch, $passSubject, $student, 15.0);
        $this->seedMidTermMarksheet($instituteId, $batch, $failSubject, $student, 10.0);

        $batch->refresh()->load('academicYear');
        $service = app(ResultCardService::class);
        $examLabel = $service->examLabel(
            $service->defaultExamTerm($batch),
            $service->defaultExamYear($batch),
        );

        $this->actingAs($admin)
            ->get(route('result-cards.print', [
                'batch_id' => $batch->id,
            ]))
            ->assertOk()
            ->assertSee('Result Card', false)
            ->assertSee($examLabel, false)
            ->assertSee($student->full_name, false)
            ->assertSee('Test Father', false)
            ->assertSee('Constitutional Law', false)
            ->assertSee('Criminal Law', false)
            ->assertSee('Pass', false)
            ->assertSee('Fail', false)
            ->assertSee('Unsatisfactory', false)
            ->assertSee('Admin Officer', false)
            ->assertSee('Principal', false)
            ->assertSee('>Total</td>', false);
    }

    public function test_result_card_print_shows_totals_row_for_individual_and_batch(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $batch->update(['semester_term' => 'fall']);
        $batch->subjects()->detach();

        $instituteId = (int) Institute::query()->value('id');
        $subjectA = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Totals Subject A',
            'code' => 'TSA1',
        ]);
        $subjectB = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Totals Subject B',
            'code' => 'TSB1',
        ]);
        $batch->subjects()->attach([
            $subjectA->id => ['teacher_user_id' => null],
            $subjectB->id => ['teacher_user_id' => null],
        ]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        $this->seedMidTermMarksheet($instituteId, $batch, $subjectA, $student, 15.0);
        $this->seedMidTermMarksheet($instituteId, $batch, $subjectB, $student, 10.0);

        $this->actingAs($admin)
            ->get(route('result-cards.print', [
                'batch_id' => $batch->id,
                'student_id' => $student->id,
            ]))
            ->assertOk()
            ->assertSee('>Total</td>', false)
            ->assertSee('40', false)
            ->assertSee('25', false);

        $this->actingAs($admin)
            ->get(route('result-cards.print', [
                'batch_id' => $batch->id,
            ]))
            ->assertOk()
            ->assertSee('>Total</td>', false)
            ->assertSee('40', false)
            ->assertSee('25', false);
    }

    public function test_all_pass_shows_satisfactory(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();

        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Contract Law',
            'code' => 'CT301',
        ]);
        $batch->subjects()->attach($subject->id, ['teacher_user_id' => null]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        $this->seedMidTermMarksheet($instituteId, $batch, $subject, $student, 14.0);

        $batch->update(['semester_term' => 'spring']);
        $batch->refresh()->load('academicYear');
        $service = app(ResultCardService::class);
        $examLabel = $service->examLabel(
            $service->defaultExamTerm($batch),
            $service->defaultExamYear($batch),
        );

        $this->actingAs($admin)
            ->get(route('result-cards.print', [
                'batch_id' => $batch->id,
            ]))
            ->assertOk()
            ->assertSee($examLabel, false)
            ->assertSee('Pass', false)
            ->assertSee('Overall remarks', false)
            ->assertSee('Satisfactory', false);
    }

    public function test_individual_result_card_prints_only_selected_student(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();

        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Torts',
            'code' => 'TR401',
        ]);
        $batch->subjects()->attach($subject->id, ['teacher_user_id' => null]);

        $enrollments = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->limit(2)
            ->get();
        $this->assertGreaterThanOrEqual(2, $enrollments->count());

        $first = Student::query()->findOrFail($enrollments[0]->student_id);
        $second = Student::query()->findOrFail($enrollments[1]->student_id);
        $this->seedMidTermMarksheet($instituteId, $batch, $subject, $first, 15.0);

        $this->actingAs($admin)
            ->get(route('result-cards.print', [
                'batch_id' => $batch->id,
                'student_id' => $first->id,
            ]))
            ->assertOk()
            ->assertSee($first->full_name, false)
            ->assertDontSee($second->full_name, false);
    }

    public function test_student_search_returns_matching_rows(): void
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
            ->getJson(route('result-cards.students', [
                'q' => $student->full_name,
            ]))
            ->assertOk()
            ->assertJsonFragment([
                'student_id' => $student->id,
                'batch_id' => (int) $batch->id,
            ]);
    }

    public function test_result_cards_prefer_teacher_sheet_with_mid_term_over_empty_official(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $batch->subjects()->detach();

        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Law of Torts',
            'code' => 'LTFIX',
        ]);
        $batch->subjects()->attach([$subject->id => ['teacher_user_id' => $teacher->id]]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        // Legacy empty official sheet (owner=0) — previously blocked result cards.
        $official = SessionalMarksheet::query()->create([
            'institute_id' => $instituteId,
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'owner_teacher_user_id' => SessionalMarksheet::FINAL_OWNER_ID,
            'is_final' => true,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'total_assignment_1' => 1.5,
            'total_assignment_2' => 1.5,
            'total_quiz_1' => 1.5,
            'total_quiz_2' => 1.5,
            'total_presentation' => 2.0,
            'total_mid_term' => 20.0,
        ]);
        SessionalMarksheetEntry::query()->create([
            'sessional_marksheet_id' => $official->id,
            'student_id' => $student->id,
            'obtained_mid_term' => null,
            'cells' => [
                'assignment_1' => null,
                'mid_term' => null,
                'attendance' => 1.5,
            ],
            'total_weighted' => 1.5,
        ]);

        // Teacher sheet with the real Mid Term marks (what the marksheet UI saves).
        $teacherSheet = SessionalMarksheet::query()->create([
            'institute_id' => $instituteId,
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'owner_teacher_user_id' => $teacher->id,
            'is_final' => true,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'total_assignment_1' => 1.5,
            'total_assignment_2' => 1.5,
            'total_quiz_1' => 1.5,
            'total_quiz_2' => 1.5,
            'total_presentation' => 2.0,
            'total_mid_term' => 20.0,
        ]);
        SessionalMarksheetEntry::query()->create([
            'sessional_marksheet_id' => $teacherSheet->id,
            'student_id' => $student->id,
            'obtained_mid_term' => 17,
            'cells' => ['mid_term' => 17],
            'total_weighted' => 17,
        ]);

        $this->actingAs($admin)
            ->get(route('result-cards.print', [
                'batch_id' => $batch->id,
                'student_id' => $student->id,
            ]))
            ->assertOk()
            ->assertSee('Law of Torts', false)
            ->assertSee('17', false)
            ->assertSee('Pass', false);
    }

    public function test_result_cards_prefer_most_recently_updated_sheet(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $batch->subjects()->detach();

        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Criminal Law',
            'code' => 'CLFIX',
        ]);
        $batch->subjects()->attach([$subject->id => ['teacher_user_id' => $teacher->id]]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        // Older official sheet — stale Absent / lower mark must lose to newer data.
        $official = SessionalMarksheet::query()->create([
            'institute_id' => $instituteId,
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'owner_teacher_user_id' => SessionalMarksheet::FINAL_OWNER_ID,
            'is_final' => true,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'total_assignment_1' => 1.5,
            'total_assignment_2' => 1.5,
            'total_quiz_1' => 1.5,
            'total_quiz_2' => 1.5,
            'total_presentation' => 2.0,
            'total_mid_term' => 20.0,
        ]);
        $official->forceFill(['updated_at' => now()->subDay()])->saveQuietly();
        SessionalMarksheetEntry::query()->create([
            'sessional_marksheet_id' => $official->id,
            'student_id' => $student->id,
            'obtained_mid_term' => null,
            'cells' => [
                'mid_term' => null,
                'mid_term_absent' => true,
            ],
            'total_weighted' => 0,
        ]);

        $teacherSheet = SessionalMarksheet::query()->create([
            'institute_id' => $instituteId,
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'owner_teacher_user_id' => $teacher->id,
            'is_final' => true,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'total_assignment_1' => 1.5,
            'total_assignment_2' => 1.5,
            'total_quiz_1' => 1.5,
            'total_quiz_2' => 1.5,
            'total_presentation' => 2.0,
            'total_mid_term' => 20.0,
        ]);
        $teacherSheet->forceFill(['updated_at' => now()])->saveQuietly();
        SessionalMarksheetEntry::query()->create([
            'sessional_marksheet_id' => $teacherSheet->id,
            'student_id' => $student->id,
            'obtained_mid_term' => 13,
            'cells' => ['mid_term' => 13, 'mid_term_absent' => false],
            'total_weighted' => 13,
        ]);

        $studentUser = User::factory()->create(['role' => 'student']);
        $student->update(['user_id' => $studentUser->id]);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.exam-results'))
            ->assertOk()
            ->assertSee('Criminal Law', false)
            ->assertSee('13', false)
            ->assertSee('Pass', false)
            ->assertDontSee('Absent', false);

        $this->actingAs($admin)
            ->get(route('result-cards.print', [
                'batch_id' => $batch->id,
                'student_id' => $student->id,
            ]))
            ->assertOk()
            ->assertSee('Criminal Law', false)
            ->assertSee('13', false)
            ->assertDontSee('Absent', false);
    }

    private function seedMidTermMarksheet(
        int $instituteId,
        Batch $batch,
        Subject $subject,
        Student $student,
        float $midTerm,
    ): void {
        $marksheet = SessionalMarksheet::query()->create([
            'institute_id' => $instituteId,
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'total_assignment_1' => 1.5,
            'total_assignment_2' => 1.5,
            'total_quiz_1' => 1.5,
            'total_quiz_2' => 1.5,
            'total_presentation' => 2.0,
            'total_mid_term' => 20.0,
        ]);

        SessionalMarksheetEntry::query()->create([
            'sessional_marksheet_id' => $marksheet->id,
            'student_id' => $student->id,
            'obtained_mid_term' => $midTerm,
            'cells' => ['mid_term' => $midTerm],
            'total_weighted' => $midTerm,
        ]);
    }
}
