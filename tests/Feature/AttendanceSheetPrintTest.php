<?php

namespace Tests\Feature;

use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Models\StudentBatchEnrollment;
use App\Models\Subject;
use App\Models\User;
use App\Services\AttendanceMonthlySheetService;
use App\Support\AttendanceSheetHeading;
use App\Support\StudentRoll;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AttendanceSheetPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_print_blank_and_marked_monthly_sheets(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();

        $blankResponse = $this->actingAs($admin)
            ->get(route('attendance.sheets.print', [
                'batch_id' => $batch->id,
                'month' => now()->format('Y-m'),
                'sheet_type' => 'blank',
            ]))
            ->assertOk()
            ->assertSee(AttendanceSheetHeading::title($batch), false)
            ->assertSee(AttendanceSheetHeading::subjectSection($batch, null), false)
            ->assertDontSee('Period:', false)
            ->assertDontSee('Key:');

        $blankSheet = app(AttendanceMonthlySheetService::class)->build(
            $batch,
            (int) now()->year,
            (int) now()->month,
            false,
            null,
            true,
        );
        $this->assertCount(AttendanceMonthlySheetService::PRINT_BLANK_COLUMN_COUNT, $blankSheet['columns']);
        $this->assertSame('', $blankSheet['columns'][0]['header']);

        $blankHtml = $blankResponse->getContent();
        $colsPerPage = AttendanceMonthlySheetService::PRINT_BLANK_COLUMN_COUNT + 2;
        $pageCount = substr_count($blankHtml, 'class="sheet-page sheet-page--fit"');
        $this->assertGreaterThan(0, $pageCount);
        $this->assertSame($colsPerPage * $pageCount, substr_count($blankHtml, '<col '));
        $blankResponse->assertSee(AttendanceSheetHeading::monthYear($blankSheet['monthLabel']), false);
        $blankResponse->assertDontSee('Period:', false);
        $blankResponse->assertSee('font-size: 26pt', false);
        $blankResponse->assertSee('font-size: 18pt', false);
        $blankResponse->assertSee('font-size: 11pt', false);
        $blankResponse->assertSee('font-size: 12pt', false);
        $blankResponse->assertSee('Roll Number', false);
        $blankResponse->assertSee("Student's Name", false);
        $blankResponse->assertSee('Times New Roman', false);
        $blankResponse->assertSee('A4 portrait', false);

        $session = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $batch->subjects()->value('subjects.id'),
            'session_on' => now()->startOfMonth()->toDateString(),
            'notes' => null,
        ]);

        $studentId = $batch->activeEnrollments()->value('student_id');
        if ($studentId) {
            AttendanceEntry::query()->create([
                'attendance_session_id' => $session->id,
                'student_id' => $studentId,
                'status' => AttendanceEntry::PRESENT,
            ]);
        }

        $sessionDate = now()->startOfMonth();
        $expectedHeader = $sessionDate->format('d');

        $this->actingAs($admin)
            ->get(route('attendance.sheets.print', [
                'batch_id' => $batch->id,
                'month' => now()->format('Y-m'),
                'sheet_type' => 'marked',
            ]))
            ->assertOk()
            ->assertSee($expectedHeader);

        $markedSheet = app(AttendanceMonthlySheetService::class)->build(
            $batch,
            (int) now()->year,
            (int) now()->month,
            true,
            null,
            true,
        );
        $this->assertCount(1, $markedSheet['columns']);
        $this->assertSame($expectedHeader, $markedSheet['columns'][0]['header']);
        $this->assertSame($sessionDate->toDateString(), $markedSheet['columns'][0]['key']);
    }

    public function test_print_sheet_pairs_each_roll_with_the_correct_student(): void
    {
        $this->seed(DatabaseSeeder::class);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();

        $sheet = app(AttendanceMonthlySheetService::class)->build(
            $batch,
            (int) now()->year,
            (int) now()->month,
            false,
            null,
            true,
        );

        $this->assertNotEmpty($sheet['students']);

        foreach ($sheet['students'] as $row) {
            $enrollment = StudentBatchEnrollment::query()
                ->where('batch_id', $batch->id)
                ->where('student_id', $row['student_id'])
                ->where('status', 'active')
                ->whereNull('left_on')
                ->with('student')
                ->orderByDesc('id')
                ->first();

            $this->assertNotNull($enrollment);
            $this->assertSame(StudentRoll::display($enrollment->roll_no), $row['roll']);
            $this->assertSame($enrollment->student?->full_name, $row['name']);
        }
    }

    public function test_only_admin_can_access_attendance_sheet_print_routes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $query = [
            'batch_id' => $batch->id,
            'month' => now()->format('Y-m'),
            'sheet_type' => 'blank',
        ];

        $teacher = User::factory()->create(['role' => 'teacher']);
        $assistant = User::factory()->create(['role' => 'assistant']);

        $this->get(route('attendance.sheets', $query))
            ->assertRedirect(route('login'));

        $this->actingAs($teacher, 'teacher')
            ->get(route('attendance.sheets', $query))
            ->assertRedirect(route('teacher.dashboard'));

        $this->actingAs($assistant, 'admin')
            ->get(route('attendance.sheets', $query))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($assistant, 'admin')
            ->get(route('attendance.sheets.print', $query))
            ->assertRedirect(route('dashboard'));

        $this->assertFalse(Route::has('teacher.attendance.sheets'));
        $this->assertFalse(Route::has('teacher.attendance.sheets.print'));
    }

    public function test_marked_print_sheet_only_includes_days_with_saved_attendance(): void
    {
        $this->seed(DatabaseSeeder::class);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $month = Carbon::create(2026, 3, 1);
        $markedDay = $month->copy()->day(5);
        $unmarkedDay = $month->copy()->day(12);

        AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $batch->subjects()->value('subjects.id'),
            'session_on' => $markedDay->toDateString(),
        ]);

        AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $batch->subjects()->value('subjects.id'),
            'session_on' => $unmarkedDay->toDateString(),
        ]);

        $sheet = app(AttendanceMonthlySheetService::class)->build(
            $batch,
            2026,
            3,
            true,
            null,
            true,
        );

        $this->assertCount(0, $sheet['columns']);
    }

    public function test_all_subjects_prints_one_sheet_for_each_subject(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();

        $reasoning = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Quantitative Reasoning-||',
            'sort_order' => 1,
        ]);
        $english = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'English',
            'sort_order' => 2,
        ]);
        $batch->subjects()->sync([$reasoning->id, $english->id]);

        $html = $this->actingAs($admin)
            ->get(route('attendance.sheets.print', [
                'batch_id' => $batch->id,
                'month' => now()->format('Y-m'),
                'sheet_type' => 'blank',
            ]))
            ->assertOk()
            ->assertSee(AttendanceSheetHeading::subjectSection($batch, $reasoning->name), false)
            ->assertSee(AttendanceSheetHeading::subjectSection($batch, $english->name), false)
            ->getContent();

        $this->assertGreaterThanOrEqual(2, substr_count($html, 'class="sheet-page sheet-page--fit"'));
        $this->assertSame(
            'Quantitative Reasoning-Ⅱ '.AttendanceSheetHeading::sectionLabel($batch->name),
            AttendanceSheetHeading::subjectSection($batch, $reasoning->name),
        );
    }
}
