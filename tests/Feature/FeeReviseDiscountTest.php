<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use App\Support\MoneyAmount;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeReviseDiscountTest extends TestCase
{
    use RefreshDatabase;

    public function test_revise_discount_reduces_concession_and_increases_installments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'RD-1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-RD1',
            'full_name' => 'Revise Discount Student',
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

        $student = Student::query()->where('full_name', 'Revise Discount Student')->firstOrFail();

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

        $this->get(route('fees.revise-discount'))
            ->assertOk()
            ->assertSee('Revise discount');

        $this->getJson(route('fees.revise-discount.student-prefill', [
            'student_id' => $student->id,
            'batch_id' => $batch->id,
        ]))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'gross_display' => '12,000',
                'discount_display' => '2,400',
                'final_display' => '9,600',
                'concession_pct' => 20.0,
            ]);

        $this->post(route('fees.revise-discount.store'), [
            'academic_year_id' => $batch->academic_year_id,
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'discount_mode' => 'percentage',
            'discount_value' => '10',
            'reason' => 'Reduced concession in 2nd semester',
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

        $this->assertSame('3600.00', (string) $charges[0]->amount);
        $this->assertSame('3600.00', (string) $charges[1]->amount);
        $this->assertSame('3600.00', (string) $charges[2]->amount);
        $this->assertSame(120_000, (int) ($charges[0]->meta['semester_fee_discount_cents'] ?? 0));
        $this->assertSame(1_080_000, (int) ($charges[0]->meta['semester_fee_final_cents'] ?? 0));

        $this->assertDatabaseHas('fee_ledger_entries', [
            'student_id' => $student->id,
            'entry_type' => 'discount_revision',
        ]);

        $entry = FeeLedgerEntry::query()
            ->where('student_id', $student->id)
            ->where('entry_type', 'discount_revision')
            ->firstOrFail();
        $this->assertSame(120_000, (int) ($entry->meta['new_discount_cents'] ?? 0));

        $this->get(route('students.fee-record.print', $student))
            ->assertOk()
            ->assertSee('Package details')
            ->assertSee('12,000')
            ->assertSee('1,200 (10%)')
            ->assertSee('10,800');
    }

    public function test_revise_discount_prefill_lists_semesters_for_student(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'RD-2',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-RD2',
            'full_name' => 'Semester List Student',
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

        $student = Student::query()->where('full_name', 'Semester List Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '9000',
            'discount_amount' => '900',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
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
        $this->assertCount(3, $charges);
        $charges[0]->update(['paid_amount' => $charges[0]->amount, 'status' => 'paid']);

        $this->getJson(route('fees.revise-discount.student-prefill', [
            'student_id' => $student->id,
        ]))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonCount(1, 'semesters')
            ->assertJsonPath('semesters.0.gross_display', '9,000')
            ->assertJsonPath('semesters.0.paid_total_display', '2,700');
    }

    public function test_revise_discount_applies_to_prior_and_current_semester_together(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $this->actingAs($user);

        $fromBatch = LawTestData::batchLlb1SectionA();
        $sem2Template = LawTestData::batchLlb2SectionA();
        $toBatch = Batch::query()->create([
            'institute_id' => $fromBatch->institute_id,
            'academic_level_id' => $sem2Template->academic_level_id,
            'academic_year_id' => $sem2Template->academic_year_id,
            'name' => 'Revise multi target '.uniqid(),
            'is_active' => true,
        ]);

        $this->post(route('students.store'), [
            'batch_id' => $fromBatch->id,
            'roll_no' => 'RD-MULTI',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-RDMULTI',
            'full_name' => 'Multi Semester Revise Student',
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '85000',
            'fund_rows' => [],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Multi Semester Revise Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $fromBatch->id,
            'student_id' => $student->id,
            'tuition_total' => '85000',
            'discount_amount' => '53333',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $this->post(route('students.bulk-semester-transfer.store'), [
            'from_batch_id' => $fromBatch->id,
            'to_batch_id' => $toBatch->id,
            'effective_on' => '2026-02-01',
            'preserve_roll_numbers' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $fromEnrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $fromBatch->id)
            ->where('status', 'transferred')
            ->firstOrFail();

        StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $fromBatch->id,
            'roll_no' => 'ADV-'.$student->id,
            'enrolled_on' => now()->toDateString(),
            'status' => 'advance',
        ]);

        $this->post(route('fees.generate.store'), [
            'batch_id' => $toBatch->id,
            'student_id' => $student->id,
            'tuition_total' => '85000',
            'discount_amount' => '25000',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $prefill = $this->getJson(route('fees.revise-discount.student-prefill', [
            'student_id' => $student->id,
        ]))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonCount(2, 'semesters')
            ->json();

        $semesters = collect($prefill['semesters'] ?? []);
        $fromSemester = $semesters->firstWhere('batch_id', $fromBatch->id);
        $toSemester = $semesters->firstWhere('batch_id', $toBatch->id);
        $this->assertNotNull($fromSemester);
        $this->assertNotNull($toSemester);

        $this->post(route('fees.revise-discount.store'), [
            'student_id' => $student->id,
            'batch_ids' => [$fromBatch->id, $toBatch->id],
            'enrollment_ids' => [
                (string) $fromBatch->id => (int) $fromSemester['enrollment_id'],
                (string) $toBatch->id => (int) $toSemester['enrollment_id'],
            ],
            'discount_mode' => 'percentage',
            'discount_value' => '29',
            'reason' => 'Align both semesters',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(
            2,
            FeeLedgerEntry::query()
                ->where('student_id', $student->id)
                ->where('entry_type', 'discount_revision')
                ->count()
        );

        $expectedDiscountCents = 2_465_000;
        $expectedFinalCents = 8_500_000 - $expectedDiscountCents;

        foreach ([$fromEnrollment->id, (int) $student->fresh()->currentEnrollment?->id] as $enrollmentId) {
            $charges = FeeCharge::query()
                ->where('student_id', $student->id)
                ->where('enrollment_id', $enrollmentId)
                ->where('source', 'semester_installment')
                ->where(function ($q): void {
                    $q->whereNull('meta->admission_seed')
                        ->orWhere('meta->admission_seed', false);
                })
                ->orderBy('id')
                ->get();

            $this->assertGreaterThan(0, $charges->count(), 'Expected tuition charges on enrollment '.$enrollmentId);
            $this->assertSame($expectedDiscountCents, (int) ($charges->first()->meta['semester_fee_discount_cents'] ?? 0));
            $this->assertSame($expectedFinalCents, (int) ($charges->first()->meta['semester_fee_final_cents'] ?? 0));
            $this->assertEqualsWithDelta(
                $expectedFinalCents / 100,
                (float) $charges->sum('amount'),
                1.0,
                'Installment amounts should sum to the revised final fee.'
            );
        }

        $this->get(route('students.fee-record.print', $student))
            ->assertOk()
            ->assertSee('Package details')
            ->assertSee('(29%)', false);
    }

    public function test_revise_discount_package_shows_list_concession_after_installment_paid(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb1SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'RD-PAID',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-RDPAID',
            'full_name' => 'Paid Installment Revise Student',
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '85000',
            'fund_rows' => [],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Paid Installment Revise Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '85000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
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
        $this->assertCount(3, $charges);
        $charges[0]->update(['paid_amount' => $charges[0]->amount, 'status' => 'paid']);

        $this->post(route('fees.revise-discount.store'), [
            'student_id' => $student->id,
            'batch_ids' => [$batch->id],
            'discount_mode' => 'percentage',
            'discount_value' => '50',
            'reason' => 'Set 50% on list fee',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $charges = $charges->fresh();
        foreach ($charges as $charge) {
            $this->assertSame(4_250_000, (int) ($charge->meta['semester_fee_discount_cents'] ?? 0));
            $this->assertSame(4_250_000, (int) ($charge->meta['semester_fee_final_cents'] ?? 0));
        }

        $this->get(route('students.fee-record.print', $student))
            ->assertOk()
            ->assertSee('Package details')
            ->assertSee('42,500 (50%)', false);
    }

    public function test_revise_discount_amount_mode_stores_exact_whole_rupees(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb1SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'RD-AMT',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-RDAMT',
            'full_name' => 'Amount Discount Student',
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '85000',
            'fund_rows' => [],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->where('full_name', 'Amount Discount Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '85000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $this->post(route('fees.revise-discount.store'), [
            'student_id' => $student->id,
            'batch_ids' => [$batch->id],
            'discount_mode' => 'amount',
            'discount_value' => '23750',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->where(function ($q): void {
                $q->whereNull('meta->admission_seed')
                    ->orWhere('meta->admission_seed', false);
            })
            ->orderBy('id')
            ->get();

        $this->assertCount(3, $charges);

        $installmentCents = $charges->map(fn (FeeCharge $c) => MoneyAmount::parseToCents($c->amount))->all();
        $this->assertSame(6_125_000, array_sum($installmentCents));
        $this->assertSame([2_041_600, 2_041_700, 2_041_700], $installmentCents);

        $charge = $charges->first();
        $this->assertSame(2_375_000, (int) ($charge->meta['semester_fee_discount_cents'] ?? 0));

        $this->get(route('students.fee-record.print', $student))
            ->assertOk()
            ->assertSee('23,750 (28%)', false);
    }
}
