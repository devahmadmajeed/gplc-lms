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

class AcademicSetupHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_batches_index_shows_years_levels_and_section_forms(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $html = $this->actingAs($user)
            ->get(route('batches.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Academic years', $html);
        $this->assertStringContainsString('Semester / levels', $html);
        $this->assertStringContainsString('Add sections', $html);
        $this->assertStringContainsString(route('batches.bulk.store'), $html);
    }

    public function test_can_create_multiple_sections_for_one_level(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $instituteId = LawTestData::batchLlb1SectionA()->institute_id;

        $year = AcademicYear::query()->create([
            'institute_id' => $instituteId,
            'title' => '2030-2034',
            'starts_on' => '2030-09-01',
            'ends_on' => '2034-08-31',
            'is_current' => false,
        ]);
        $level = AcademicLevel::query()->where('name', 'LLB Semester 1')->firstOrFail();

        $this->actingAs($user)->post(route('batches.bulk.store'), [
            'academic_year_id' => $year->id,
            'academic_level_id' => $level->id,
            'semester_term' => 'fall',
            'sections' => [
                ['name' => 'Section Alpha'],
                ['name' => 'Section Beta'],
                ['name' => 'Section Gamma'],
            ],
            'is_active' => '1',
            'semester_starts_on' => '2030-09-01',
            'semester_mid_term_on' => '2030-11-15',
            'semester_ends_on' => '2031-01-31',
        ])->assertRedirect(route('batches.index'))->assertSessionHas('status');

        $this->assertSame(
            3,
            Batch::query()
                ->where('academic_year_id', $year->id)
                ->where('academic_level_id', $level->id)
                ->whereIn('name', ['Section Alpha', 'Section Beta', 'Section Gamma'])
                ->count()
        );

        $html = $this->actingAs($user)
            ->get(route('batches.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('Section Alpha', $html);
        $this->assertStringContainsString('Section Beta', $html);
        $this->assertStringContainsString('Section Gamma', $html);
        $this->assertStringContainsString('2030 - 2034', $html);
    }

    public function test_year_and_level_indexes_redirect_to_setup_hub(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('academic.years.index'))
            ->assertRedirect(route('batches.index').'#years');

        $this->actingAs($user)
            ->get(route('academic.levels.index'))
            ->assertRedirect(route('batches.index').'#levels');
    }

    public function test_can_create_year_from_setup_hub(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)->post(route('academic.years.store'), [
            'title' => '2035-2039',
            'starts_on' => '2035-09-01',
            'ends_on' => '2039-08-31',
            'is_current' => '0',
        ])->assertRedirect(route('batches.index').'#years');

        $this->assertDatabaseHas('academic_years', ['title' => '2035-2039']);
    }
}
