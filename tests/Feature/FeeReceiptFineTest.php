<?php

namespace Tests\Feature;

use App\Http\Controllers\Lms\StudentController;
use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeReceiptFineTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipts_store_can_add_fine_with_fee_payment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'FINE-1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-FINE1',
            'full_name' => 'Fine Receipt Student',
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
            'fund_rows' => [],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Fine Receipt Student')->firstOrFail();
        $instCharge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->firstOrFail();

        $this->post(route('fees.receipts.store'), [
            'student_id' => $student->id,
            'paid_on' => '2025-10-20',
            'method' => 'cash',
            'gbp_rate_pkr' => '360',
            'pay' => [
                (string) $instCharge->id => '500',
            ],
            'fine_amount' => '250',
            'fine_reason' => 'Late submission',
        ])->assertRedirect();

        $fineCharge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'fine')
            ->firstOrFail();
        $this->assertSame('fine', $fineCharge->source);
        $this->assertSame('Fine — Late submission', $fineCharge->title);
        $this->assertEqualsWithDelta(250.0, (float) $fineCharge->amount, 0.001);
        $this->assertEqualsWithDelta(250.0, (float) $fineCharge->paid_amount, 0.001);
        $this->assertSame('paid', $fineCharge->status);

        $payment = FeePayment::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertEqualsWithDelta(180250.0, (float) $payment->amount, 0.001);
        $this->assertCount(2, $payment->allocations);

        $this->assertDatabaseHas('fee_ledger_entries', [
            'reference_type' => 'fee_charge',
            'reference_id' => $fineCharge->id,
            'entry_type' => 'charge',
            'debit' => '250.00',
        ]);
    }

    public function test_receipts_store_can_record_fine_only(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'FINE-2',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-FINE2',
            'full_name' => 'Fine Only Student',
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
            'fund_rows' => [],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Fine Only Student')->firstOrFail();
        FeeCharge::query()->where('student_id', $student->id)->update([
            'paid_amount' => \DB::raw('amount'),
            'status' => 'paid',
        ]);

        $this->post(route('fees.receipts.store'), [
            'student_id' => $student->id,
            'paid_on' => '2025-11-01',
            'method' => 'bank transfer',
            'gbp_rate_pkr' => '360',
            'fine_amount' => '100',
        ])->assertRedirect();

        $payment = FeePayment::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertEqualsWithDelta(100.0, (float) $payment->amount, 0.001);

        $fineCharge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'fine')
            ->firstOrFail();
        $this->assertSame('Fine', $fineCharge->title);

        $ledgerPayment = FeeLedgerEntry::query()
            ->where('reference_type', 'fee_payment')
            ->where('reference_id', $payment->id)
            ->firstOrFail();
        $this->assertEqualsWithDelta(100.0, (float) $ledgerPayment->credit, 0.001);
    }

    public function test_fee_ledger_shows_fine_on_received_row_only(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'FINE-3',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-FINE3',
            'full_name' => 'Fine Ledger Student',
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
            'fund_rows' => [],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Fine Ledger Student')->firstOrFail();

        $this->post(route('fees.receipts.store'), [
            'student_id' => $student->id,
            'paid_on' => '2025-10-25',
            'method' => 'cash',
            'gbp_rate_pkr' => '360',
            'fine_amount' => '150',
            'fine_reason' => 'Library fine',
        ])->assertRedirect();

        $controller = app(StudentController::class);
        $reflection = new \ReflectionClass($controller);
        $buildRows = $reflection->getMethod('buildLedgerRows');
        $buildRows->setAccessible(true);

        $charges = FeeCharge::query()->where('student_id', $student->id)->with(['batch', 'enrollment', 'fund'])->get();
        $payments = FeePayment::query()
            ->where('student_id', $student->id)
            ->whereNull('voided_at')
            ->with(['allocations' => fn ($q) => $q->orderBy('id')->with('charge')])
            ->get();

        /** @var list<array<string, mixed>> $rows */
        $rows = $buildRows->invoke($controller, $charges, $payments);

        $fineChargeRows = collect($rows)->filter(fn (array $row): bool => ($row['kind'] ?? '') === 'charge' && ($row['line_type'] ?? '') === 'Fine');
        $fineReceiptRows = collect($rows)->filter(fn (array $row): bool => ($row['kind'] ?? '') === 'receipt_line' && ($row['line_type'] ?? '') === 'Fine');

        $this->assertCount(0, $fineChargeRows);
        $this->assertCount(1, $fineReceiptRows);
        $this->assertSame('Fine — Library fine', $fineReceiptRows->first()['description']);
        $this->assertNull($fineReceiptRows->first()['display_due']);
    }
}
