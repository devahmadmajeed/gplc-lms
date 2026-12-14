<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentAccountsSectionDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounts_page_groups_students_by_section_on_one_screen(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->firstOrFail();

        $sectionA = LawTestData::batchLlb1SectionA();
        $sectionB = LawTestData::batchLlb1SectionB();
        $studentA = LawTestData::studentSectionA(1);
        $studentB = LawTestData::studentSectionB(1);

        $response = $this->actingAs($admin)
            ->get(route('students.accounts.index'))
            ->assertOk();

        $response->assertSee($sectionA->displayLabel(), false);
        $response->assertSee($sectionB->displayLabel(), false);
        $response->assertSee($studentA->full_name, false);
        $response->assertSee($studentB->full_name, false);
        $response->assertSee('across 2 sections', false);
        $response->assertDontSee('pagination', false);
    }

    public function test_accounts_page_lists_inactive_students_in_last_section(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);
        $rollDisplay = \App\Support\StudentRoll::display($student->currentEnrollment?->roll_no ?? '');
        $sectionLabel = $student->currentEnrollment?->batch?->displayLabel();

        $this->actingAs($admin)
            ->post(route('students.deactivate', $student))
            ->assertRedirect();

        $response = $this->actingAs($admin)
            ->get(route('students.accounts.index'))
            ->assertOk();

        $response->assertSee('Inactive students', false);
        $response->assertSee($student->full_name, false);
        $response->assertSee($rollDisplay, false);
        $response->assertSee('Last: '.$sectionLabel, false);
        $response->assertSee('Delete', false);
        $this->assertLessThan(
            strpos((string) $response->getContent(), 'Inactive students'),
            strpos((string) $response->getContent(), $sectionLabel),
        );
    }
}
