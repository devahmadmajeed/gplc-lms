<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class PriorSemesterDuesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_prior_semester_dues_list_shows_slim_columns_and_total_pending(): void
    {
        [$student] = $this->studentWithPriorSemesterPending(5000.0, 2000.0);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('fees.prior-semester-dues'))
            ->assertOk()
            ->assertSee($student->full_name, false)
            ->assertSee('Total pending', false)
            ->assertDontSee('Charged', false)
            ->assertDontSee('Paid', false)
            ->assertDontSee('Prior pending', false)
            ->assertDontSee('Current pending', false)
            ->assertDontSee('Pending funds', false)
            ->assertDontSee('Pending installments', false)
            ->assertSee('Total pending', false)
            ->assertSee('Download Excel', false);
    }

    public function test_list_includes_student_with_current_semester_pending_only(): void
    {
        $student = LawTestData::studentSectionA(2);
        $enrollment = $student->currentEnrollment ?? $student->enrollments()->where('status', 'active')->firstOrFail();

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $enrollment->id,
            'batch_id' => (int) $enrollment->batch_id,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Installment 2',
            'due_on' => now()->toDateString(),
            'amount' => '4000.00',
            'paid_amount' => '1000.00',
            'status' => 'partial',
            'meta' => ['installment_index' => 1],
        ]);

        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('fees.prior-semester-dues'))
            ->assertOk()
            ->assertSee($student->full_name, false);
    }

    public function test_installment_upto_filter_limits_current_semester_pending(): void
    {
        $student = LawTestData::studentSectionA(3);
        $enrollment = $student->currentEnrollment ?? $student->enrollments()->where('status', 'active')->firstOrFail();

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $enrollment->id,
            'batch_id' => (int) $enrollment->batch_id,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Installment 2',
            'due_on' => now()->toDateString(),
            'amount' => '3000.00',
            'paid_amount' => '0.00',
            'status' => 'open',
            'meta' => ['installment_index' => 1],
        ]);

        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('fees.prior-semester-dues', ['installment_upto' => 1]))
            ->assertOk()
            ->assertDontSee($student->full_name, false);

        $this->actingAs($admin)
            ->get(route('fees.prior-semester-dues', ['installment_upto' => 2]))
            ->assertOk()
            ->assertSee($student->full_name, false);
    }

    public function test_view_opens_fee_record_print_in_new_tab(): void
    {
        [$student] = $this->studentWithPriorSemesterPending(5000.0, 2000.0);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('fees.prior-semester-dues'))
            ->assertOk()
            ->assertSee(route('students.fee-record.print', $student, false), false)
            ->assertSee('target="_blank"', false);
    }

    public function test_legacy_show_url_redirects_to_print_ledger(): void
    {
        [$student] = $this->studentWithPriorSemesterPending(5000.0, 2000.0);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('fees.prior-semester-dues.show', $student))
            ->assertRedirect(route('fees.prior-semester-dues.print', $student));
    }

    public function test_prior_semester_dues_print_screen_loads(): void
    {
        [$student] = $this->studentWithPriorSemesterPending(5000.0, 2000.0);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('fees.prior-semester-dues.print', $student))
            ->assertOk()
            ->assertSee('Semester dues ledger', false)
            ->assertSee('Previous and current semesters', false)
            ->assertSee('Prior pending', false)
            ->assertSee('Current pending', false);
    }

    public function test_prior_semester_dues_export_downloads_excel(): void
    {
        [$student] = $this->studentWithPriorSemesterPending(5000.0, 2000.0);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)
            ->get(route('fees.prior-semester-dues.export'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('prior-semester-dues-', (string) $response->headers->get('content-disposition'));
    }

    /**
     * @return array{0: Student, 1: StudentBatchEnrollment}
     */
    private function studentWithPriorSemesterPending(float $amount, float $paidAmount): array
    {
        $student = LawTestData::studentSectionA(1);
        $priorEnrollment = $student->enrollments()->orderBy('id')->firstOrFail();
        $currentBatch = LawTestData::batchLlb2SectionA();

        $priorEnrollment->update([
            'status' => 'transferred',
            'left_on' => now()->toDateString(),
            'batch_id' => LawTestData::batchLlb1SectionA()->id,
        ]);

        $currentEnrollment = StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $currentBatch->id,
            'roll_no' => 'A001',
            'enrolled_on' => now()->toDateString(),
            'status' => 'active',
        ]);

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $priorEnrollment->id,
            'batch_id' => (int) $priorEnrollment->batch_id,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Installment 1',
            'due_on' => now()->toDateString(),
            'amount' => number_format($amount, 2, '.', ''),
            'paid_amount' => number_format($paidAmount, 2, '.', ''),
            'status' => 'partial',
            'meta' => ['installment_index' => 0],
        ]);

        $student->refresh();

        return [$student, $currentEnrollment];
    }
}
