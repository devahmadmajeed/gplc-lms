<?php

namespace Tests\Unit;

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\Institute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchDisplayLabelTest extends TestCase
{
    use RefreshDatabase;

    public function test_display_label_uses_semester_section_year_format(): void
    {
        $institute = Institute::query()->create(['name' => 'Test Institute', 'slug' => 'test']);

        $year = AcademicYear::query()->create([
            'institute_id' => $institute->id,
            'title' => '2025-2029',
            'starts_on' => '2025-01-01',
            'ends_on' => '2029-12-31',
            'is_current' => true,
        ]);

        $level = AcademicLevel::query()->create([
            'institute_id' => $institute->id,
            'name' => 'LLB Semester 2',
            'sort_order' => 2,
        ]);

        $batch = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $level->id,
            'academic_year_id' => $year->id,
            'semester_term' => 'fall',
            'name' => 'Section A',
            'is_active' => true,
        ]);

        $this->assertSame('LLB Semester II - Section A - 2025 - 2029', $batch->displayLabel());
        $this->assertSame('LLB Semester II · Fall', $batch->semesterPickerLabel());
    }

    public function test_for_dropdown_excludes_inactive_batches(): void
    {
        $institute = Institute::query()->create(['name' => 'Test Institute', 'slug' => 'test-2']);

        $year = AcademicYear::query()->create([
            'institute_id' => $institute->id,
            'title' => '2025-2029',
            'starts_on' => '2025-01-01',
            'ends_on' => '2029-12-31',
            'is_current' => true,
        ]);

        $level = AcademicLevel::query()->create([
            'institute_id' => $institute->id,
            'name' => 'LLB Semester 1',
            'sort_order' => 1,
        ]);

        $active = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $level->id,
            'academic_year_id' => $year->id,
            'name' => 'Section A',
            'is_active' => true,
        ]);

        Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $level->id,
            'academic_year_id' => $year->id,
            'name' => 'Section B',
            'is_active' => false,
        ]);

        $ids = Batch::forDropdown($institute->id)->pluck('id')->all();

        $this->assertSame([$active->id], $ids);
    }

    public function test_for_dropdown_orders_semester_then_year_then_section(): void
    {
        $institute = Institute::query()->create(['name' => 'Test Institute', 'slug' => 'test-order']);

        $yearOld = AcademicYear::query()->create([
            'institute_id' => $institute->id,
            'title' => '2024-2028',
            'starts_on' => '2024-01-01',
            'ends_on' => '2028-12-31',
            'is_current' => false,
        ]);
        $yearNew = AcademicYear::query()->create([
            'institute_id' => $institute->id,
            'title' => '2025-2029',
            'starts_on' => '2025-01-01',
            'ends_on' => '2029-12-31',
            'is_current' => true,
        ]);

        $sem2 = AcademicLevel::query()->create([
            'institute_id' => $institute->id,
            'name' => 'LLB Semester 2',
            'sort_order' => 20,
        ]);
        $sem1 = AcademicLevel::query()->create([
            'institute_id' => $institute->id,
            'name' => 'LLB Semester 1',
            'sort_order' => 10,
        ]);

        $sem2A = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $sem2->id,
            'academic_year_id' => $yearNew->id,
            'name' => 'Section A',
            'is_active' => true,
        ]);
        $sem1B = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $sem1->id,
            'academic_year_id' => $yearNew->id,
            'name' => 'Section B',
            'is_active' => true,
        ]);
        $sem1AOld = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $sem1->id,
            'academic_year_id' => $yearOld->id,
            'name' => 'Section A',
            'is_active' => true,
        ]);
        $sem1ANew = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $sem1->id,
            'academic_year_id' => $yearNew->id,
            'name' => 'Section A',
            'is_active' => true,
        ]);

        $ids = Batch::forDropdown($institute->id)->pluck('id')->all();

        $this->assertSame([
            $sem1AOld->id,
            $sem1ANew->id,
            $sem1B->id,
            $sem2A->id,
        ], $ids);
    }
}
