<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Batch;
use App\Models\ImportantStudyMaterial;
use App\Models\ImportantStudyMaterialAttachment;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherResignationTest extends TestCase
{
    use RefreshDatabase;

    public function test_resign_merges_important_materials_and_hides_other_content_from_students(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batch = Batch::query()->where('is_active', true)->firstOrFail();
        $subject = Subject::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Resign Dual Subject',
            'code' => 'RDS1',
        ]);
        $teacherA = User::factory()->teacher()->create(['name' => 'Resigning Teacher']);
        $teacherB = User::factory()->teacher()->create(['name' => 'On Duty Teacher']);

        $batch->subjects()->attach($subject->id, [
            'teacher_user_id' => $teacherA->id,
            'teacher_2_user_id' => $teacherB->id,
        ]);

        $hubA = ImportantStudyMaterial::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherA->id,
            'sort_order' => 0,
        ]);
        ImportantStudyMaterialAttachment::query()->create([
            'important_study_material_id' => $hubA->id,
            'kind' => 'file',
            'title' => 'Notes from A',
            'original_name' => 'notes-a.pdf',
            'file_path' => 'materials/notes-a.pdf',
            'sort_order' => 0,
        ]);

        $hubB = ImportantStudyMaterial::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherB->id,
            'sort_order' => 0,
        ]);
        ImportantStudyMaterialAttachment::query()->create([
            'important_study_material_id' => $hubB->id,
            'kind' => 'file',
            'title' => 'Notes from B',
            'original_name' => 'notes-b.pdf',
            'file_path' => 'materials/notes-b.pdf',
            'sort_order' => 0,
        ]);

        $hiddenAssignment = Assignment::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'created_by_user_id' => $teacherA->id,
            'title' => 'Resigned teacher assignment',
            'grading_scheme' => Assignment::GRADING_MARKS,
            'max_marks' => 10,
        ]);
        $visibleAssignment = Assignment::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'created_by_user_id' => $teacherB->id,
            'title' => 'On duty assignment',
            'grading_scheme' => Assignment::GRADING_MARKS,
            'max_marks' => 10,
        ]);

        $this->actingAs($admin)
            ->post(route('teachers.resign', $teacherA))
            ->assertRedirect(route('teachers.edit', $teacherA));

        $teacherA->refresh();
        $this->assertNotNull($teacherA->resigned_at);

        $this->assertDatabaseHas('batch_subjects', [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherB->id,
            'teacher_2_user_id' => null,
        ]);

        $this->assertDatabaseMissing('important_study_materials', [
            'id' => $hubA->id,
        ]);

        $this->assertTrue(
            ImportantStudyMaterialAttachment::query()
                ->where('important_study_material_id', $hubB->id)
                ->where('original_name', 'notes-a.pdf')
                ->exists()
        );
        $this->assertTrue(
            ImportantStudyMaterialAttachment::query()
                ->where('important_study_material_id', $hubB->id)
                ->where('original_name', 'notes-b.pdf')
                ->exists()
        );

        $this->assertTrue(
            Assignment::query()
                ->whereKey($hiddenAssignment->id)
                ->exists()
        );

        $studentVisible = Assignment::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->tap(fn ($q) => \App\Support\StudentVisibleTeachingContent::whereOwnedByAssignedTeachers($q, (int) $batch->id))
            ->pluck('id')
            ->all();

        $this->assertContains($visibleAssignment->id, $studentVisible);
        $this->assertNotContains($hiddenAssignment->id, $studentVisible);

        $this->post(route('login.teacher.store'), [
            'name' => $teacherA->name,
            'password' => 'password',
        ])->assertSessionHasErrors('name');
    }

    public function test_resign_handles_sibling_mirrors_when_co_teacher_already_owns_slot(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $batchA = Batch::query()->where('is_active', true)->firstOrFail();
        $batchB = Batch::query()->create([
            'institute_id' => $batchA->institute_id,
            'academic_year_id' => $batchA->academic_year_id,
            'academic_level_id' => $batchA->academic_level_id,
            'name' => 'Resign Sibling Section',
            'semester_term' => $batchA->semester_term,
            'is_active' => true,
        ]);
        $subject = Subject::query()->create([
            'institute_id' => $batchA->institute_id,
            'name' => 'Resign Sibling Subject',
            'code' => 'RSS1',
        ]);
        $teacherA = User::factory()->teacher()->create(['name' => 'Resign Mirror A']);
        $teacherB = User::factory()->teacher()->create(['name' => 'Resign Mirror B']);

        foreach ([$batchA, $batchB] as $batch) {
            $batch->subjects()->attach($subject->id, [
                'teacher_user_id' => $teacherA->id,
                'teacher_2_user_id' => $teacherB->id,
            ]);
        }

        $hubA = ImportantStudyMaterial::query()->create([
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherA->id,
            'sort_order' => 0,
        ]);
        ImportantStudyMaterialAttachment::query()->create([
            'important_study_material_id' => $hubA->id,
            'kind' => 'pdf',
            'title' => 'A notes',
            'original_name' => 'a.pdf',
            'file_path' => 'materials/a.pdf',
            'sort_order' => 0,
        ]);

        // Sibling mirror for resigned teacher (same unique key family as the failing live case).
        ImportantStudyMaterial::query()->create([
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherA->id,
            'source_important_study_material_id' => $hubA->id,
            'sort_order' => 0,
        ]);

        $hubB = ImportantStudyMaterial::query()->create([
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherB->id,
            'sort_order' => 0,
        ]);
        ImportantStudyMaterialAttachment::query()->create([
            'important_study_material_id' => $hubB->id,
            'kind' => 'pdf',
            'title' => 'B notes',
            'original_name' => 'b.pdf',
            'file_path' => 'materials/b.pdf',
            'sort_order' => 0,
        ]);

        // Co-teacher already owns the sibling section slot — this used to 500 on unique key.
        ImportantStudyMaterial::query()->create([
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacherB->id,
            'sort_order' => 0,
        ]);

        $this->actingAs($admin)
            ->post(route('teachers.resign', $teacherA))
            ->assertRedirect(route('teachers.edit', $teacherA));

        $this->assertNotNull($teacherA->fresh()->resigned_at);
        $this->assertDatabaseMissing('important_study_materials', ['id' => $hubA->id]);
        $this->assertTrue(
            ImportantStudyMaterialAttachment::query()
                ->where('important_study_material_id', $hubB->id)
                ->where('original_name', 'a.pdf')
                ->exists()
        );
    }
}
