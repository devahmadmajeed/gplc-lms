<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeReceiptPerLineTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipts_store_allocates_per_line_amounts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'RCP-1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-RCP',
            'full_name' => 'Receipt Line Student',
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

        $student = Student::query()->where('full_name', 'Receipt Line Student')->firstOrFail();
        $charges = FeeCharge::query()->where('student_id', $student->id)->orderBy('id')->get();
        $this->assertGreaterThanOrEqual(2, $charges->count());

        $fundCharge = $charges->first(fn (FeeCharge $c) => $c->source === 'fund');
        $instCharge = $charges->first(fn (FeeCharge $c) => $c->source === 'semester_installment');
        $this->assertNotNull($fundCharge);
        $this->assertNotNull($instCharge);

        $this->post(route('fees.receipts.store'), [
            'student_id' => $student->id,
            'paid_on' => '2025-10-15',
            'method' => 'bank transfer',
            'notes' => 'Split test',
            'gbp_rate_pkr' => '360',
            'pay' => [
                (string) $fundCharge->id => '200',
                (string) $instCharge->id => '1000',
            ],
        ])->assertRedirect();

        $fundCharge->refresh();
        $instCharge->refresh();
        $this->assertSame(200.0, (float) $fundCharge->paid_amount);
        $this->assertSame(1000.0, (float) $instCharge->paid_amount);

        $payment = FeePayment::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertEqualsWithDelta(360200.0, (float) $payment->amount, 0.001);
        $this->assertCount(2, $payment->allocations);
        $this->assertMatchesRegularExpression('/^\d{4,5}$/', $payment->receipt_no);
        $this->assertSame('2025-10-15', $payment->paid_on->toDateString());

        $ledger = FeeLedgerEntry::query()
            ->where('reference_type', 'fee_payment')
            ->where('reference_id', $payment->id)
            ->firstOrFail();
        $this->assertSame('2025-10-15', $ledger->occurred_at->toDateString());
    }

    public function test_receipts_store_rejects_pay_above_outstanding(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'RCP-2',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-RCP2',
            'full_name' => 'Receipt Overpay Student',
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

        $student = Student::query()->where('full_name', 'Receipt Overpay Student')->firstOrFail();
        $instCharge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->firstOrFail();
        $outstanding = round((float) $instCharge->amount - (float) $instCharge->paid_amount, 2);

        $this->post(route('fees.receipts.store'), [
            'student_id' => $student->id,
            'paid_on' => '2025-10-15',
            'method' => 'cash',
            'gbp_rate_pkr' => '360',
            'pay' => [
                (string) $instCharge->id => (string) ($outstanding + 1),
            ],
        ])->assertSessionHasErrors('pay.'.$instCharge->id);

        $instCharge->refresh();
        $this->assertSame(0.0, (float) $instCharge->paid_amount);
        $this->assertSame(0, FeePayment::query()->where('student_id', $student->id)->count());
    }
}
