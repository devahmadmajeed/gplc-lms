<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\FeeFund;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use App\Services\StudentAdvanceEnrollmentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeAdvanceBillingTransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_transfer_merges_advance_billing_charges_without_duplicating_enrollment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batchSem1 = LawTestData::batchLlb1SectionA();
        $batchSem2 = LawTestData::batchLlb2SectionA();

        $this->post(route('students.store'), [
            'batch_id' => $batchSem1->id,
            'roll_no' => 'ADV-T1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-ADV1',
            'full_name' => 'Advance Transfer Student',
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

        $student = Student::query()->where('full_name', 'Advance Transfer Student')->firstOrFail();

        $fundId = FeeFund::query()
            ->where('institute_id', $student->institute_id)
            ->where('is_active', true)
            ->value('id');
        $this->assertNotNull($fundId);

        $this->post(route('fees.funds.store'), [
            'target_type' => 'student',
            'student_id' => $student->id,
            'billing_batch_id' => $batchSem2->id,
            'fee_fund_id' => $fundId,
            'amount' => '99.00',
            'due_on' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $advance = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $batchSem2->id)
            ->where('status', StudentAdvanceEnrollmentService::STATUS_ADVANCE)
            ->whereNull('left_on')
            ->firstOrFail();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $batchSem2->id,
            'student_id' => $student->id,
            'tuition_total' => '6000',
            'discount_amount' => '0',
            'as_semester_installments' => '1',
            'installment_1' => '',
            'installment_2' => '',
            'installment_3' => '',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $chargesOnAdvanceBefore = FeeCharge::query()->where('enrollment_id', $advance->id)->count();
        $this->assertGreaterThan(0, $chargesOnAdvanceBefore);

        $fromEnrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $batchSem1->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->firstOrFail();
        $chargesOnSem1Before = FeeCharge::query()->where('enrollment_id', $fromEnrollment->id)->count();
        $this->assertGreaterThan(0, $chargesOnSem1Before);

        $newRoll = 'T-ADV-'.substr(uniqid('', true), -8);

        $this->post(route('students.transfers.store'), [
            'student_id' => $student->id,
            'from_batch_id' => $batchSem1->id,
            'to_batch_id' => $batchSem2->id,
            'new_roll_no' => $newRoll,
            'effective_on' => '2026-02-01',
            'reason' => 'test advance merge',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('transferred', (string) $fromEnrollment->fresh()->status);

        $activeSem2 = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $batchSem2->id)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->get();
        $this->assertCount(1, $activeSem2);

        $toId = (int) $activeSem2->first()->id;
        $this->assertSame((int) $advance->id, $toId);
        $this->assertSame($newRoll, (string) $activeSem2->first()->roll_no);

        $this->assertSame(
            $chargesOnAdvanceBefore,
            FeeCharge::query()->where('enrollment_id', $toId)->count(),
            'Semester 2 advance billing stays on the promoted enrollment; semester 1 ledger is not merged.'
        );
        $this->assertSame(
            $chargesOnSem1Before,
            FeeCharge::query()->where('enrollment_id', $fromEnrollment->id)->count(),
            'Semester 1 charges remain on the transferred enrollment.'
        );
    }
}
