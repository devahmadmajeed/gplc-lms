<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\FeeFund;
use App\Models\FeeLedgerEntry;
use App\Models\Student;
use App\Models\User;
use App\Services\FeeLedgerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeEditFundsTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_funds_page_loads_for_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $this->get(route('fees.edit-funds'))
            ->assertOk()
            ->assertSee('Edit funds', false);
    }

    public function test_edit_funds_charges_endpoint_lists_student_fund_rows(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = LawTestData::studentSectionA(1);
        $fund = FeeFund::query()->create([
            'institute_id' => (int) $student->institute_id,
            'name' => 'Edit funds test '.uniqid(),
            'default_amount' => 200,
            'is_active' => true,
        ]);

        $this->post(route('fees.funds.store'), [
            'target_type' => 'student',
            'student_id' => $student->id,
            'fee_fund_id' => $fund->id,
            'amount' => '250',
            'due_on' => '2026-06-15',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $response = $this->getJson(route('fees.edit-funds.charges', $student));
        $response->assertOk();
        $response->assertJsonPath('student_id', $student->id);
        $this->assertCount(1, $response->json('charges'));
        $this->assertSame($fund->name, $response->json('charges.0.fund_name'));
        $this->assertTrue($response->json('charges.0.editable'));
    }

    public function test_fund_update_from_edit_funds_returns_to_edit_funds_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = LawTestData::studentSectionA(1);
        $fund = FeeFund::query()->create([
            'institute_id' => (int) $student->institute_id,
            'name' => 'Redirect test '.uniqid(),
            'default_amount' => 100,
            'is_active' => true,
        ]);

        $this->post(route('fees.funds.store'), [
            'target_type' => 'student',
            'student_id' => $student->id,
            'fee_fund_id' => $fund->id,
            'amount' => '300',
            'due_on' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $charge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('fee_fund_id', $fund->id)
            ->firstOrFail();

        $this->from(route('fees.edit-funds', ['student_id' => $student->id]))
            ->patch(route('students.fee-charges.update', [$student, $charge]), [
                '_return' => 'edit-funds',
                'amount' => '350',
                'due_on' => '2026-07-01',
            ])
            ->assertRedirect(route('fees.edit-funds', ['student_id' => $student->id]))
            ->assertSessionHasNoErrors();
    }

    public function test_edit_funds_can_reduce_total_fund_amount_when_partially_paid(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();
        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'EF-P1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-EFP1',
            'full_name' => 'Edit Funds Partial',
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '30000',
            'fund_rows' => [
                ['label' => 'Library fund', 'amount' => '500'],
            ],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Edit Funds Partial')->firstOrFail();
        $fund = FeeFund::query()->create([
            'institute_id' => (int) $student->institute_id,
            'name' => 'Partial edit '.uniqid(),
            'default_amount' => 500,
            'is_active' => true,
        ]);

        $this->post(route('fees.funds.store'), [
            'target_type' => 'student',
            'student_id' => $student->id,
            'fee_fund_id' => $fund->id,
            'amount' => '1000',
            'due_on' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $charge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('fee_fund_id', $fund->id)
            ->firstOrFail();

        $this->post(route('fees.receipts.store'), [
            'student_id' => $student->id,
            'paid_on' => '2025-10-15',
            'method' => 'cash',
            'gbp_rate_pkr' => '360',
            'pay' => [
                (string) $charge->id => '400',
            ],
        ])->assertRedirect();

        $charge->refresh();
        $this->assertSame(400.0, (float) $charge->paid_amount);
        $this->assertSame('partial', $charge->status);

        $response = $this->getJson(route('fees.edit-funds.charges', $student));
        $response->assertOk();
        $row = collect($response->json('charges'))->firstWhere('id', $charge->id);
        $this->assertNotNull($row);
        $this->assertTrue($row['editable']);
        $this->assertFalse($row['deletable']);
        $this->assertSame('total', $row['amount_basis']);
        $this->assertEqualsWithDelta(1000.0, (float) $row['edit_amount'], 0.001);
        $this->assertEqualsWithDelta(400.0, (float) $row['min_amount'], 0.001);

        $originalDueOn = $charge->due_on?->toDateString();

        $this->from(route('fees.edit-funds', ['student_id' => $student->id]))
            ->patch(route('students.fee-charges.update', [$student, $charge]), [
                '_return' => 'edit-funds',
                'amount_basis' => 'total',
                'amount' => '400',
            ])
            ->assertRedirect(route('fees.edit-funds', ['student_id' => $student->id]))
            ->assertSessionHasNoErrors();

        $charge->refresh();
        $this->assertSame('400.00', (string) $charge->amount);
        $this->assertSame(400.0, (float) $charge->paid_amount);
        $this->assertSame('paid', $charge->status);
        $this->assertSame($originalDueOn, $charge->due_on?->toDateString());
        $this->assertEqualsWithDelta(0.0, (float) $charge->amount - (float) $charge->paid_amount, 0.001);

        $ledgerCharge = FeeLedgerEntry::query()
            ->where('entry_type', 'charge')
            ->where('reference_type', 'fee_charge')
            ->where('reference_id', $charge->id)
            ->orderBy('id')
            ->first();
        $this->assertNotNull($ledgerCharge);
        $this->assertEqualsWithDelta(400.0, (float) $ledgerCharge->debit, 0.001);
        $this->assertSame(0, FeeLedgerEntry::query()
            ->where('entry_type', 'charge_adjustment')
            ->where('reference_type', 'fee_charge')
            ->where('reference_id', $charge->id)
            ->count());
    }

    public function test_editing_admission_fund_updates_same_charge_without_duplicating_ledger_row(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'REG-LEDGER-1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-RL1',
            'full_name' => 'Registration Ledger Student',
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '30000',
            'fund_rows' => [
                ['label' => 'Registration enrollment fee', 'amount' => '19500'],
            ],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Registration Ledger Student')->firstOrFail();
        $charge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'fund')
            ->firstOrFail();

        $this->patch(route('students.fee-charges.update', [$student, $charge]), [
            '_return' => 'edit-funds',
            'amount' => '15000',
            'due_on' => '2026-06-08',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $charge->refresh();
        $this->assertSame((int) $charge->id, (int) FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'fund')
            ->value('id'));
        $this->assertSame(1, FeeCharge::query()->where('student_id', $student->id)->where('source', 'fund')->count());
        $this->assertSame('15000.00', (string) $charge->amount);

        $this->get(route('students.fee-record', ['student' => $student, 'manage' => 1]))
            ->assertOk()
            ->assertSee('Registration Fee', false);

        $this->assertSame(1, FeeCharge::query()->where('student_id', $student->id)->where('source', 'fund')->count());

        $ledgerCharge = FeeLedgerEntry::query()
            ->where('entry_type', 'charge')
            ->where('reference_type', 'fee_charge')
            ->where('reference_id', $charge->id)
            ->orderBy('id')
            ->first();
        $this->assertNotNull($ledgerCharge);
        $this->assertEqualsWithDelta(15000.0, (float) $ledgerCharge->debit, 0.001);
    }

    public function test_fully_paid_fund_is_not_editable_on_edit_funds_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'EF-DATE-1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-EFD1',
            'full_name' => 'Fund Date Edit Student',
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '30000',
            'fund_rows' => [
                ['label' => 'Library fund', 'amount' => '500'],
            ],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Fund Date Edit Student')->firstOrFail();
        $fund = FeeFund::query()->create([
            'institute_id' => (int) $student->institute_id,
            'name' => 'Date edit fund '.uniqid(),
            'default_amount' => 1000,
            'is_active' => true,
        ]);

        $this->post(route('fees.funds.store'), [
            'target_type' => 'student',
            'student_id' => $student->id,
            'fee_fund_id' => $fund->id,
            'amount' => '1000',
            'due_on' => '2025-10-01',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $charge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('fee_fund_id', $fund->id)
            ->firstOrFail();

        $this->post(route('fees.receipts.store'), [
            'student_id' => $student->id,
            'paid_on' => '2025-10-15',
            'method' => 'cash',
            'gbp_rate_pkr' => '360',
            'pay' => [
                (string) $charge->id => '1000',
            ],
        ])->assertRedirect();

        $charge->refresh();
        $this->assertSame('paid', $charge->status);

        $response = $this->getJson(route('fees.edit-funds.charges', $student));
        $row = collect($response->json('charges'))->firstWhere('id', $charge->id);
        $this->assertFalse($row['editable']);
        $this->assertFalse($row['amount_editable']);
        $this->assertFalse($row['deletable']);

        $this->from(route('fees.edit-funds', ['student_id' => $student->id]))
            ->patch(route('students.fee-charges.update', [$student, $charge]), [
                '_return' => 'edit-funds',
                'amount' => '1000',
            ])
            ->assertRedirect(route('fees.edit-funds', ['student_id' => $student->id]))
            ->assertSessionHasErrors('fund');

        $charge->refresh();
        $this->assertSame('1000.00', (string) $charge->amount);
        $this->assertSame('2025-10-01', $charge->due_on?->toDateString());
    }

    public function test_editing_fund_removes_unpaid_duplicate_for_same_fund(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = LawTestData::studentSectionA(1);
        $fund = FeeFund::query()->create([
            'institute_id' => (int) $student->institute_id,
            'name' => 'Dup cleanup '.uniqid(),
            'default_amount' => 19500,
            'is_active' => true,
        ]);

        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);

        $kept = FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'batch_id' => $enrollment->batch_id,
            'fee_fund_id' => $fund->id,
            'source' => 'fund',
            'title' => $fund->name,
            'due_on' => '2025-09-01',
            'amount' => '19500.00',
            'paid_amount' => 0,
            'status' => 'open',
            'meta' => ['line_ref' => 'enr:'.$enrollment->id.':fund_id:'.$fund->id],
        ]);
        app(FeeLedgerService::class)->postCharge($kept);

        $duplicate = FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'batch_id' => $enrollment->batch_id,
            'fee_fund_id' => $fund->id,
            'source' => 'fund',
            'title' => $fund->name,
            'due_on' => '2026-06-08',
            'amount' => '19500.00',
            'paid_amount' => 0,
            'status' => 'open',
        ]);
        app(FeeLedgerService::class)->postCharge($duplicate);

        $this->patch(route('students.fee-charges.update', [$student, $kept]), [
            '_return' => 'edit-funds',
            'amount' => '15000',
            'due_on' => '2025-09-01',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertNull(FeeCharge::query()->find($duplicate->id));
        $this->assertSame(1, FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('fee_fund_id', $fund->id)
            ->count());
        $kept->refresh();
        $this->assertSame('15000.00', (string) $kept->amount);
    }
}
