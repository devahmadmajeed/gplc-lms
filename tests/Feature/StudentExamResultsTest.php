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
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentExamResultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_exam_results_with_fail_highlighting(): void
    {
        $this->seed(DatabaseSeeder::class);

        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $batch->update(['semester_term' => 'fall']);

        $instituteId = (int) Institute::query()->value('id');
        $passSubject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Portal Pass Subject',
            'code' => 'PPS1',
        ]);
        $failSubject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Portal Fail Subject',
            'code' => 'PFS1',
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
        $studentUser = User::factory()->create(['role' => 'student']);
        $student->update(['user_id' => $studentUser->id]);

        $this->seedMidTerm($instituteId, $batch, $passSubject, $student, 15.0);
        $this->seedMidTerm($instituteId, $batch, $failSubject, $student, 10.0);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.exam-results'))
            ->assertOk()
            ->assertSee('Exam results', false)
            ->assertSee('Portal Pass Subject', false)
            ->assertSee('Portal Fail Subject', false)
            ->assertSee('Pass', false)
            ->assertSee('Fail', false)
            ->assertSee('Unsatisfactory', false)
            ->assertSee('bg-red-50/90', false)
            ->assertSee('>Total</td>', false)
            ->assertSee('40', false)
            ->assertSee('25', false);
    }

    public function test_student_sees_current_semester_subjects_without_marks(): void
    {
        $this->seed(DatabaseSeeder::class);

        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Unmarked Subject',
            'code' => 'UMS1',
        ]);
        $batch->subjects()->attach($subject->id, ['teacher_user_id' => null]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);
        $studentUser = User::factory()->create(['role' => 'student']);
        $student->update(['user_id' => $studentUser->id]);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.exam-results'))
            ->assertOk()
            ->assertSee('Unmarked Subject', false)
            ->assertDontSee('Published Mid Term marks', false);
    }

    public function test_student_sees_previous_semester_exam_results_after_transfer(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pastBatch = Batch::query()->where('is_active', true)->firstOrFail();
        $pastBatch->update(['semester_term' => 'fall']);
        $instituteId = (int) Institute::query()->value('id');
        $pastSubject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Previous Mid Subject',
            'code' => 'PMS1',
        ]);
        $pastBatch->subjects()->attach($pastSubject->id, ['teacher_user_id' => null]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $pastBatch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);
        $studentUser = User::factory()->create(['role' => 'student']);
        $student->update(['user_id' => $studentUser->id]);

        $this->seedMidTerm($instituteId, $pastBatch, $pastSubject, $student, 16.0);

        $currentBatch = Batch::query()->create([
            'institute_id' => $pastBatch->institute_id,
            'academic_year_id' => $pastBatch->academic_year_id,
            'academic_level_id' => $pastBatch->academic_level_id,
            'semester_term' => 'spring',
            'name' => 'Promoted Section',
            'is_active' => true,
        ]);
        $currentSubject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Current Mid Subject',
            'code' => 'CMS1',
        ]);
        $currentBatch->subjects()->attach($currentSubject->id, ['teacher_user_id' => null]);

        $enrollment->update([
            'status' => 'transferred',
            'left_on' => '2025-08-31',
        ]);
        StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $currentBatch->id,
            'roll_no' => $enrollment->roll_no,
            'status' => 'active',
            'enrolled_on' => '2025-09-01',
            'left_on' => null,
        ]);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.exam-results'))
            ->assertOk()
            ->assertSee('Previous Mid Subject', false)
            ->assertSee('Previous semester', false)
            ->assertSee('Current Mid Subject', false)
            ->assertSee('16', false);
    }

    private function seedMidTerm(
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
