<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeReceiptPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_printed_receipt_follows_college_receipt_format(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'RCP-PRINT',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-PRINT',
            'full_name' => 'Receipt Format Student',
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
                ['label' => 'University of Wolverhampton Fee', 'amount' => '1500'],
            ],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Receipt Format Student')->firstOrFail();
        $library = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'fund')
            ->where('title', 'like', '%Library%')
            ->firstOrFail();
        $university = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('title', 'like', '%Wolverhampton%')
            ->firstOrFail();
        $installment = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->orderBy('id')
            ->firstOrFail();

        $this->post(route('fees.receipts.store'), [
            'student_id' => $student->id,
            'paid_on' => '2026-12-17',
            'method' => 'bank transfer',
            'notes' => 'TXN 884512',
            'pay' => [
                (string) $library->id => '500',
                (string) $university->id => '1500',
                (string) $installment->id => '1000',
            ],
        ])->assertRedirect();

        $payment = FeePayment::query()->where('student_id', $student->id)->firstOrFail();

        $response = $this->get(route('fees.receipts.print', $payment));

        $response->assertOk();
        $response->assertSee('GLOBAL PREMIER COLLEGE', false);
        $response->assertSee('A project of Premier Group of Colleges', false);
        $response->assertSee('ACCOUNTS OFFICE', false);
        $response->assertSee('RECEIPT', false);
        $response->assertSee('Receipt No.:', false);
        $response->assertSee((string) $payment->receipt_no, false);
        $response->assertSee('17/12/2026', false);
        $response->assertSee('AMOUNT', false);
        $response->assertSee('PKR 3,000', false);
        $response->assertSee('RECEIVED FROM', false);
        $response->assertSee('Receipt Format Student', false);
        $response->assertSee('APPLICATION ID / ROLL NO.', false);
        $response->assertSee('DESCRIPTION', false);
        $response->assertSee('Bank', false);
        $response->assertSee('TXN 884512', false);
        $response->assertSee('Pending Installments', false);
        $response->assertSee('PKR 29,000', false);
        $response->assertSee('images/receipt/paid-ribbon.png', false);
        $response->assertSee('Tuition, application, registration and other fees are not refundable or transferable.', false);
        $response->assertSee('global.premiergroup.edu.pk', false);
        $response->assertSee('images/receipt/gplc-crest.png', false);
        $response->assertSee('images/receipt/accounts-office-stamp.png', false);
        $response->assertSee('+92 300 9244199', false);
        $response->assertSee('admissions@premiergroup.edu.pk', false);
        $response->assertSee('size: A4 portrait', false);
        $response->assertSee('height: var(--a4-h)', false);
        $response->assertSee('fitStandaloneReceiptToA4', false);
        $response->assertSee('.receipt-screen-only', false);
        $response->assertSee('.lms-sidebar', false);
        $response->assertSee('min-height: 0 !important', false);
        $response->assertDontSee('images/receipt/wolverhampton.png', false);
        $response->assertDontSee('College Fees', false);

        $show = $this->get(route('fees.receipts.show', $payment));
        $show->assertOk();
        $show->assertSee('receipt-print-embed', false);
        $show->assertSee('receipt-screen-only', false);
        $show->assertSee('onclick="window.print()"', false);
        $show->assertSee('GLOBAL PREMIER COLLEGE', false);
        $show->assertSee('RECEIVED FROM', false);
        $show->assertSee('Receipt Format Student', false);
        $show->assertSee('.lms-top-header', false);
    }
}
