<?php

namespace Tests\Feature;

use App\Models\AcademicLevel;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class SubjectCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_multiple_subjects_with_semester_levels(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $sem1 = AcademicLevel::query()->where('name', 'LLB Semester 1')->firstOrFail();
        $sem2 = AcademicLevel::query()->where('name', 'LLB Semester 2')->firstOrFail();

        $this->actingAs($user)->post(route('academic.subjects.store'), [
            'subjects' => [
                [
                    'name' => 'Constitutional Law I',
                    'code' => 'CL-1',
                    'sort_order' => 1,
                    'academic_level_id' => $sem1->id,
                ],
                [
                    'name' => 'Contract Law II',
                    'code' => 'CT-2',
                    'sort_order' => 2,
                    'academic_level_id' => $sem2->id,
                ],
            ],
        ])->assertRedirect(route('academic.subjects.index'))->assertSessionHas('status');

        $this->assertDatabaseHas('subjects', [
            'name' => 'Constitutional Law I',
            'academic_level_id' => $sem1->id,
            'code' => 'CL-1',
        ]);
        $this->assertDatabaseHas('subjects', [
            'name' => 'Contract Law II',
            'academic_level_id' => $sem2->id,
            'code' => 'CT-2',
        ]);
    }

    public function test_subjects_index_groups_by_semester_level(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $instituteId = LawTestData::batchLlb1SectionA()->institute_id;
        $sem1 = AcademicLevel::query()->where('name', 'LLB Semester 1')->firstOrFail();
        $sem2 = AcademicLevel::query()->where('name', 'LLB Semester 2')->firstOrFail();

        Subject::query()->create([
            'institute_id' => $instituteId,
            'academic_level_id' => $sem2->id,
            'name' => 'Grouped Sem 2 Subject',
            'sort_order' => 0,
        ]);
        Subject::query()->create([
            'institute_id' => $instituteId,
            'academic_level_id' => $sem1->id,
            'name' => 'Grouped Sem 1 Subject',
            'sort_order' => 0,
        ]);
        Subject::query()->create([
            'institute_id' => $instituteId,
            'academic_level_id' => null,
            'name' => 'Ungrouped Subject',
            'sort_order' => 0,
        ]);

        $html = $this->actingAs($user)
            ->get(route('academic.subjects.index'))
            ->assertOk()
            ->getContent();

        $posSem1 = strpos($html, 'LLB Semester 1');
        $posSem2 = strpos($html, 'LLB Semester 2');
        $posUnassigned = strpos($html, 'No semester / level');
        $posS1Sub = strpos($html, 'Grouped Sem 1 Subject');
        $posS2Sub = strpos($html, 'Grouped Sem 2 Subject');

        $this->assertNotFalse($posSem1);
        $this->assertNotFalse($posSem2);
        $this->assertNotFalse($posUnassigned);
        $this->assertNotFalse($posS1Sub);
        $this->assertNotFalse($posS2Sub);
        $this->assertLessThan($posSem2, $posSem1, 'Semester 1 section should appear before Semester 2.');
        $this->assertLessThan($posUnassigned, $posSem2, 'Assigned levels should appear before unassigned.');
    }

    public function test_subject_update_can_set_semester_level(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $instituteId = LawTestData::batchLlb1SectionA()->institute_id;
        $sem2 = AcademicLevel::query()->where('name', 'LLB Semester 2')->firstOrFail();

        $subject = Subject::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Editable Subject',
            'sort_order' => 0,
        ]);

        $this->actingAs($user)->put(route('academic.subjects.update', $subject), [
            'name' => 'Editable Subject',
            'code' => 'ED-1',
            'sort_order' => 3,
            'academic_level_id' => $sem2->id,
        ])->assertRedirect(route('academic.subjects.index'));

        $this->assertSame($sem2->id, (int) $subject->fresh()->academic_level_id);
    }
}
