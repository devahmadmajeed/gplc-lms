<?php

namespace Tests\Feature;

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\ImportantStudyMaterial;
use App\Models\ImportantStudyMaterialAttachment;
use App\Models\Institute;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportantStudyMaterialTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_upload_multiple_files_and_youtube_links_for_subject(): void
    {
        Storage::fake('public');
        [$teacher, $batch, $subject] = $this->seedAssignedTeacherSetup();

        $response = $this->actingAs($teacher, 'teacher')->post(route('teacher.important-materials.attachments.store'), [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'document_title' => 'Week 1 notes',
            'files' => [
                UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
            ],
        ]);

        $response = $this->actingAs($teacher, 'teacher')->post(route('teacher.important-materials.attachments.store'), [
            'batch_id' => $batch->id,
            'subject_id' => $subject->id,
            'upload_type' => 'videos',
            'video_titles' => ['Intro lecture'],
            'video_urls' => [
                'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ],
        ]);

        $response->assertRedirect();
        $hub = ImportantStudyMaterial::query()
            ->where('batch_id', $batch->id)
            ->where('subject_id', $subject->id)
            ->first();
        $this->assertNotNull($hub);
        $this->assertSame(2, $hub->attachments()->count());
        $this->assertSame('Week 1 notes', $hub->attachments()->where('kind', ImportantStudyMaterialAttachment::KIND_PDF)->value('title'));
        $this->assertTrue($hub->attachments()->where('kind', ImportantStudyMaterialAttachment::KIND_VIDEO)->exists());
    }

    public function test_teacher_index_shows_subject_cards_directly(): void
    {
        [$teacher, $batch, $subject] = $this->seedAssignedTeacherSetup();

        $response = $this->actingAs($teacher, 'teacher')->get(route('teacher.important-materials.index', [
            'batch_id' => $batch->id,
        ]));

        $response->assertOk();
        $response->assertSee($subject->name);
        $response->assertSee('Documents & files');
        $response->assertSee('Add documents');
    }

    private function seedAssignedTeacherSetup(): array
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
            'name' => 'Constitutional Law',
        ]);
        $teacher = User::factory()->teacher()->create();

        $batch->subjects()->attach($subject->id, [
            'teacher_name' => $teacher->name,
            'teacher_user_id' => $teacher->id,
        ]);

        return [$teacher, $batch, $subject];
    }
}
