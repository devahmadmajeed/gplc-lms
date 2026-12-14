<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Batch;
use App\Models\CourseOutline;
use App\Models\ImportantStudyMaterial;
use App\Models\SessionalMarksheet;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DualTeacherSubjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_teachers_can_be_assigned_class_subjects_from_teacher_form(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Dual Teacher Law',
            'code' => 'DTL1',
        ]);
        $teacherA = User::factory()->teacher()->create(['name' => 'Teacher A Dual']);
        $teacherB = User::factory()->teacher()->create(['name' => 'Teacher B Dual']);

        $this->actingAs($admin)
            ->put(route('teachers.update', $teacherA), [
                'name' => $teacherA->name,
                'email' => $teacherA->email,
                'teaching' => [
                    ['batch_id' => $batch->id, 'subject_id' => $subject->id],
                ],
            ])
            ->assertRedirect(route('teachers.edit', $teacherA));

        $this->actingAs($admin)
            ->put(route('teachers.update', $teacherB), [
                'name' => $teacherB->name,
                'email' => $teacherB->email,
                'teaching' => [
                    ['batch_id' => $batch->id, 'subject_id' => $subject->id],
                ],
            ])
            ->assertRedirect(route('teachers.edit', $teacherB));

        $this->assertDatabaseHas('batch_subjects', [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherA->id,
            'teacher_2_user_id' => $teacherB->id,
        ]);

        $this->actingAs($admin)
            ->get(route('teachers.edit', $teacherA))
            ->assertOk()
            ->assertSee('Teaching assignments', false)
            ->assertSee((string) $batch->id, false)
            ->assertSee('Dual Teacher Law', false);
    }

    public function test_co_teacher_does_not_see_other_teacher_assignment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Isolated Subject',
            'code' => 'ISO1',
        ]);
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();

        $batch->subjects()->attach($subject->id, [
            'teacher_user_id' => $teacherA->id,
            'teacher_2_user_id' => $teacherB->id,
        ]);

        $assignment = Assignment::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'created_by_user_id' => $teacherA->id,
            'title' => 'A only assignment',
            'grading_scheme' => Assignment::GRADING_MARKS,
            'max_marks' => 10,
        ]);

        $this->assertTrue($assignment->isAccessibleByTeacher((int) $teacherA->id));
        $this->assertFalse($assignment->isAccessibleByTeacher((int) $teacherB->id));

        $this->assertTrue(
            Assignment::query()->forTeacher((int) $teacherA->id)->whereKey($assignment->id)->exists()
        );
        $this->assertFalse(
            Assignment::query()->forTeacher((int) $teacherB->id)->whereKey($assignment->id)->exists()
        );
    }

    public function test_teachers_save_separate_marksheets_and_admin_final(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->with(['academicLevel', 'academicYear'])->firstOrFail();
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Sheet Split Subject',
            'code' => 'SSS1',
        ]);
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();
        $batch->subjects()->attach($subject->id, [
            'teacher_user_id' => $teacherA->id,
            'teacher_2_user_id' => $teacherB->id,
        ]);

        $enrollment = DB::table('student_batch_enrollments')
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->first();
        $this->assertNotNull($enrollment);
        $studentId = (int) $enrollment->student_id;

        $this->actingAs($teacherA, 'teacher')
            ->post(route('teacher.marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $studentId => ['assignment_1' => 1.5, 'mid_term' => 10],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($teacherB, 'teacher')
            ->post(route('teacher.marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $studentId => ['assignment_1' => 1.0, 'mid_term' => 16],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sessional_marksheets', [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'owner_teacher_user_id' => $teacherA->id,
            'is_final' => 0,
        ]);
        $this->assertDatabaseHas('sessional_marksheets', [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'owner_teacher_user_id' => $teacherB->id,
            'is_final' => 0,
        ]);

        $this->actingAs($admin)
            ->post(route('marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'sheet' => 'final',
                'marks' => [
                    $studentId => ['assignment_1' => 1.5, 'mid_term' => 16],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sessional_marksheets', [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'owner_teacher_user_id' => SessionalMarksheet::FINAL_OWNER_ID,
            'is_final' => 1,
        ]);

        $this->actingAs($teacherA, 'teacher')
            ->post(route('teacher.marksheets.print'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $studentId => ['assignment_1' => 1.5, 'mid_term' => 10],
                ],
            ])
            ->assertOk()
            ->assertSee('Teacher:', false)
            ->assertSee($teacherA->name, false)
            ->assertDontSee($teacherB->name, false);

        $this->actingAs($admin)
            ->post(route('marksheets.print'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'sheet' => 'final',
                'marks' => [
                    $studentId => ['assignment_1' => 1.5, 'mid_term' => 16],
                ],
            ])
            ->assertOk()
            ->assertDontSee('Teacher:', false)
            ->assertDontSee($teacherA->name.', '.$teacherB->name, false);
    }

    public function test_admin_load_teacher_marks_prefills_even_when_final_sheet_has_marks(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $teacherA = User::factory()->teacher()->create(['name' => 'Prefill Teacher A']);
        $teacherB = User::factory()->teacher()->create(['name' => 'Prefill Teacher B']);
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Prefill Dual Subject',
            'code' => 'PDS1',
        ]);
        $batch->subjects()->attach($subject->id, [
            'teacher_user_id' => $teacherA->id,
            'teacher_2_user_id' => $teacherB->id,
        ]);

        $enrollment = DB::table('student_batch_enrollments')
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->first();
        $this->assertNotNull($enrollment);
        $studentId = (int) $enrollment->student_id;

        $this->actingAs($teacherA, 'teacher')
            ->post(route('teacher.marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'marks' => [
                    $studentId => ['assignment_1' => 1.35, 'mid_term' => 11],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('marksheets.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'sheet' => 'final',
                'marks' => [
                    $studentId => ['assignment_1' => 0.5, 'mid_term' => 5],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('marksheets.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'sheet' => 'final',
                'prefill' => $teacherA->id,
            ]))
            ->assertOk()
            ->assertSee('Load Prefill Teacher A marks', false)
            ->assertSee('value="1.35"', false)
            ->assertSee('value="11"', false)
            ->assertDontSee('value="0.5"', false)
            ->assertSee('Loaded Prefill Teacher A', false);
    }

    public function test_admin_load_teacher_marks_warns_when_teacher_sheet_empty(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $teacherA = User::factory()->teacher()->create(['name' => 'Empty Sheet Teacher A']);
        $teacherB = User::factory()->teacher()->create(['name' => 'Empty Sheet Teacher B']);
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Empty Prefill Subject',
            'code' => 'EPS1',
        ]);
        $batch->subjects()->attach($subject->id, [
            'teacher_user_id' => $teacherA->id,
            'teacher_2_user_id' => $teacherB->id,
        ]);

        $this->actingAs($admin)
            ->get(route('marksheets.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'sheet' => 'final',
                'prefill' => $teacherA->id,
            ]))
            ->assertOk()
            ->assertSee('No saved working sheet marks found for Empty Sheet Teacher A', false)
            ->assertSee('disabled', false);
    }

    public function test_teacher_edit_auto_assigns_second_slot_when_primary_taken(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $primary = User::factory()->teacher()->create(['name' => 'Primary Teacher']);
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Assign Via Teacher Form',
            'code' => 'AVT1',
        ]);
        $batch->subjects()->attach($subject->id, ['teacher_user_id' => $primary->id]);
        $teacher = User::factory()->teacher()->create(['name' => 'Assign Form Teacher']);

        $this->actingAs($admin)
            ->put(route('teachers.update', $teacher), [
                'name' => $teacher->name,
                'email' => $teacher->email,
                'teaching' => [
                    [
                        'batch_id' => $batch->id,
                        'subject_id' => $subject->id,
                    ],
                ],
            ])
            ->assertRedirect(route('teachers.edit', $teacher));

        $this->assertDatabaseHas('batch_subjects', [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $primary->id,
            'teacher_2_user_id' => $teacher->id,
        ]);
    }

    public function test_teacher_create_form_includes_batch_subjects_for_assignments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Form Subject Visible',
            'code' => 'FSV1',
        ]);
        $batch->subjects()->attach($subject->id, ['teacher_user_id' => null]);

        $this->actingAs($admin)
            ->get(route('teachers.create'))
            ->assertOk()
            ->assertSee('Teaching assignments', false)
            ->assertSee('Form Subject Visible', false)
            ->assertSee('"'.$batch->id.'"', false);
    }

    public function test_co_teachers_have_isolated_course_outlines(): void
    {
        $this->seed(DatabaseSeeder::class);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Shared Outline Subject',
            'code' => 'SOS1',
        ]);
        $teacherA = User::factory()->teacher()->create(['name' => 'Outline Teacher A']);
        $teacherB = User::factory()->teacher()->create(['name' => 'Outline Teacher B']);

        $batch->subjects()->attach($subject->id, [
            'teacher_user_id' => $teacherA->id,
            'teacher_2_user_id' => $teacherB->id,
        ]);

        $outlineA = CourseOutline::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherA->id,
        ]);
        $outlineB = CourseOutline::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherB->id,
        ]);

        $this->actingAs($teacherA)
            ->get(route('teacher.course-outlines.index'))
            ->assertOk()
            ->assertSee('Shared Outline Subject', false);

        $this->actingAs($teacherB)
            ->get(route('teacher.course-outlines.index'))
            ->assertOk()
            ->assertSee('Shared Outline Subject', false);

        $this->actingAs($teacherB)
            ->get(route('teacher.course-outlines.edit', $outlineA))
            ->assertForbidden();

        $this->actingAs($teacherB)
            ->get(route('teacher.course-outlines.edit', $outlineB))
            ->assertOk();

        $this->actingAs($teacherA)
            ->get(route('teacher.course-outlines.edit', $outlineB))
            ->assertForbidden();
    }

    public function test_co_teachers_can_upload_separate_study_materials_and_student_sees_both(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Shared Material Subject',
            'code' => 'SMS1',
        ]);
        $teacherA = User::factory()->teacher()->create(['name' => 'Material Teacher A']);
        $teacherB = User::factory()->teacher()->create(['name' => 'Material Teacher B']);
        $batch->subjects()->attach($subject->id, [
            'teacher_user_id' => $teacherA->id,
            'teacher_2_user_id' => $teacherB->id,
        ]);

        $this->actingAs($teacherA, 'teacher')
            ->post(route('teacher.important-materials.attachments.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'document_title' => 'Teacher A notes',
                'files' => [
                    UploadedFile::fake()->create('a-notes.pdf', 100, 'application/pdf'),
                ],
            ])
            ->assertRedirect();

        $this->actingAs($teacherB, 'teacher')
            ->post(route('teacher.important-materials.attachments.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'document_title' => 'Teacher B notes',
                'files' => [
                    UploadedFile::fake()->create('b-notes.pdf', 100, 'application/pdf'),
                ],
            ])
            ->assertRedirect();

        $hubs = ImportantStudyMaterial::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->whereNull('source_important_study_material_id')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $hubs);
        $this->assertEqualsCanonicalizing(
            [$teacherA->id, $teacherB->id],
            $hubs->pluck('teacher_user_id')->map(fn ($id) => (int) $id)->all(),
        );
        $this->assertTrue($hubs->every(fn (ImportantStudyMaterial $hub) => $hub->attachments()->count() === 1));

        $this->actingAs($teacherA, 'teacher')
            ->get(route('teacher.important-materials.index', ['batch_id' => $batch->id]))
            ->assertOk()
            ->assertSee('Teacher A notes', false)
            ->assertDontSee('Teacher B notes', false);

        $this->actingAs($teacherB, 'teacher')
            ->get(route('teacher.important-materials.index', ['batch_id' => $batch->id]))
            ->assertOk()
            ->assertSee('Teacher B notes', false)
            ->assertDontSee('Teacher A notes', false);

        $enrollment = DB::table('student_batch_enrollments')
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->first();
        $this->assertNotNull($enrollment);
        $student = \App\Models\Student::query()->findOrFail($enrollment->student_id);
        $studentUser = User::factory()->student()->create();
        $student->update(['user_id' => $studentUser->id]);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.important-materials.index'))
            ->assertOk()
            ->assertSee('Teacher A notes', false)
            ->assertSee('Teacher B notes', false)
            ->assertSee('Material Teacher A', false)
            ->assertSee('Material Teacher B', false);
    }

    public function test_co_teachers_can_create_outlines_and_student_sees_both(): void
    {
        $this->seed(DatabaseSeeder::class);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Shared Outline Portal Subject',
            'code' => 'SOPS1',
        ]);
        $teacherA = User::factory()->teacher()->create(['name' => 'Portal Outline A']);
        $teacherB = User::factory()->teacher()->create(['name' => 'Portal Outline B']);
        $batch->subjects()->attach($subject->id, [
            'teacher_user_id' => $teacherA->id,
            'teacher_2_user_id' => $teacherB->id,
        ]);

        $this->actingAs($teacherA, 'teacher')
            ->post(route('teacher.course-outlines.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
            ])
            ->assertRedirect();

        $this->actingAs($teacherB, 'teacher')
            ->post(route('teacher.course-outlines.store'), [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
            ])
            ->assertRedirect();

        $this->assertSame(2, CourseOutline::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->count());

        $enrollment = DB::table('student_batch_enrollments')
            ->where('batch_id', $batch->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->first();
        $this->assertNotNull($enrollment);
        $student = \App\Models\Student::query()->findOrFail($enrollment->student_id);
        $studentUser = User::factory()->student()->create();
        $student->update(['user_id' => $studentUser->id]);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.courses.show', $subject))
            ->assertOk()
            ->assertSee('Portal Outline A', false)
            ->assertSee('Portal Outline B', false);
    }

    public function test_co_teachers_have_separate_attendance_sessions(): void
    {
        $this->seed(DatabaseSeeder::class);
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Attendance Dual Subject',
            'code' => 'ADS1',
        ]);
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();
        $batch->subjects()->attach($subject->id, [
            'teacher_user_id' => $teacherA->id,
            'teacher_2_user_id' => $teacherB->id,
        ]);

        $day = now()->toDateString();

        \App\Models\AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'session_on' => $day,
            'session_number' => 1,
            'created_by_user_id' => $teacherA->id,
        ]);

        \App\Models\AttendanceSession::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'session_on' => $day,
            'session_number' => 1,
            'created_by_user_id' => $teacherB->id,
        ]);

        $this->assertSame(2, \App\Models\AttendanceSession::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->whereDate('session_on', $day)
            ->count());

        $this->actingAs($teacherA)
            ->get(route('teacher.attendance.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'session_on' => $day,
                'session_number' => 1,
            ]))
            ->assertOk()
            ->assertSee('already marked', false);

        $this->actingAs($teacherB)
            ->get(route('teacher.attendance.index', [
                'batch_id' => $batch->id,
                'subject_id' => $subject->id,
                'session_on' => $day,
                'session_number' => 1,
            ]))
            ->assertOk()
            ->assertSee('already marked', false);
    }
}
