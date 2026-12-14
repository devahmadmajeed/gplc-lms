<?php

namespace Tests\Feature;

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class BatchIndexHierarchyTest extends TestCase
{
    use RefreshDatabase;

    public function test_batches_index_groups_year_wise_with_semester_inline(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $instituteId = LawTestData::batchLlb1SectionA()->institute_id;
        $sem1 = AcademicLevel::query()->where('name', 'LLB Semester 1')->firstOrFail();
        $sem2 = AcademicLevel::query()->where('name', 'LLB Semester 2')->firstOrFail();

        $year2025_2029 = AcademicYear::query()->create([
            'institute_id' => $instituteId,
            'title' => '2025-2029',
            'starts_on' => '2025-09-01',
            'ends_on' => '2029-08-31',
            'is_current' => true,
        ]);
        $year2025_2030 = AcademicYear::query()->create([
            'institute_id' => $instituteId,
            'title' => '2025-2030',
            'starts_on' => '2025-09-15',
            'ends_on' => '2030-08-31',
            'is_current' => false,
        ]);

        Batch::query()->create([
            'institute_id' => $instituteId,
            'academic_year_id' => $year2025_2030->id,
            'academic_level_id' => $sem1->id,
            'semester_term' => 'fall',
            'name' => 'Hierarchy 2030 Sem1',
            'is_active' => true,
        ]);
        Batch::query()->create([
            'institute_id' => $instituteId,
            'academic_year_id' => $year2025_2029->id,
            'academic_level_id' => $sem1->id,
            'semester_term' => 'fall',
            'name' => 'Hierarchy 2029 Sem1 A',
            'is_active' => true,
        ]);
        Batch::query()->create([
            'institute_id' => $instituteId,
            'academic_year_id' => $year2025_2029->id,
            'academic_level_id' => $sem2->id,
            'semester_term' => 'spring',
            'name' => 'Hierarchy 2029 Sem2',
            'is_active' => true,
        ]);

        $html = $this->actingAs($user)
            ->get(route('batches.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('grouped by academic year', $html);
        $this->assertStringContainsString('Semester / level', $html);
        $this->assertStringContainsString('Hierarchy 2029 Sem1 A', $html);
        $this->assertStringContainsString('Hierarchy 2029 Sem2', $html);

        $pos2029 = strpos($html, '2025 - 2029');
        $pos2030 = strpos($html, '2025 - 2030');
        $this->assertNotFalse($pos2029);
        $this->assertNotFalse($pos2030);
        $this->assertLessThan($pos2030, $pos2029, '2025-2029 should appear before 2025-2030.');

        $posSem1 = strpos($html, 'Hierarchy 2029 Sem1 A');
        $posSem2 = strpos($html, 'Hierarchy 2029 Sem2');
        $this->assertNotFalse($posSem1);
        $this->assertNotFalse($posSem2);
        $this->assertLessThan($posSem2, $posSem1, 'Within a year, Semester 1 rows should appear before Semester 2.');
    }
}
