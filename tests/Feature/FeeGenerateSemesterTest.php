<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\FeePayment;
use App\Models\FeePaymentAllocation;
use App\Models\Student;
use App\Models\User;
use App\Support\MoneyAmount;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeGenerateSemesterTest extends TestCase
{
    use RefreshDatabase;

    /** Semester tuition lines posted from fee generate (exclude admission wizard seed). */
    private static function scopeGeneratedSemesterInstallments($query)
    {
        return $query->where(function ($q): void {
            $q->whereNull('meta->admission_seed')
                ->orWhere('meta->admission_seed', false);
        });
    }

    public function test_generate_splits_three_installments_with_exact_total_cents(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'GEN-1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-GEN',
            'full_name' => 'Fee Generate Student',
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

        $student = Student::query()->where('full_name', 'Fee Generate Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '10000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
            'due_on' => null,
        ])->assertRedirect();

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->tap(fn ($q) => self::scopeGeneratedSemesterInstallments($q))
            ->orderBy('id')
            ->get();

        $this->assertCount(3, $charges);
        $this->assertStringStartsWith('Semester tuition', (string) $charges[0]->title);
        $sumCents = 0;
        foreach ($charges as $c) {
            $sumCents += MoneyAmount::parseToCents((string) $c->amount) ?? 0;
        }
        $this->assertSame(1_000_000, $sumCents);
        $this->assertSame('3333.00', (string) $charges[0]->amount);
        $this->assertSame('3333.00', (string) $charges[1]->amount);
        $this->assertSame('3334.00', (string) $charges[2]->amount);
    }

    public function test_generate_accepts_comma_separated_tuition(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'GEN-2',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-GEN2',
            'full_name' => 'Comma Fee Student',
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

        $student = Student::query()->where('full_name', 'Comma Fee Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '10,000.00',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $sumCents = (int) FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->tap(fn ($q) => self::scopeGeneratedSemesterInstallments($q))
            ->get()
            ->sum(fn (FeeCharge $c) => MoneyAmount::parseToCents((string) $c->amount) ?? 0);

        $this->assertSame(1_000_000, $sumCents);
    }

    public function test_generate_discount_and_custom_installments_must_match_final(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'GEN-3',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-GEN3',
            'full_name' => 'Discount Inst Student',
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

        $student = Student::query()->where('full_name', 'Discount Inst Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '10000',
            'discount_amount' => '1000',
            'as_semester_installments' => '1',
            'installment_1' => '2000',
            'installment_2' => '4000',
            'installment_3' => '2000',
        ])->assertSessionHasErrors('installment_1');

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '10000',
            'discount_amount' => '1000',
            'as_semester_installments' => '1',
            'installment_1' => '3000',
            'installment_2' => '3000',
            'installment_3' => '3000',
        ])->assertRedirect();

        $sumCents = (int) FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->tap(fn ($q) => self::scopeGeneratedSemesterInstallments($q))
            ->get()
            ->sum(fn (FeeCharge $c) => MoneyAmount::parseToCents((string) $c->amount) ?? 0);

        $this->assertSame(900_000, $sumCents);
    }

    public function test_generate_full_discount_posts_no_tuition_when_installments_checked(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'GEN-4',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-GEN4',
            'full_name' => 'Full Waiver Student',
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

        $student = Student::query()->where('full_name', 'Full Waiver Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '5000',
            'discount_amount' => '5000',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame(
            0,
            FeeCharge::query()
                ->where('student_id', $student->id)
                ->where('source', 'semester_installment')
                ->tap(fn ($q) => self::scopeGeneratedSemesterInstallments($q))
                ->count()
        );
    }

    public function test_generate_full_discount_posts_no_lump_charge_when_single_line(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'GEN-5',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-GEN5',
            'full_name' => 'Full Waiver Lump Student',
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

        $student = Student::query()->where('full_name', 'Full Waiver Lump Student')->firstOrFail();

        $chargesBefore = FeeCharge::query()->where('student_id', $student->id)->count();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '4000',
            'discount_amount' => '4000',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame($chargesBefore, FeeCharge::query()->where('student_id', $student->id)->count());
    }

    public function test_generate_rerun_replaces_prior_unpaid_installments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'GEN-6',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-GEN6',
            'full_name' => 'Rerun Replace Student',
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

        $student = Student::query()->where('full_name', 'Rerun Replace Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '10000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '12000',
            'discount_amount' => '1000',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->tap(fn ($q) => self::scopeGeneratedSemesterInstallments($q))
            ->orderBy('id')
            ->get();

        $this->assertCount(3, $charges);
        $this->assertSame('3666.00', (string) $charges[0]->amount);
        $this->assertSame('3667.00', (string) $charges[1]->amount);
        $this->assertSame('3667.00', (string) $charges[2]->amount);
        $this->assertSame(1_100_000, (int) ($charges[0]->meta['semester_fee_final_cents'] ?? 0));
    }

    public function test_generate_student_prefill_returns_existing_fee_values(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'GEN-7',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-GEN7',
            'full_name' => 'Prefill Student',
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

        $student = Student::query()->where('full_name', 'Prefill Student')->firstOrFail();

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

        $this->getJson(route('fees.generate.student-prefill', [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
        ]))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'tuition_total' => '12,000.00',
                'discount_amount' => '2,000.00',
                'as_semester_installments' => true,
                'installment_1' => '3,333.00',
                'installment_2' => '3,333.00',
                'installment_3' => '3,334.00',
            ]);
    }

    public function test_generate_rerun_allowed_when_only_voided_receipt_allocations_exist(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'GEN-8',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-GEN8',
            'full_name' => 'Voided Receipt Student',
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

        $student = Student::query()->where('full_name', 'Voided Receipt Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '10000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $charge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->tap(fn ($q) => self::scopeGeneratedSemesterInstallments($q))
            ->orderBy('id')
            ->firstOrFail();

        $payment = FeePayment::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $charge->enrollment_id,
            'receipt_no' => '9999',
            'paid_on' => now()->toDateString(),
            'amount' => 1000,
            'method' => 'cash',
            'notes' => null,
            'voided_at' => now(),
            'void_reason' => 'test void',
        ]);
        FeePaymentAllocation::query()->create([
            'payment_id' => $payment->id,
            'charge_id' => $charge->id,
            'amount' => 1000,
        ]);

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '12000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('source', 'semester_installment')
            ->tap(fn ($q) => self::scopeGeneratedSemesterInstallments($q))
            ->orderBy('id')
            ->get();
        $this->assertCount(3, $charges);
        $this->assertSame('4000.00', (string) $charges[0]->amount);
        $this->assertSame('4000.00', (string) $charges[1]->amount);
        $this->assertSame('4000.00', (string) $charges[2]->amount);
    }

    public function test_generate_triple_zero_clears_semester_installments_while_final_fee_positive(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'GEN-9',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-GEN9',
            'full_name' => 'Triple Zero Student',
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

        $student = Student::query()->where('full_name', 'Triple Zero Student')->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '10000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect();

        $this->assertSame(
            3,
            FeeCharge::query()
                ->where('student_id', $student->id)
                ->where('source', 'semester_installment')
                ->tap(fn ($q) => self::scopeGeneratedSemesterInstallments($q))
                ->count()
        );

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '10000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '0',
            'installment_2' => '0',
            'installment_3' => '0',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame(
            0,
            FeeCharge::query()
                ->where('student_id', $student->id)
                ->where('source', 'semester_installment')
                ->tap(fn ($q) => self::scopeGeneratedSemesterInstallments($q))
                ->count()
        );
    }

    public function test_generate_student_search_marks_posted_tuition_and_allows_name_search_without_section(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'GEN-10',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-GEN10',
            'full_name' => 'Search Posted Student',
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

        $student = Student::query()->where('full_name', 'Search Posted Student')->firstOrFail();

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

        $this->getJson(route('fees.generate.students', ['q' => 'Search Posted']))
            ->assertOk()
            ->assertJsonFragment([
                'student_id' => $student->id,
                'batch_id' => $batch->id,
                'has_semester_tuition' => true,
            ]);
    }

    public function test_generate_rejects_lump_post_when_student_already_has_installments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'GEN-11',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-GEN11',
            'full_name' => 'No Duplicate Lump Student',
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

        $student = Student::query()->where('full_name', 'No Duplicate Lump Student')->firstOrFail();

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

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batch->id,
            'student_id' => $student->id,
            'tuition_total' => '9000',
            'discount_amount' => '0',
            'as_semester_installments' => '0',
        ])->assertSessionHasErrors('student_id');
    }
}
