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

class AwardingSheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_awarding_sheet_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('awarding-sheets.index'))
            ->assertOk()
            ->assertSee('Awarding sheet', false)
            ->assertSee('Print Mid Term awarding sheet', false);
    }

    public function test_awarding_sheet_print_shows_sr_roll_name_and_obtained(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $batch->update(['semester_term' => 'fall']);

        $instituteId = (int) $batch->institute_id;
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Award Law',
            'code' => 'AL101',
        ]);
        $batch->subjects()->attach([$subject->id => ['teacher_user_id' => null]]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        $batch->refresh()->load('academicYear');
        $service = app(\App\Services\ResultCardService::class);
        $examLabel = $service->examLabel(
            $service->defaultExamTerm($batch),
            $service->defaultExamYear($batch),
        );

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
            'obtained_mid_term' => 15.5,
            'cells' => ['mid_term' => 15.5],
            'total_weighted' => 15.5,
        ]);

        $institute = Institute::query()->findOrFail($instituteId);
        $instituteName = filled($institute->brand_display_name)
            ? (string) $institute->brand_display_name
            : (string) $institute->name;

        $this->actingAs($admin)
            ->get(route('awarding-sheets.print', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
            ]))
            ->assertOk()
            ->assertSee($instituteName, false)
            ->assertSee($batch->displayLabel(), false)
            ->assertSee('Subject: '.$subject->name, false)
            ->assertSee($examLabel, false)
            ->assertSee('Sr No.', false)
            ->assertSee('Roll No.', false)
            ->assertSee('Obtained marks', false)
            ->assertSee($student->full_name, false)
            ->assertSee('Sign of Sub Examiner', false)
            ->assertSee('Sign and Stamp of Principal', false);
    }

    public function test_admin_can_save_exam_settings_mid_term_pass_mark(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $this->actingAs($admin)
            ->put(route('exam-settings.update'), [
                'mid_term_pass_mark' => 14.5,
            ])
            ->assertRedirect(route('exam-settings.index'));

        $this->assertSame('14.50', (string) $institute->fresh()->mid_term_pass_mark);

        $this->actingAs($admin)
            ->get(route('exam-settings.index'))
            ->assertOk()
            ->assertSee('Mid Term passing marks', false)
            ->assertSee('Exam settings', false);
    }
}
