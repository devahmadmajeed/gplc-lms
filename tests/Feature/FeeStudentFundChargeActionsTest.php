<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\FeeFund;
use App\Models\FeeLedgerEntry;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeStudentFundChargeActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_unpaid_student_fund_charge_from_fee_ledger(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'FUND-D1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-FD1',
            'full_name' => 'Fund Delete Student',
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

        $student = Student::query()->where('full_name', 'Fund Delete Student')->firstOrFail();

        $fund = FeeFund::query()->create([
            'institute_id' => (int) $student->institute_id,
            'name' => 'Ledger fund '.uniqid(),
            'default_amount' => 100,
            'is_active' => true,
        ]);

        $this->post(route('fees.funds.store'), [
            'target_type' => 'student',
            'student_id' => $student->id,
            'fee_fund_id' => $fund->id,
            'amount' => '150.00',
            'due_on' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $charge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('fee_fund_id', $fund->id)
            ->where('source', 'fund')
            ->firstOrFail();

        $voidBefore = FeeLedgerEntry::query()->where('entry_type', 'charge_void')->count();

        $manageLedger = route('students.fee-record', ['student' => $student, 'manage' => 1]);

        $this->from($manageLedger)
            ->delete(route('students.fee-charges.destroy', [$student, $charge]))
            ->assertRedirect($manageLedger)
            ->assertSessionHasNoErrors();

        $this->assertNull(FeeCharge::query()->find($charge->id));
        $this->assertSame($voidBefore + 1, FeeLedgerEntry::query()->where('entry_type', 'charge_void')->count());
    }

    public function test_admin_can_update_unpaid_student_fund_charge_amount(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'FUND-U1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-FU1',
            'full_name' => 'Fund Update Student',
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

        $student = Student::query()->where('full_name', 'Fund Update Student')->firstOrFail();

        $fund = FeeFund::query()->create([
            'institute_id' => (int) $student->institute_id,
            'name' => 'Ledger fund upd '.uniqid(),
            'default_amount' => 80,
            'is_active' => true,
        ]);

        $this->post(route('fees.funds.store'), [
            'target_type' => 'student',
            'student_id' => $student->id,
            'fee_fund_id' => $fund->id,
            'amount' => '100.00',
            'due_on' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $charge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('fee_fund_id', $fund->id)
            ->where('source', 'fund')
            ->firstOrFail();

        $ledgerCharge = FeeLedgerEntry::query()
            ->where('entry_type', 'charge')
            ->where('reference_type', 'fee_charge')
            ->where('reference_id', $charge->id)
            ->orderBy('id')
            ->firstOrFail();
        $this->assertEqualsWithDelta(100.0, (float) $ledgerCharge->debit, 0.001);
        $chargeCountBefore = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('fee_fund_id', $fund->id)
            ->where('source', 'fund')
            ->count();

        $manageLedger = route('students.fee-record', ['student' => $student, 'manage' => 1]);

        $this->from($manageLedger)
            ->patch(route('students.fee-charges.update', [$student, $charge]), [
                'amount' => '226',
                'due_on' => '2026-03-01',
            ])
            ->assertRedirect($manageLedger)
            ->assertSessionHasNoErrors();

        $charge->refresh();
        $this->assertSame('226.00', (string) $charge->amount);
        $this->assertSame('2026-03-01', $charge->due_on?->toDateString());
        $this->assertSame($chargeCountBefore, FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('fee_fund_id', $fund->id)
            ->where('source', 'fund')
            ->count());

        $ledgerCharge->refresh();
        $this->assertEqualsWithDelta(226.0, (float) $ledgerCharge->debit, 0.001);
        $this->assertSame(0, FeeLedgerEntry::query()
            ->where('entry_type', 'charge_adjustment')
            ->where('reference_type', 'fee_charge')
            ->where('reference_id', $charge->id)
            ->count());
    }
}
