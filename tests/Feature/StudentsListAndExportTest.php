<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\User;
use App\Support\LmsDate;
use App\Support\StudentRoll;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentsListAndExportTest extends TestCase
{
    use RefreshDatabase;

    private function spreadsheetFromStreamedResponse(TestResponse $response): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'lms-roster');
        $this->assertNotFalse($path);
        try {
            file_put_contents($path, $response->streamedContent());

            return IOFactory::load($path);
        } finally {
            @unlink($path);
        }
    }

    /** @return list<string> */
    private function allCellValuesFlattened(Spreadsheet $spreadsheet): array
    {
        $ws = $spreadsheet->getActiveSheet();
        $out = [];
        foreach ($ws->toArray() as $row) {
            foreach ($row as $cell) {
                if ($cell !== null && $cell !== '') {
                    $out[] = (string) $cell;
                }
            }
        }

        return $out;
    }

    public function test_students_index_paginates_and_search_finds_by_roll(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);

        $this->actingAs($user)
            ->get(route('students.index', ['q' => 'A001', 'status' => 'all']))
            ->assertOk()
            ->assertSee($student->full_name, false);
    }

    public function test_students_index_displays_contact_with_leading_zero(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);
        $student->update(['student_mobile' => '3001234567']);

        $this->actingAs($user)
            ->get(route('students.index', ['q' => $student->full_name, 'status' => 'all']))
            ->assertOk()
            ->assertSee('03001234567', false);
    }

    public function test_students_index_actions_dropdown_closes_after_menu_item_click(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('students.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee("@click=\"if (\$event.target.closest('[role=menuitem]')) closeMenu()\"", false);
    }

    public function test_inactive_students_show_last_roll_and_class_on_index(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);
        $rollDisplay = StudentRoll::display($student->currentEnrollment?->roll_no ?? '');
        $sectionLabel = $student->currentEnrollment?->batch?->displayLabel();

        $this->actingAs($user)
            ->post(route('students.deactivate', $student))
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('students.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee($student->full_name, false)
            ->assertSee($rollDisplay, false)
            ->assertSee($sectionLabel, false)
            ->assertSee('Delete permanently', false);
    }

    public function test_profile_export_excel_download_returns_spreadsheet(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);

        $response = $this->actingAs($user)->post(route('students.export.download', $student), [
            'format' => 'excel',
            'columns' => ['full_name', 'roll_no'],
        ]);

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $response->headers->get('content-type'));
    }

    public function test_export_filtered_roster_returns_excel_for_section_batch(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $batchB = LawTestData::batchLlb1SectionB();

        $response = $this->actingAs($user)->post(route('students.roster-export.download'), [
            'status' => 'all',
            'academic_year_id' => $batchB->academic_year_id,
            'academic_level_id' => $batchB->academic_level_id,
            'batch_id' => $batchB->id,
            'columns' => ['full_name', 'roll_no', 'section_name'],
        ]);

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $response->headers->get('content-type'));
        $body = $response->streamedContent();
        $this->assertStringStartsWith("PK\x03\x04", $body);
        $this->assertStringContainsString('xl/sharedStrings.xml', $body);
    }

    public function test_export_filtered_roster_with_installments_includes_three_installment_columns(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $batch = LawTestData::batchLlb1SectionA();
        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);

        $meta = [
            'semester_fee_gross_cents' => 1000000,
            'semester_fee_discount_cents' => 0,
            'semester_fee_final_cents' => 1000000,
            'installment_label' => 'Semester installment',
        ];
        $amounts = ['3333.00', '3333.00', '3334.00'];
        foreach ([0, 1, 2] as $idx) {
            FeeCharge::query()->create([
                'institute_id' => (int) $student->institute_id,
                'student_id' => (int) $student->id,
                'enrollment_id' => (int) $enrollment->id,
                'batch_id' => (int) $enrollment->batch_id,
                'fee_package_id' => null,
                'fee_fund_id' => null,
                'source' => 'semester_installment',
                'title' => 'Semester tuition – Semester installment '.($idx + 1),
                'due_on' => now()->toDateString(),
                'amount' => $amounts[$idx],
                'paid_amount' => 0,
                'status' => 'open',
                'meta' => array_merge($meta, [
                    'installment_index' => $idx,
                    'installment' => 'Semester installment '.($idx + 1),
                ]),
            ]);
        }

        $response = $this->actingAs($user)->post(route('students.roster-export.download'), [
            'status' => 'all',
            'academic_year_id' => $batch->academic_year_id,
            'academic_level_id' => $batch->academic_level_id,
            'batch_id' => $batch->id,
            'columns' => [
                'full_name',
                'roll_no',
                'semester_installment_1',
                'semester_installment_2',
                'semester_installment_3',
            ],
        ]);

        $response->assertOk();
        $flat = $this->allCellValuesFlattened($this->spreadsheetFromStreamedResponse($response));
        $this->assertContains('Semester installment 1 (posted)', $flat);
        $this->assertContains('3,333', $flat);
        $this->assertContains('3,334', $flat);
    }

    public function test_roster_export_form_page_loads_with_column_checkboxes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('students.roster-export'))
            ->assertOk()
            ->assertSee('Download student roster', false)
            ->assertSee('Columns to include', false)
            ->assertSee('Full name', false)
            ->assertSee('Semester installment 1 (posted)', false);
    }

    public function test_roster_export_requires_at_least_one_column(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('students.roster-export.download'), [
                'status' => 'all',
                'columns' => [],
            ])
            ->assertSessionHasErrors('columns');
    }

    public function test_export_filtered_roster_without_installments_omits_installment_headers(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $batch = LawTestData::batchLlb1SectionB();

        $response = $this->actingAs($user)->post(route('students.roster-export.download'), [
            'status' => 'all',
            'academic_year_id' => $batch->academic_year_id,
            'academic_level_id' => $batch->academic_level_id,
            'batch_id' => $batch->id,
            'columns' => ['full_name', 'roll_no', 'section_name'],
        ]);

        $response->assertOk();
        $flat = $this->allCellValuesFlattened($this->spreadsheetFromStreamedResponse($response));
        $this->assertNotContains('Semester installment 1 (posted)', $flat);
    }

    public function test_all_student_record_includes_date_of_joining_from_lms_entry(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $student = LawTestData::studentSectionA(1);
        $student->forceFill(['created_at' => '2025-10-15 09:30:00'])->save();

        $this->actingAs($user)
            ->get(route('students.roster-export', ['status' => 'all']))
            ->assertOk()
            ->assertSee('Date of joining', false);

        $response = $this->actingAs($user)->post(route('students.roster-export.download'), [
            'status' => 'all',
            'columns' => ['full_name', 'date_of_joining'],
        ]);

        $response->assertOk();
        $flat = $this->allCellValuesFlattened($this->spreadsheetFromStreamedResponse($response));
        $this->assertContains('Date of joining', $flat);
        $this->assertContains(LmsDate::format('2025-10-15'), $flat);
    }
}
