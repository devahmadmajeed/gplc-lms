<?php

namespace Tests\Feature;

use App\Models\AttendanceEntry;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Models\Institute;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\Subject;
use App\Models\SessionalMarksheet;
use App\Models\SessionalMarksheetEntry;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionalMarksheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_sessional_marksheet_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('marksheets.index'))
            ->assertOk()
            ->assertSee('Sessional marksheet', false);
    }

    public function test_admin_nav_includes_exam_as_top_level_parent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $html = $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Sessional &amp; Mid Sheet', $html);
        $this->assertStringContainsString('Mid Term results', $html);
        $this->assertStringContainsString(route('marksheets.index'), $html);
        $this->assertStringContainsString(route('mid-term-results.index'), $html);

        $examBlocks = collect(config('lms.admin_nav'))
            ->filter(fn (array $block): bool => ($block['id'] ?? '') === 'exam')
            ->values();
        $this->assertCount(1, $examBlocks);
        $this->assertSame('accordion', $examBlocks->first()['type'] ?? null);
        $this->assertSame('Exam', $examBlocks->first()['label'] ?? null);
    }

    public function test_loaded_marksheet_shows_teacher_not_mid_term_passing_marks(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Marksheet Teacher Name']);
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Mid Term Display Law',
            'code' => 'MT401',
        ]);
        $batch->subjects()->syncWithoutDetaching([$subject->id => ['teacher_user_id' => $teacher->id]]);

        Institute::query()->whereKey($batch->institute_id)->update(['mid_term_pass_mark' => 14]);

        $this->actingAs($admin)
            ->get(route('marksheets.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'sheet' => $teacher->id,
            ]))
            ->assertOk()
            ->assertDontSee('Mid Term passing marks:', false)
            ->assertSee('Teacher:', false)
            ->assertSee('Marksheet Teacher Name', false);

        $this->actingAs($admin)
            ->get(route('marksheets.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'sheet' => 'final',
            ]))
            ->assertOk()
            ->assertSee('Teacher:', false)
            ->assertSee('Marksheet Teacher Name', false)
            ->assertSee('Save marks', false)
            ->assertDontSee('Teacher sheet (view only)', false);
    }

    public function test_loaded_marksheet_keeps_subject_selected_in_filter(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Sticky Subject Select',
            'code' => 'SSS1',
        ]);
        $batch->subjects()->syncWithoutDetaching([$subject->id => ['teacher_user_id' => $teacher->id]]);

        $html = $this->actingAs($admin)
            ->get(route('marksheets.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
            ]))
            ->assertOk()
            ->assertSee('Sticky Subject Select', false)
            ->assertSee('id="marksheet-subject-id"', false)
            ->assertSee('refillSubjects(true)', false)
            ->getContent();

        $this->assertStringContainsString(
            'const initialSubjectId = '.json_encode((string) $subject->id),
            $html,
        );
        $this->assertStringContainsString(
            'const initialBatchId = '.json_encode((string) $batch->id),
            $html,
        );
    }

    public function test_admin_can_edit_single_teacher_marksheet(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->with(['academicLevel', 'academicYear'])->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Single Sheet Teacher']);
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Admin Editable Subject',
            'code' => 'AES1',
        ]);
        $batch->subjects()->syncWithoutDetaching([$subject->id => ['teacher_user_id' => $teacher->id]]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $studentId = (int) $enrollment->student_id;

        $this->actingAs($teacher, 'teacher')
            ->post(route('teacher.marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $studentId => ['assignment_1' => 1.0, 'mid_term' => 12],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'sheet' => (string) $teacher->id,
                'marks' => [
                    $studentId => ['assignment_1' => 1.5, 'mid_term' => 18],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, SessionalMarksheet::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->count());

        $sheet = SessionalMarksheet::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->where('owner_teacher_user_id', $teacher->id)
            ->firstOrFail();

        $this->assertTrue((bool) $sheet->is_final);

        $entry = $sheet->entries()->where('student_id', $studentId)->firstOrFail();
        $this->assertEquals(1.5, (float) $entry->obtained_assignment_1);
        $this->assertEquals(18.0, (float) $entry->obtained_mid_term);
    }

    public function test_teacher_can_open_sessional_marksheet_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();

        $this->attachTeacherToBatch($teacher, $batch);

        $this->actingAs($teacher, 'teacher')
            ->get(route('teacher.marksheets.index'))
            ->assertOk()
            ->assertSee('Sessional marksheet', false)
            ->assertDontSee('Total marks for each component', false);
    }

    public function test_printable_sheet_shows_weighted_percentages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subject = $this->attachTeacherToBatch($teacher, $batch);
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        $response = $this->actingAs($teacher, 'teacher')
            ->post(route('teacher.marksheets.print'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $student->id => [
                        'assignment_1' => 1.35,
                        'assignment_2' => 1.5,
                        'quiz_1' => 1.2,
                        'quiz_2' => 1.05,
                        'presentation' => 1.8,
                        'mid_term' => 16,
                    ],
                ],
            ])
            ->assertOk()
            ->assertSee('Sessional Marksheet', false)
            ->assertSee('Teacher:', false)
            ->assertSee($teacher->name, false)
            ->assertSee('Period:', false)
            ->assertDontSee('Mid Term passing marks:', false)
            ->assertSee($student->full_name, false)
            ->assertSee('>Total</th>', false)
            ->assertDontSee('>30%</th>', false);

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertStringContainsString('1.35', $html);
        $this->assertStringNotContainsString('1.35%', $html);
        $this->assertMatchesRegularExpression('/class="c-total">\d+(?:\.\d+)?<\/td>/', $html);
        $this->assertDoesNotMatchRegularExpression('/class="c-total">\d+(?:\.\d+)?%<\/td>/', $html);
        $this->assertDoesNotMatchRegularExpression('/>\s*(?:1\.35|1\.5|1\.2|1\.05|1\.8|16)%\s*<\/td>/', $html);

        $this->assertDatabaseHas('sessional_marksheets', [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
        ]);
        $this->assertDatabaseHas('sessional_marksheets', [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'owner_teacher_user_id' => $teacher->id,
            'is_final' => 1,
        ]);
    }

    public function test_attendance_uses_all_semester_sessions_for_subject(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $batch->update([
            'semester_starts_on' => '2026-01-01',
            'semester_ends_on' => '2026-06-30',
        ]);
        $subject = $this->attachTeacherToBatch($teacher, $batch);
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        $inSemester = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'session_on' => '2026-02-15',
            'created_by_user_id' => $teacher->id,
        ]);
        AttendanceEntry::query()->create([
            'attendance_session_id' => $inSemester->id,
            'student_id' => $student->id,
            'status' => AttendanceEntry::PRESENT,
        ]);

        $outOfSemester = AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'session_on' => '2025-12-01',
            'created_by_user_id' => $teacher->id,
        ]);
        AttendanceEntry::query()->create([
            'attendance_session_id' => $outOfSemester->id,
            'student_id' => $student->id,
            'status' => AttendanceEntry::PRESENT,
        ]);

        $this->actingAs($teacher, 'teacher')
            ->post(route('teacher.marksheets.print'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $student->id => [
                        'mid_term' => 16,
                    ],
                ],
            ])
            ->assertOk()
            ->assertSee('>2</td>', false)
            ->assertDontSee('>2%</td>', false);

        $entry = SessionalMarksheet::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->firstOrFail()
            ->entries()
            ->where('student_id', $student->id)
            ->firstOrFail();

        $this->assertSame(100.0, (float) $entry->attendance_pct);
    }

    public function test_print_rejects_marks_above_component_weight(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subject = $this->attachTeacherToBatch($teacher, $batch);
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        $this->actingAs($teacher, 'teacher')
            ->from(route('teacher.marksheets.index'))
            ->post(route('teacher.marksheets.print'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $student->id => [
                        'assignment_1' => 1.6,
                    ],
                ],
            ])
            ->assertSessionHasErrors("marks.{$student->id}.assignment_1");
    }

    public function test_student_sees_own_sessional_marks_on_academic_record(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subject = $this->attachTeacherToBatch($teacher, $batch);
        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);
        $studentUser = User::factory()->create(['role' => 'student']);
        $student->update(['user_id' => $studentUser->id]);

        $this->actingAs($teacher, 'teacher')
            ->post(route('teacher.marksheets.print'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $student->id => [
                        'assignment_1' => 1.35,
                        'assignment_2' => 1.5,
                        'quiz_1' => 1.2,
                        'quiz_2' => 1.05,
                        'presentation' => 1.8,
                        'mid_term' => 16,
                    ],
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('sessional_marksheets', [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'owner_teacher_user_id' => $teacher->id,
            'is_final' => 1,
        ]);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.academic-record'))
            ->assertOk()
            ->assertSee('Academic record', false)
            ->assertSee($batch->displayLabel(), false)
            ->assertSee($subject->name, false)
            ->assertSee('1.35', false)
            ->assertDontSee('1.35%', false)
            ->assertDontSee('16%', false)
            ->assertSee('22.9', false)
            ->assertDontSee('22.9%', false)
            ->assertDontSee('22.90%', false)
            ->assertDontSee('>30%</th>', false);

        $otherStudent = Student::query()
            ->where('id', '!=', $student->id)
            ->where('institute_id', $student->institute_id)
            ->firstOrFail();
        $otherUser = User::factory()->create(['role' => 'student']);
        $otherStudent->update(['user_id' => $otherUser->id]);

        $this->actingAs($otherUser, 'student')
            ->get(route('student.academic-record'))
            ->assertOk()
            ->assertDontSee('1.35%', false);
    }

    public function test_academic_record_shows_one_row_per_subject_when_duplicate_sheets_exist(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $batch->subjects()->detach();

        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Law of Torts',
            'code' => 'LOTDUP',
        ]);
        $batch->subjects()->attach([$subject->id => ['teacher_user_id' => $teacher->id]]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);
        $studentUser = User::factory()->create(['role' => 'student']);
        $student->update(['user_id' => $studentUser->id]);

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
            'obtained_mid_term' => 10,
            'cells' => ['mid_term' => 10, 'assignment_1' => 1],
            'total_weighted' => 11,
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
            'obtained_mid_term' => 16,
            'cells' => ['mid_term' => 16, 'assignment_1' => 1.5],
            'total_weighted' => 23,
        ]);

        $html = $this->actingAs($studentUser, 'student')
            ->get(route('student.academic-record'))
            ->assertOk()
            ->assertSee('Law of Torts', false)
            ->assertSee('23', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, '>Law of Torts</td>'));
    }

    public function test_single_teacher_save_demotes_legacy_owner_zero_final_sheet(): void
    {
        $this->seed(DatabaseSeeder::class);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $batch->subjects()->detach();

        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Single Teacher Subject',
            'code' => 'STS1',
        ]);
        $batch->subjects()->attach([$subject->id => ['teacher_user_id' => $teacher->id]]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        $legacy = SessionalMarksheet::query()->create([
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
            'sessional_marksheet_id' => $legacy->id,
            'student_id' => $student->id,
            'obtained_mid_term' => 10,
            'cells' => ['mid_term' => 10],
            'total_weighted' => 10,
        ]);

        $this->actingAs($teacher, 'teacher')
            ->post(route('teacher.marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $student->id => [
                        'assignment_1' => 1.5,
                        'mid_term' => 16,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sessional_marksheets', [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'owner_teacher_user_id' => $teacher->id,
            'is_final' => 1,
        ]);
        $this->assertDatabaseHas('sessional_marksheets', [
            'id' => $legacy->id,
            'is_final' => 0,
        ]);

        $studentUser = User::factory()->create(['role' => 'student']);
        $student->update(['user_id' => $studentUser->id]);

        $html = $this->actingAs($studentUser, 'student')
            ->get(route('student.academic-record'))
            ->assertOk()
            ->assertSee('Single Teacher Subject', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, '>Single Teacher Subject</td>'));
    }

    public function test_saving_marks_publishes_mid_term_to_student_exam_results(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Published Mid Subject',
            'code' => 'PMS1',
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

        $this->actingAs($admin)
            ->post(route('marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $student->id => [
                        'mid_term' => 15.5,
                        'mid_term_absent' => '0',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($studentUser, 'student')
            ->get(route('student.exam-results'))
            ->assertOk()
            ->assertSee('Published Mid Subject', false)
            ->assertSee('15.5', false)
            ->assertDontSee('15.50', false)
            ->assertSee('Pass', false);
    }

    public function test_mid_term_absent_saves_and_shows_on_exam_results(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Absent Mid Subject',
            'code' => 'AMS1',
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

        $this->actingAs($admin)
            ->post(route('marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $student->id => [
                        'mid_term' => 'A',
                        'mid_term_absent' => '1',
                    ],
                ],
            ])
            ->assertRedirect();

        $entry = SessionalMarksheet::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->firstOrFail()
            ->entries()
            ->where('student_id', $student->id)
            ->firstOrFail();

        $this->assertNull($entry->obtained_mid_term);
        $this->assertTrue((bool) (($entry->cells['mid_term_absent'] ?? false)));

        $this->actingAs($studentUser, 'student')
            ->get(route('student.exam-results'))
            ->assertOk()
            ->assertSee('Absent Mid Subject', false)
            ->assertSee('Absent', false)
            ->assertSee('Fail', false)
            ->assertSee('Unsatisfactory', false);
    }

    public function test_mid_term_accepts_lowercase_or_uppercase_a_as_absent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Letter Absent Subject',
            'code' => 'LAS1',
        ]);
        $batch->subjects()->attach($subject->id, ['teacher_user_id' => null]);

        $enrollments = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->limit(2)
            ->get();
        $this->assertGreaterThanOrEqual(2, $enrollments->count());

        $studentA = (int) $enrollments[0]->student_id;
        $studentB = (int) $enrollments[1]->student_id;

        $this->actingAs($admin)
            ->post(route('marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $studentA => ['mid_term' => 'a'],
                    $studentB => ['mid_term' => 'A'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $sheet = SessionalMarksheet::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->firstOrFail();

        foreach ([$studentA, $studentB] as $studentId) {
            $entry = $sheet->entries()->where('student_id', $studentId)->firstOrFail();
            $this->assertNull($entry->obtained_mid_term);
            $this->assertTrue((bool) (($entry->cells['mid_term_absent'] ?? false)));
        }
    }

    public function test_mid_term_numeric_value_wins_over_stale_absent_flag(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Stale Absent Flag Subject',
            'code' => 'SAFS1',
        ]);
        $batch->subjects()->attach($subject->id, ['teacher_user_id' => null]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $studentId = (int) $enrollment->student_id;

        $this->actingAs($admin)
            ->post(route('marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $studentId => [
                        'mid_term' => '16.5',
                        'mid_term_absent' => '1',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $entry = SessionalMarksheet::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->firstOrFail()
            ->entries()
            ->where('student_id', $studentId)
            ->firstOrFail();

        $this->assertFalse((bool) (($entry->cells['mid_term_absent'] ?? false)));
        $this->assertEquals(16.5, (float) $entry->obtained_mid_term);

        $this->actingAs($admin)
            ->get(route('result-cards.print', [
                'batch_id' => $batch->id,
                'student_id' => $enrollment->student_id,
            ]))
            ->assertOk()
            ->assertSee('16.5', false)
            ->assertSee('Pass', false)
            ->assertDontSee('>Absent</', false);
    }

    public function test_admin_can_print_five_column_sessional_summary_sheet(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Summary Sheet Subject',
            'code' => 'SUM1',
        ]);
        $batch->subjects()->syncWithoutDetaching([$subject->id => ['teacher_user_id' => $teacher->id]]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        $this->actingAs($admin)
            ->post(route('marksheets.print'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'sheet' => (string) $teacher->id,
                'layout' => 'summary',
                'marks' => [
                    $student->id => [
                        'assignment_1' => 1.5,
                        'assignment_2' => 1.5,
                        'quiz_1' => 1.5,
                        'quiz_2' => 1.0,
                        'presentation' => 2.0,
                        'mid_term' => 16,
                    ],
                ],
            ])
            ->assertOk()
            ->assertSee('Sessional &amp; Mid Term Summary', false)
            ->assertSee('Roll No.', false)
            ->assertSee('Student Name', false)
            ->assertSee('Sessional Marks', false)
            ->assertSee('Mid Term Marks', false)
            ->assertSee('>Total</th>', false)
            ->assertSee($student->full_name, false)
            ->assertDontSee('>A1</th>', false)
            ->assertDontSee('>PRES</th>', false);
    }

    public function test_previous_semester_batch_still_shows_transferred_students_and_saved_marks(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Previous Sem Marksheet Subject',
            'code' => 'PSMS1',
        ]);
        $batch->subjects()->syncWithoutDetaching([$subject->id => ['teacher_user_id' => $teacher->id]]);

        $enrollment = StudentBatchEnrollment::query()
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $student = Student::query()->findOrFail($enrollment->student_id);

        $this->actingAs($admin)
            ->post(route('marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'sheet' => (string) $teacher->id,
                'marks' => [
                    $student->id => ['assignment_1' => 1.5, 'mid_term' => 17],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $enrollment->update([
            'status' => 'transferred',
            'left_on' => '2025-08-31',
        ]);

        $this->actingAs($admin)
            ->get(route('marksheets.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
            ]))
            ->assertOk()
            ->assertSee($student->full_name, false)
            ->assertSee('Transferred', false)
            ->assertSee('value="1.5"', false)
            ->assertSee('value="17"', false);
    }

    private function attachTeacherToBatch(User $teacher, Batch $batch): Subject
    {
        $instituteId = (int) Institute::query()->value('id');
        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Sessional Law',
            'code' => 'SL101',
        ]);
        $batch->subjects()->attach($subject->id, ['teacher_user_id' => $teacher->id]);

        return $subject;
    }
}
