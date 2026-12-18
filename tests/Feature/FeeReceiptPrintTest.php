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
        $response->assertSee('GLOBAL', false);
        $response->assertSee('PREMIER COLLEGE', false);
        $response->assertSee('A project of Premier Group of Colleges', false);
        $response->assertSee('Fee Receipt', false);
        $response->assertSee('Received from', false);
        $response->assertSee('Receipt Format Student', false);
        $response->assertSee('Student ID', false);
        $response->assertSee('Programme', false);
        $response->assertSee('Receipt No.', false);
        $response->assertSee((string) $payment->receipt_no, false);
        $response->assertSee('17 December 2026', false);
        $response->assertSee('College Fees', false);
        $response->assertSee('Amount Due (PKR)', false);
        $response->assertSee('Amount Paid (PKR)', false);
        $response->assertSee('Outstanding (PKR)', false);
        $response->assertSee('University of Wolverhampton Fee', false);
        $response->assertSee('Payment method:', false);
        $response->assertSee('Bank Transfer', false);
        $response->assertSee('Reference:', false);
        $response->assertSee('TXN 884512', false);
        $response->assertSee('Thank you for your payment. Please keep this receipt for your records.', false);
        $response->assertSee('Accounts Office', false);
        $response->assertSee('International degrees, offered in Pakistan', false);
        $response->assertSee('Knowledge Avenue, G Magnolia Park, G.T. Road, Gujranwala, Pakistan', false);
        $response->assertSee('images/receipt/gplc-crest.png', false);
        $response->assertSee('images/receipt/wolverhampton.png', false);
        $response->assertSee('+92 300 9244199', false);
        $response->assertSee('admissions@premiergroup.edu.pk', false);
        $response->assertSee('Outstanding balance of PKR 9,000', false);
        $response->assertSee('size: A4 portrait', false);
        $response->assertSee('height: var(--a4-h)', false);
        $response->assertSee('fitStandaloneReceiptToA4', false);
    }
}
