<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\FeePayment;
use App\Models\FeePaymentAllocation;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FlushFeeReceiptsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_flush_reverts_charge_paid_and_removes_receipts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb2SectionA();
        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => 'FL-1',
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-FL-1',
            'full_name' => 'Flush Receipt Student',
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

        $student = Student::query()->where('full_name', 'Flush Receipt Student')->firstOrFail();
        $charges = FeeCharge::query()->where('student_id', $student->id)->orderBy('id')->get();
        $fundCharge = $charges->first(fn ($c) => $c->source === 'fund');
        $instCharge = $charges->first(fn ($c) => $c->source === 'semester_installment');
        $this->assertNotNull($fundCharge);
        $this->assertNotNull($instCharge);

        $this->post(route('fees.receipts.store'), [
            'student_id' => $student->id,
            'paid_on' => '2025-10-15',
            'method' => 'bank',
            'notes' => 'Flush test',
            'gbp_rate_pkr' => '360',
            'pay' => [
                (string) $fundCharge->id => '50',
                (string) $instCharge->id => '100',
            ],
        ])->assertRedirect();

        $this->assertGreaterThan(0, FeePayment::query()->count());
        $fundBefore = (float) $fundCharge->fresh()->paid_amount;
        $this->assertGreaterThan(0, $fundBefore);

        $exit = Artisan::call('lms:flush-receipts', [
            '--force' => true,
            '--no-interaction' => true,
        ]);
        $this->assertSame(0, $exit);

        $this->assertSame(0, FeePayment::query()->count());
        $this->assertSame(0.0, (float) $fundCharge->fresh()->paid_amount);
        $this->assertSame(0, FeeLedgerEntry::query()->where('reference_type', 'fee_payment')->count());
    }

    public function test_flush_voided_receipt_does_not_double_subtract_charge(): void
    {
        $this->seed(DatabaseSeeder::class);

        $batch = LawTestData::batchLlb2SectionA();
        $student = Student::query()->create([
            'institute_id' => $batch->institute_id,
            'user_id' => null,
            'admission_no' => 'ADM-FL-V',
            'full_name' => 'Voided Receipt Student',
            'father_name' => 'Father',
            'email' => null,
            'gender' => 'unspecified',
            'student_mobile' => null,
            'parent_mobile' => null,
            'is_active' => true,
        ]);

        $charge = FeeCharge::query()->create([
            'institute_id' => $batch->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => null,
            'batch_id' => $batch->id,
            'fee_package_id' => null,
            'fee_fund_id' => null,
            'source' => 'manual',
            'title' => 'Test line',
            'due_on' => null,
            'amount' => '200.00',
            'paid_amount' => '0',
            'status' => 'open',
            'meta' => null,
        ]);

        $payment = FeePayment::query()->create([
            'institute_id' => $batch->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => null,
            'receipt_no' => 'FL-V-00001',
            'paid_on' => '2025-10-01',
            'amount' => '50.00',
            'method' => 'cash',
            'notes' => null,
            'voided_at' => now(),
            'void_reason' => 'Test void',
        ]);
        FeePaymentAllocation::query()->create([
            'payment_id' => $payment->id,
            'charge_id' => $charge->id,
            'amount' => '50.00',
        ]);

        $exit = Artisan::call('lms:flush-receipts', [
            '--institute' => (string) $batch->institute_id,
            '--force' => true,
            '--no-interaction' => true,
        ]);
        $this->assertSame(0, $exit);

        $this->assertNull(FeePayment::query()->find($payment->id));
        $this->assertSame(0.0, (float) $charge->fresh()->paid_amount);
    }
}
