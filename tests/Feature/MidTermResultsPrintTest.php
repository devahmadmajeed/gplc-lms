<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\SessionalMarksheet;
use App\Models\SessionalMarksheetEntry;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MidTermResultsPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_print_mid_term_section_report(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();

        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Constitutional Law',
            'code' => 'CL501',
        ]);
        $batch->subjects()->attach([$subject->id => ['teacher_user_id' => null]]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        $marksheet = SessionalMarksheet::query()->create([
            'institute_id' => $batch->institute_id,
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
            'sessional_marksheet_id' => $marksheet->id,
            'student_id' => $student->id,
            'obtained_mid_term' => 16,
            'cells' => ['mid_term' => 16],
            'total_weighted' => 16,
        ]);

        $this->actingAs($admin)
            ->get(route('mid-term-results.print', ['batch_id' => $batch->id]))
            ->assertOk()
            ->assertSee('Mid Term Result Report', false)
            ->assertSee('A4 landscape', false)
            ->assertSee('Passing marks', false)
            ->assertDontSee('>Total marks<', false)
            ->assertSee('Constitutional Law', false)
            ->assertSee($student->full_name, false)
            ->assertSee('Total', false)
            ->assertSee('Remarks', false)
            ->assertSee('Satisfactory', false)
            ->assertSee('16', false);

        $this->actingAs($admin)
            ->get(route('mid-term-results.index', ['batch_id' => $batch->id]))
            ->assertOk()
            ->assertSee('Full Report', false)
            ->assertSee('Generate Individual', false)
            ->assertSee('Generate Section', false)
            ->assertSee('Generate all result cards', false);
    }

    public function test_mid_term_print_respects_status_and_gender_filters(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();

        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Filter Law',
            'code' => 'FL701',
        ]);
        $batch->subjects()->attach([$subject->id => ['teacher_user_id' => null]]);

        $enrollments = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->orderBy('id')
            ->take(2)
            ->get();
        $this->assertGreaterThanOrEqual(2, $enrollments->count());

        $passStudent = Student::query()->findOrFail($enrollments[0]->student_id);
        $failStudent = Student::query()->findOrFail($enrollments[1]->student_id);
        $passStudent->update(['gender' => 'male']);
        $failStudent->update(['gender' => 'female']);

        $marksheet = SessionalMarksheet::query()->create([
            'institute_id' => $batch->institute_id,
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
            'sessional_marksheet_id' => $marksheet->id,
            'student_id' => $passStudent->id,
            'obtained_mid_term' => 16,
            'cells' => ['mid_term' => 16],
            'total_weighted' => 16,
        ]);
        SessionalMarksheetEntry::query()->create([
            'sessional_marksheet_id' => $marksheet->id,
            'student_id' => $failStudent->id,
            'obtained_mid_term' => 8,
            'cells' => ['mid_term' => 8],
            'total_weighted' => 8,
        ]);

        $this->actingAs($admin)
            ->get(route('mid-term-results.print', [
                'batch_id' => $batch->id,
                'status' => 'unsatisfactory',
                'gender' => 'female',
            ]))
            ->assertOk()
            ->assertSee('Filter', false)
            ->assertSee('Unsatisfactory', false)
            ->assertSee('Female', false)
            ->assertSee($failStudent->full_name, false)
            ->assertDontSee($passStudent->full_name, false);
    }
}
