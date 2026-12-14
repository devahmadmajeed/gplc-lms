<?php

namespace Tests\Feature;

use App\Models\FeePayment;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeVoidReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_void_receipt_page_has_search_only(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $this->get(route('fees.void-receipt'))
            ->assertOk()
            ->assertSee('Receipt number')
            ->assertSee('Search receipt, capture reason, reverse allocations and journal lines.')
            ->assertDontSee('No receipts available.');
    }

    public function test_void_receipt_lookup_by_number(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'VR-1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-VR1',
            'full_name' => 'Void Receipt Student',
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

        $student = Student::query()->where('full_name', 'Void Receipt Student')->firstOrFail();

        FeePayment::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $student->currentEnrollment?->id,
            'receipt_no' => '4521',
            'paid_on' => '2026-06-08',
            'amount' => 5000,
            'method' => 'cash',
            'notes' => null,
        ]);

        $this->getJson(route('fees.void-receipt.lookup', ['q' => '4521']))
            ->assertOk()
            ->assertJsonPath('receipts.0.receipt_no', '4521')
            ->assertJsonPath('receipts.0.student_name', 'Void Receipt Student')
            ->assertJsonPath('receipts.0.voided', false);

        $this->getJson(route('fees.void-receipt.lookup', ['q' => 'abc']))
            ->assertOk()
            ->assertJsonPath('receipts', []);

        $this->get(route('fees.void-receipt', ['receipt_no' => '4521']))
            ->assertOk()
            ->assertSee("receiptNo: '4521'", false);
    }
}
