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

class FeeReceiptAddFineTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_add_fine_to_existing_receipt(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'ARF-1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-ARF1',
            'full_name' => 'Amend Receipt Fine Student',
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

        $student = Student::query()->where('full_name', 'Amend Receipt Fine Student')->firstOrFail();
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
        ])->assertRedirect();

        $payment = FeePayment::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertEqualsWithDelta(180000.0, (float) $payment->amount, 0.001);
        $this->assertCount(1, $payment->allocations);

        $this->post(route('fees.receipts.add-fine', $payment), [
            'fine_amount' => '200',
            'fine_reason' => 'Late payment',
        ])
            ->assertRedirect(route('fees.receipts.show', $payment))
            ->assertSessionHas('status');

        $payment->refresh()->load('allocations.charge');
        $this->assertEqualsWithDelta(180200.0, (float) $payment->amount, 0.001);
        $this->assertCount(2, $payment->allocations);

        $fineCharge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'fine')
            ->firstOrFail();
        $this->assertSame('Fine — Late payment', $fineCharge->title);
        $this->assertEqualsWithDelta(200.0, (float) $fineCharge->amount, 0.001);
        $this->assertEqualsWithDelta(200.0, (float) $fineCharge->paid_amount, 0.001);
        $this->assertSame('paid', $fineCharge->status);

        $this->assertDatabaseHas('fee_ledger_entries', [
            'reference_type' => 'fee_payment',
            'reference_id' => $payment->id,
            'entry_type' => 'payment_adjustment',
            'credit' => '200.00',
        ]);
    }

    public function test_can_add_whole_rupee_fine_amount_like_500(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'ARF-500',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-ARF500',
            'full_name' => 'Fine Five Hundred Student',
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

        $student = Student::query()->where('full_name', 'Fine Five Hundred Student')->firstOrFail();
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
        ])->assertRedirect();

        $payment = FeePayment::query()->where('student_id', $student->id)->firstOrFail();

        $this->post(route('fees.receipts.add-fine', $payment), [
            'fine_amount' => '500',
        ])->assertRedirect(route('fees.receipts.show', $payment));

        $payment->refresh();
        $this->assertEqualsWithDelta(180500.0, (float) $payment->amount, 0.001);

        $fineCharge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'fine')
            ->firstOrFail();
        $this->assertEqualsWithDelta(500.0, (float) $fineCharge->amount, 0.001);
    }

    public function test_cannot_add_fine_to_voided_receipt(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'ARF-2',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-ARF2',
            'full_name' => 'Voided Receipt Fine Student',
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

        $student = Student::query()->where('full_name', 'Voided Receipt Fine Student')->firstOrFail();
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
        ])->assertRedirect();

        $payment = FeePayment::query()->where('student_id', $student->id)->firstOrFail();

        $this->post(route('fees.void-receipt.store'), [
            'payment_id' => $payment->id,
            'reason' => 'Test void',
        ])->assertRedirect();

        $this->post(route('fees.receipts.add-fine', $payment), [
            'fine_amount' => '100',
        ])
            ->assertSessionHasErrors('fine_amount');

        $this->assertSame(0, FeeLedgerEntry::query()
            ->where('reference_type', 'fee_payment')
            ->where('reference_id', $payment->id)
            ->where('entry_type', 'payment_adjustment')
            ->count());
    }

    public function test_receipt_show_page_includes_add_fine_form_for_active_receipt(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'ARF-3',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-ARF3',
            'full_name' => 'Receipt Show Fine Student',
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

        $student = Student::query()->where('full_name', 'Receipt Show Fine Student')->firstOrFail();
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
        ])->assertRedirect();

        $payment = FeePayment::query()->where('student_id', $student->id)->firstOrFail();

        $this->get(route('fees.receipts.show', $payment))
            ->assertOk()
            ->assertSee('Add fine to this receipt');
    }

    public function test_can_remove_fine_from_existing_receipt(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'ARF-4',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-ARF4',
            'full_name' => 'Remove Fine Student',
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

        $student = Student::query()->where('full_name', 'Remove Fine Student')->firstOrFail();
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
        ])->assertRedirect();

        $payment = FeePayment::query()->where('student_id', $student->id)->firstOrFail();

        $this->post(route('fees.receipts.add-fine', $payment), [
            'fine_amount' => '200',
            'fine_reason' => 'Late fee',
        ])->assertRedirect(route('fees.receipts.show', $payment));

        $payment->refresh()->load('allocations.charge');
        $fineAllocation = $payment->allocations->first(
            fn ($alloc) => (string) ($alloc->charge?->source ?? '') === 'fine',
        );
        $this->assertNotNull($fineAllocation);
        $this->assertEqualsWithDelta(180200.0, (float) $payment->amount, 0.001);

        $this->post(route('fees.receipts.remove-fine', [$payment, $fineAllocation]))
            ->assertRedirect(route('fees.receipts.show', $payment))
            ->assertSessionHas('status');

        $payment->refresh()->load('allocations.charge');
        $this->assertEqualsWithDelta(180000.0, (float) $payment->amount, 0.001);
        $this->assertCount(1, $payment->allocations);
        $this->assertFalse(
            FeeCharge::query()->where('student_id', $student->id)->where('source', 'fine')->exists(),
        );

        $this->assertDatabaseHas('fee_ledger_entries', [
            'reference_type' => 'fee_payment',
            'reference_id' => $payment->id,
            'entry_type' => 'payment_adjustment',
            'debit' => '200.00',
        ]);
    }

    public function test_cannot_remove_non_fine_line_from_receipt(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'ARF-5',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-ARF5',
            'full_name' => 'Remove Tuition Student',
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

        $student = Student::query()->where('full_name', 'Remove Tuition Student')->firstOrFail();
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
        ])->assertRedirect();

        $payment = FeePayment::query()->where('student_id', $student->id)->with('allocations')->firstOrFail();
        $tuitionAllocation = $payment->allocations->firstOrFail();

        $this->post(route('fees.receipts.remove-fine', [$payment, $tuitionAllocation]))
            ->assertSessionHasErrors('fine');

        $payment->refresh();
        $this->assertEqualsWithDelta(180000.0, (float) $payment->amount, 0.001);
        $this->assertCount(1, $payment->allocations);
    }
}
