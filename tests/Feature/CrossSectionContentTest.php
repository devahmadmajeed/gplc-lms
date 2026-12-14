<?php

namespace Tests\Feature;

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\CourseOutline;
use App\Models\CourseOutlineTopic;
use App\Models\ImportantStudyMaterial;
use App\Models\ImportantStudyMaterialAttachment;
use App\Models\Institute;
use App\Models\Quiz;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CrossSectionContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_outline_auto_links_sibling_sections(): void
    {
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        $response = $this->actingAs($teacher, 'teacher')->post(route('teacher.course-outlines.store'), [
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'share_with_sections' => '1',
        ]);

        $response->assertRedirect();

        $outlineA = CourseOutline::query()
            ->where('batch_id', $batchA->id)
            ->where('subject_id', $subject->id)
            ->firstOrFail();

        $this->assertNull($outlineA->source_course_outline_id);

        $outlineB = CourseOutline::query()
            ->where('batch_id', $batchB->id)
            ->where('subject_id', $subject->id)
            ->firstOrFail();

        $this->assertSame($outlineA->id, (int) $outlineB->source_course_outline_id);
    }

    public function test_creating_outline_for_second_section_links_to_existing_shared_outline(): void
    {
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        CourseOutline::query()->create([
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher->id,
        ]);

        CourseOutlineTopic::query()->create([
            'course_outline_id' => CourseOutline::query()->where('batch_id', $batchA->id)->value('id'),
            'title' => 'Shared topic',
            'week_number' => 1,
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($teacher, 'teacher')->post(route('teacher.course-outlines.store'), [
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
            'share_with_sections' => '1',
        ]);

        $response->assertRedirect();

        $outlineB = CourseOutline::query()
            ->where('batch_id', $batchB->id)
            ->where('subject_id', $subject->id)
            ->firstOrFail();

        $this->assertNotNull($outlineB->source_course_outline_id);
        $this->assertSame(0, $outlineB->topics()->count());
        $this->assertSame(
            'Shared topic',
            $outlineB->contentOutline()->topics()->first()?->title,
        );
    }

    public function test_assignment_store_publishes_to_sibling_section(): void
    {
        Storage::fake('public');
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        $response = $this->actingAs($teacher, 'teacher')->post(route('teacher.assignments.store'), [
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'title' => 'Essay 1',
            'grading_scheme' => Assignment::GRADING_MARKS,
            'max_marks' => 10,
            'due_on' => now()->addWeek()->toDateString(),
            'due_time' => '23:59',
            'share_with_sections' => '1',
            'pdf' => UploadedFile::fake()->create('task.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('teacher.assignments.index'));

        $this->assertDatabaseHas('assignments', [
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'title' => 'Essay 1',
        ]);
        $this->assertDatabaseHas('assignments', [
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
            'title' => 'Essay 1',
        ]);
    }

    public function test_study_material_upload_links_sibling_sections(): void
    {
        Storage::fake('public');
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        $response = $this->actingAs($teacher, 'teacher')->post(route('teacher.important-materials.attachments.store'), [
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'upload_type' => 'documents',
            'document_title' => 'Lecture notes',
            'files' => [UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')],
        ]);

        $response->assertRedirect();

        $hubA = ImportantStudyMaterial::query()
            ->where('batch_id', $batchA->id)
            ->where('subject_id', $subject->id)
            ->firstOrFail();

        $hubB = ImportantStudyMaterial::query()
            ->where('batch_id', $batchB->id)
            ->where('subject_id', $subject->id)
            ->firstOrFail();

        $this->assertNull($hubA->source_important_study_material_id);
        $this->assertSame($hubA->id, (int) $hubB->source_important_study_material_id);
        $this->assertSame(1, ImportantStudyMaterialAttachment::query()->count());
        $this->assertTrue($hubB->contentMaterial()->attachments()->exists());
    }

    public function test_study_materials_do_not_link_across_different_semesters(): void
    {
        Storage::fake('public');
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        $batchB->update([
            'academic_year_id' => AcademicYear::query()->create([
                'institute_id' => $batchA->institute_id,
                'title' => '2025-2026',
                'starts_on' => '2025-01-01',
                'ends_on' => '2025-12-31',
                'is_current' => false,
            ])->id,
        ]);

        $this->actingAs($teacher, 'teacher')->post(route('teacher.important-materials.attachments.store'), [
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'upload_type' => 'documents',
            'document_title' => 'Semester notes',
            'files' => [UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')],
        ])->assertRedirect();

        $this->assertDatabaseMissing('important_study_materials', [
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
        ]);
    }

    public function test_student_mirror_hub_in_sibling_section_has_shared_attachments(): void
    {
        Storage::fake('public');
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        $this->actingAs($teacher, 'teacher')->post(route('teacher.important-materials.attachments.store'), [
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'upload_type' => 'documents',
            'document_title' => 'Shared notes',
            'files' => [UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')],
        ])->assertRedirect();

        $hubB = ImportantStudyMaterial::query()
            ->where('batch_id', $batchB->id)
            ->where('subject_id', $subject->id)
            ->firstOrFail();

        $this->assertNotNull($hubB->source_important_study_material_id);
        $this->assertTrue($hubB->hasAttachments());
    }

    public function test_existing_separate_section_hubs_are_merged_when_viewing_sibling_section(): void
    {
        Storage::fake('public');
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        $hubA = ImportantStudyMaterial::query()->create([
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher->id,
            'sort_order' => 0,
        ]);
        $hubB = ImportantStudyMaterial::query()->create([
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher->id,
            'sort_order' => 0,
        ]);

        $hubA->attachments()->create([
            'kind' => ImportantStudyMaterialAttachment::KIND_PDF,
            'title' => 'Section A notes',
            'file_path' => 'important-materials/pdf/a.pdf',
            'original_name' => 'a.pdf',
            'sort_order' => 1,
        ]);
        $hubB->attachments()->create([
            'kind' => ImportantStudyMaterialAttachment::KIND_PDF,
            'title' => 'Section B notes',
            'file_path' => 'important-materials/pdf/b.pdf',
            'original_name' => 'b.pdf',
            'sort_order' => 1,
        ]);

        $response = $this->actingAs($teacher, 'teacher')->get(route('teacher.important-materials.index', [
            'batch_id' => $batchB->id,
        ]));

        $response->assertOk();

        $hubB->refresh();
        $hubA->refresh();

        $this->assertSame($hubA->id, (int) $hubB->source_important_study_material_id);
        $this->assertSame(2, ImportantStudyMaterialAttachment::query()->where('important_study_material_id', $hubA->id)->count());
        $this->assertTrue($hubB->hasAttachments());
    }

    public function test_merging_duplicate_uploads_from_both_sections_keeps_one_copy(): void
    {
        Storage::fake('public');
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        $hubA = ImportantStudyMaterial::query()->create([
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher->id,
            'sort_order' => 0,
        ]);
        $hubB = ImportantStudyMaterial::query()->create([
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
            'teacher_user_id' => $teacher->id,
            'sort_order' => 0,
        ]);

        foreach ([$hubA, $hubB] as $hub) {
            $hub->attachments()->create([
                'kind' => ImportantStudyMaterialAttachment::KIND_PDF,
                'title' => 'Week 1 notes',
                'file_path' => 'important-materials/pdf/'.$hub->id.'.pdf',
                'original_name' => 'week-1.pdf',
                'sort_order' => 1,
            ]);
        }

        $this->actingAs($teacher, 'teacher')->get(route('teacher.important-materials.index', [
            'batch_id' => $batchB->id,
        ]))->assertOk();

        $hubA->refresh();
        $hubB->refresh();

        $this->assertSame($hubA->id, (int) $hubB->source_important_study_material_id);
        $this->assertSame(1, ImportantStudyMaterialAttachment::query()->count());
        $this->assertTrue($hubB->hasAttachments());
    }

    public function test_quiz_can_be_assigned_to_sibling_section_from_index_action(): void
    {
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        $quiz = Quiz::query()->create([
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'title' => 'Midterm quiz',
            'scheduled_at' => now()->addDays(3),
            'grading_scheme' => Quiz::GRADING_MARKS,
            'max_marks' => 20,
            'resource_mode' => Quiz::RESOURCE_LINK,
            'link_url' => 'https://example.com/quiz',
        ]);

        $response = $this->actingAs($teacher, 'teacher')->post(route('teacher.quizzes.assign-section', $quiz), [
            'target_batch_id' => $batchB->id,
        ]);

        $response->assertRedirect(route('teacher.quizzes.index'));
        $this->assertDatabaseHas('quizzes', [
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
            'title' => 'Midterm quiz',
        ]);
    }

    public function test_shared_quiz_copy_row_does_not_offer_assign_back_to_original_section(): void
    {
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        $scheduledAt = now()->addDays(3)->startOfMinute();

        Quiz::query()->create([
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'title' => 'Midterm quiz',
            'scheduled_at' => $scheduledAt,
            'grading_scheme' => Quiz::GRADING_MARKS,
            'max_marks' => 20,
            'resource_mode' => Quiz::RESOURCE_LINK,
            'link_url' => 'https://example.com/quiz',
        ]);

        $copyOnB = Quiz::query()->create([
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
            'title' => 'Midterm quiz',
            'scheduled_at' => $scheduledAt,
            'grading_scheme' => Quiz::GRADING_MARKS,
            'max_marks' => 20,
            'resource_mode' => Quiz::RESOURCE_LINK,
            'link_url' => 'https://example.com/quiz',
        ]);

        $service = app(\App\Services\CrossSectionContentPublishService::class);

        $this->assertSame([], $service->quizAssignTargets($copyOnB, $teacher->id)->pluck('id')->all());
        $this->assertSame([], $service->quizAssignTargets(
            Quiz::query()->where('batch_id', $batchA->id)->firstOrFail(),
            $teacher->id,
        )->pluck('id')->all());
    }

    public function test_teacher_assigned_only_on_sibling_section_can_assign_quiz_there(): void
    {
        [$teacher, $batchA, $subject, $batchB] = $this->seedTeacherWithTwoSections();

        $batchA->subjects()->updateExistingPivot($subject->id, [
            'teacher_user_id' => null,
            'teacher_name' => null,
        ]);

        $quiz = Quiz::query()->create([
            'batch_id' => $batchA->id,
            'subject_id' => $subject->id,
            'title' => 'Weekly quiz',
            'scheduled_at' => now()->addDay()->startOfMinute(),
            'grading_scheme' => Quiz::GRADING_MARKS,
            'max_marks' => 10,
            'resource_mode' => Quiz::RESOURCE_LINK,
            'link_url' => 'https://example.com/quiz',
        ]);

        $response = $this->actingAs($teacher, 'teacher')->post(route('teacher.quizzes.assign-section', $quiz), [
            'target_batch_id' => $batchB->id,
        ]);

        $response->assertRedirect(route('teacher.quizzes.index'));
        $this->assertDatabaseHas('quizzes', [
            'batch_id' => $batchB->id,
            'subject_id' => $subject->id,
            'title' => 'Weekly quiz',
        ]);
    }

    /** @return array{0: User, 1: Batch, 2: Subject, 3: Batch} */
    private function seedTeacherWithTwoSections(): array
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
        $batchA = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_year_id' => $year->id,
            'academic_level_id' => $level->id,
            'semester_term' => 'fall',
            'name' => 'Section A',
            'is_active' => true,
        ]);
        $batchB = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_year_id' => $year->id,
            'academic_level_id' => $level->id,
            'semester_term' => 'fall',
            'name' => 'Section B',
            'is_active' => true,
        ]);
        $subject = Subject::query()->create([
            'institute_id' => $institute->id,
            'name' => 'Constitutional Law',
        ]);
        $teacher = User::factory()->teacher()->create();

        foreach ([$batchA, $batchB] as $batch) {
            $batch->subjects()->attach($subject->id, [
                'teacher_name' => $teacher->name,
                'teacher_user_id' => $teacher->id,
            ]);
        }

        return [$teacher, $batchA, $subject, $batchB];
    }
}
