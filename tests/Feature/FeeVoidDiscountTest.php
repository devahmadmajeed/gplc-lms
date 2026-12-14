<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeVoidDiscountTest extends TestCase
{
    use RefreshDatabase;

    public function test_void_discount_restores_tuition_amounts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'VD-1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-VD1',
            'full_name' => 'Void Discount Student',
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

        $student = Student::query()->where('full_name', 'Void Discount Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '12000',
            'discount_amount' => '2000',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $this->post(route('fees.update.store'), [
            'academic_year_id' => $batch->academic_year_id,
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'discount_mode' => 'amount',
            'discount_value' => '1000',
            'reason' => 'Merit discount',
        ])->assertRedirect();

        $entry = FeeLedgerEntry::query()
            ->where('student_id', $student->id)
            ->where('entry_type', 'discount_adjustment')
            ->firstOrFail();

        $this->get(route('students.fee-record.print', $student))
            ->assertOk()
            ->assertSee('12,000')
            ->assertSee('3,000')
            ->assertSee('9,000')
            ->assertSee('Package details')
            ->assertSee('Concession');

        $this->get(route('fees.void-discount'))
            ->assertOk()
            ->assertSee('Void Discount Student')
            ->assertSee('Merit discount');

        $this->post(route('fees.void-discount.store'), [
            'ledger_entry_id' => $entry->id,
            'reason' => 'Entered in error',
        ])->assertRedirect();

        // Simulate legacy corrupted admission snapshot from the old discount flow.
        $student->update([
            'admission_tuition_total' => 0,
            'admission_concession_amount' => 0,
            'admission_final_fee' => 0,
        ]);

        $this->get(route('students.fee-record.print', $student))
            ->assertOk()
            ->assertSee('12,000')
            ->assertSee('2,000')
            ->assertSee('10,000')
            ->assertSee('Package details')
            ->assertSee('Concession')
            ->assertSee('—');

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->where(function ($q): void {
                $q->whereNull('meta->admission_seed')
                    ->orWhere('meta->admission_seed', false);
            })
            ->orderBy('id')
            ->get();

        $this->assertSame('3333.00', (string) $charges[0]->amount);
        $this->assertSame('3333.00', (string) $charges[1]->amount);
        $this->assertSame('3334.00', (string) $charges[2]->amount);

        $entry->refresh();
        $this->assertNotEmpty($entry->meta['voided_at'] ?? null);

        $this->assertDatabaseHas('fee_ledger_entries', [
            'student_id' => $student->id,
            'entry_type' => 'discount_void',
        ]);
    }

    public function test_discount_and_void_work_without_reason(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'VD-3',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-VD3',
            'full_name' => 'No Reason Student',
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

        $student = Student::query()->where('full_name', 'No Reason Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '9000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $this->post(route('fees.update.store'), [
            'academic_year_id' => $batch->academic_year_id,
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'discount_mode' => 'amount',
            'discount_value' => '500',
        ])->assertRedirect();

        $entry = FeeLedgerEntry::query()
            ->where('student_id', $student->id)
            ->where('entry_type', 'discount_adjustment')
            ->firstOrFail();

        $this->assertNull($entry->meta['reason'] ?? null);

        $this->post(route('fees.void-discount.store'), [
            'ledger_entry_id' => $entry->id,
        ])->assertRedirect();

        $entry->refresh();
        $this->assertNull($entry->meta['void_reason'] ?? null);
    }

    public function test_void_discount_cannot_be_applied_twice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'VD-2',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-VD2',
            'full_name' => 'Double Void Student',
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

        $student = Student::query()->where('full_name', 'Double Void Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '9000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $this->post(route('fees.update.store'), [
            'academic_year_id' => $batch->academic_year_id,
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'discount_mode' => 'amount',
            'discount_value' => '500',
            'reason' => 'Test',
        ])->assertRedirect();

        $entry = FeeLedgerEntry::query()
            ->where('student_id', $student->id)
            ->where('entry_type', 'discount_adjustment')
            ->firstOrFail();

        $this->post(route('fees.void-discount.store'), [
            'ledger_entry_id' => $entry->id,
            'reason' => 'First void',
        ])->assertRedirect();

        $this->post(route('fees.void-discount.store'), [
            'ledger_entry_id' => $entry->id,
            'reason' => 'Second void',
        ])->assertSessionHasErrors('ledger_entry_id');
    }

    public function test_void_discount_lists_and_reverses_revised_semester_discount(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'VD-RD',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-VDRD',
            'full_name' => 'Revise Void Student',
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

        $student = Student::query()->where('full_name', 'Revise Void Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '12000',
            'discount_amount' => '2400',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $this->post(route('fees.revise-discount.store'), [
            'academic_year_id' => $batch->academic_year_id,
            'batch_ids' => [$batch->id],
            'student_id' => $student->id,
            'discount_mode' => 'percentage',
            'discount_value' => '10',
            'reason' => 'Reduced concession',
        ])->assertRedirect();

        $entry = FeeLedgerEntry::query()
            ->where('student_id', $student->id)
            ->where('entry_type', 'discount_revision')
            ->firstOrFail();

        $this->get(route('fees.void-discount'))
            ->assertOk()
            ->assertSee('Revise Void Student')
            ->assertSee('Reduced concession')
            ->assertSee('Revised');

        $this->post(route('fees.void-discount.store'), [
            'ledger_entry_id' => $entry->id,
            'reason' => 'Undo revision',
        ])->assertRedirect();

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->where(function ($q): void {
                $q->whereNull('meta->admission_seed')
                    ->orWhere('meta->admission_seed', false);
            })
            ->orderBy('id')
            ->get();

        $this->assertSame('3200.00', (string) $charges[0]->amount);
        $this->assertSame('3200.00', (string) $charges[1]->amount);
        $this->assertSame('3200.00', (string) $charges[2]->amount);

        $entry->refresh();
        $this->assertNotEmpty($entry->meta['voided_at'] ?? null);

        $this->assertDatabaseHas('fee_ledger_entries', [
            'student_id' => $student->id,
            'entry_type' => 'discount_void',
        ]);
    }
}
