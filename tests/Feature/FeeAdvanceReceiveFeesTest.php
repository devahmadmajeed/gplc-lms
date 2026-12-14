<?php

namespace Tests\Feature;

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\FeeFund;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use App\Services\AdvanceSemesterBillingService;
use App\Services\StudentAdvanceEnrollmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeAdvanceReceiveFeesTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_form_lists_next_semesters_for_advance_billing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = $this->admitSemesterOneStudent('ADV-RCV-1', '15000');
        $batchSem2 = LawTestData::batchLlb2SectionA();
        $extra = $this->createFutureSemesters((int) $student->institute_id, 6);

        $response = $this->get(route('fees.receipts.due-form', $student));
        $response->assertOk();
        $response->assertSee('Bill semester', false);
        $response->assertSee($batchSem2->displayLabel(), false);
        foreach ($extra as $batch) {
            $response->assertSee($batch->displayLabel(), false);
        }
    }

    public function test_prepare_advance_posts_tuition_and_funds_on_advance_enrollment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = $this->admitSemesterOneStudent('ADV-RCV-2', '30000');
        $batchSem2 = LawTestData::batchLlb2SectionA();
        $fund = FeeFund::query()->create([
            'institute_id' => (int) $student->institute_id,
            'name' => 'Advance sport fund',
            'default_amount' => 500,
            'is_active' => true,
        ]);

        $this->post(route('fees.receipts.prepare-advance', $student), [
            'billing_batch_id' => $batchSem2->id,
            'post_tuition' => '1',
            'due_on' => '2026-03-01',
            'fund_rows' => [
                ['fee_fund_id' => $fund->id, 'amount' => '750'],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $advance = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $batchSem2->id)
            ->where('status', StudentAdvanceEnrollmentService::STATUS_ADVANCE)
            ->whereNull('left_on')
            ->firstOrFail();

        $tuitionLines = FeeCharge::query()
            ->where('enrollment_id', $advance->id)
            ->where('source', 'semester_installment')
            ->get();
        $this->assertCount(3, $tuitionLines);
        $this->assertSame(30000.0, round((float) $tuitionLines->sum('amount'), 2));

        $fundLine = FeeCharge::query()
            ->where('enrollment_id', $advance->id)
            ->where('fee_fund_id', $fund->id)
            ->firstOrFail();
        $this->assertSame(750.0, (float) $fundLine->amount);

        $due = $this->get(route('fees.receipts.due-form', [
            'student' => $student,
            'billing_batch_id' => $batchSem2->id,
        ]));
        $due->assertOk();
        $due->assertSee('750', false);
        $due->assertSee($batchSem2->displayLabel(), false);

        $ledger = $this->get(route('students.fee-record', $student));
        $ledger->assertOk();
        $ledger->assertSee('advance billing', false);
        $ledger->assertSee('Advance sport fund', false);
    }

    public function test_selecting_next_semester_on_due_form_auto_posts_installments_after_current(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = $this->admitSemesterOneStudent('ADV-RCV-7', '27000');
        $batchSem2 = LawTestData::batchLlb2SectionA();

        $due = $this->get(route('fees.receipts.due-form', [
            'student' => $student,
            'billing_batch_id' => $batchSem2->id,
        ]));
        $due->assertOk();
        $due->assertSee($batchSem2->displayLabel(), false);
        $due->assertDontSee('Choose a future semester', false);
        $due->assertDontSee('Next semester ready', false);

        $advance = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $batchSem2->id)
            ->where('status', StudentAdvanceEnrollmentService::STATUS_ADVANCE)
            ->firstOrFail();

        $this->assertSame(
            3,
            FeeCharge::query()
                ->where('enrollment_id', $advance->id)
                ->where('source', 'semester_installment')
                ->count()
        );
        $this->assertSame('active', (string) $student->fresh()->currentEnrollment?->status);
    }

    public function test_prepare_advance_is_idempotent_for_tuition(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = $this->admitSemesterOneStudent('ADV-RCV-3', '24000');
        $batchSem2 = LawTestData::batchLlb2SectionA();

        $this->post(route('fees.receipts.prepare-advance', $student), [
            'billing_batch_id' => $batchSem2->id,
            'post_tuition' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $advanceId = (int) StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $batchSem2->id)
            ->where('status', StudentAdvanceEnrollmentService::STATUS_ADVANCE)
            ->value('id');

        $before = FeeCharge::query()
            ->where('enrollment_id', $advanceId)
            ->where('source', 'semester_installment')
            ->count();
        $this->assertSame(3, $before);

        $this->post(route('fees.receipts.prepare-advance', $student), [
            'billing_batch_id' => $batchSem2->id,
            'post_tuition' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(
            $before,
            FeeCharge::query()
                ->where('enrollment_id', $advanceId)
                ->where('source', 'semester_installment')
                ->count(),
        );
    }

    public function test_transfer_does_not_regenerate_tuition_when_advance_already_posted(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batchSem1 = LawTestData::batchLlb1SectionA();
        $batchSem2 = LawTestData::batchLlb2SectionA();
        $student = $this->admitSemesterOneStudent('ADV-RCV-4', '30000');

        $this->post(route('fees.receipts.prepare-advance', $student), [
            'billing_batch_id' => $batchSem2->id,
            'post_tuition' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $advance = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $batchSem2->id)
            ->where('status', StudentAdvanceEnrollmentService::STATUS_ADVANCE)
            ->firstOrFail();

        $chargesBefore = FeeCharge::query()->where('enrollment_id', $advance->id)->count();
        $tuitionBefore = FeeCharge::query()
            ->where('enrollment_id', $advance->id)
            ->where('source', 'semester_installment')
            ->get(['amount', 'title', 'meta']);

        $newRoll = 'T-ADV-RCV-'.substr(uniqid('', true), -6);
        $this->post(route('students.transfers.store'), [
            'student_id' => $student->id,
            'from_batch_id' => $batchSem1->id,
            'to_batch_id' => $batchSem2->id,
            'new_roll_no' => $newRoll,
            'effective_on' => '2026-02-01',
            'reason' => 'promote with advance fees already paid/posted',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $promoted = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $batchSem2->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();

        $this->assertSame((int) $advance->id, (int) $promoted->id);
        $this->assertSame(
            $chargesBefore,
            FeeCharge::query()->where('enrollment_id', $promoted->id)->count(),
            'Promotion must not create a second tuition cohort for an advance-billed semester.',
        );
        $this->assertSame(
            3,
            FeeCharge::query()
                ->where('enrollment_id', $promoted->id)
                ->where('source', 'semester_installment')
                ->count(),
        );
        $this->assertEqualsCanonicalizing(
            $tuitionBefore->pluck('amount')->map(fn ($a) => (string) $a)->all(),
            FeeCharge::query()
                ->where('enrollment_id', $promoted->id)
                ->where('source', 'semester_installment')
                ->pluck('amount')
                ->map(fn ($a) => (string) $a)
                ->all(),
        );

        $ledger = $this->get(route('students.fee-record', $student));
        $ledger->assertOk();
        $ledger->assertDontSee('advance billing', false);
        $ledger->assertSee('previous semester', false);
    }

    public function test_service_next_semester_options_prefer_matching_section_and_limit_seven(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = $this->admitSemesterOneStudent('ADV-RCV-5', '12000');
        $this->createFutureSemesters((int) $student->institute_id, 8);

        $options = app(AdvanceSemesterBillingService::class)->nextSemesterOptions($student->fresh());
        $this->assertCount(7, $options);
        $this->assertSame(
            (int) LawTestData::batchLlb2SectionA()->id,
            (int) $options[0]['batch_id'],
        );
    }

    public function test_advance_billing_works_when_future_class_is_not_activated(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = $this->admitSemesterOneStudent('ADV-RCV-6', '18000');
        $future = $this->createFutureSemesters((int) $student->institute_id, 1)[0];
        $future->update(['is_active' => false]);

        $options = app(AdvanceSemesterBillingService::class)->nextSemesterOptions($student->fresh());
        $this->assertTrue(
            collect($options)->contains(fn (array $o): bool => (int) $o['batch_id'] === (int) $future->id),
        );

        $this->post(route('fees.receipts.prepare-advance', $student), [
            'billing_batch_id' => $future->id,
            'post_tuition' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(
            StudentAdvanceEnrollmentService::STATUS_ADVANCE,
            (string) StudentBatchEnrollment::query()
                ->where('student_id', $student->id)
                ->where('batch_id', $future->id)
                ->value('status'),
        );
        $this->assertSame('active', (string) $student->fresh()->currentEnrollment?->status);
        $this->assertNotSame((int) $future->id, (int) $student->fresh()->currentEnrollment?->batch_id);
    }

    private function admitSemesterOneStudent(string $rollNo, string $finalFee): Student
    {
        $batchSem1 = LawTestData::batchLlb1SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batchSem1->id,
            'roll_no' => $rollNo,
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-'.$rollNo,
            'full_name' => 'Advance Receive '.$rollNo,
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => $finalFee,
            'fund_rows' => [],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        return Student::query()->where('full_name', 'Advance Receive '.$rollNo)->firstOrFail();
    }

    /**
     * @return list<Batch>
     */
    private function createFutureSemesters(int $instituteId, int $count): array
    {
        $year = AcademicYear::query()->where('institute_id', $instituteId)->firstOrFail();
        $created = [];
        // Semesters 3.. start after seeded LLB Semester 2 (sort_order 20).
        for ($i = 0; $i < $count; $i++) {
            $semNo = $i + 3;
            $level = AcademicLevel::query()->create([
                'institute_id' => $instituteId,
                'name' => 'LLB Semester '.$semNo,
                'sort_order' => 20 + (($i + 1) * 10),
            ]);
            $created[] = Batch::query()->create([
                'institute_id' => $instituteId,
                'academic_level_id' => $level->id,
                'academic_year_id' => $year->id,
                'semester_term' => 'fall',
                'name' => 'Section A',
                'max_students' => 120,
                'is_active' => true,
            ]);
        }

        return $created;
    }
}
