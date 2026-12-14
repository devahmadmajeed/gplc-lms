<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\FeePayment;
use App\Models\FeePaymentAllocation;
use App\Models\Institute;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeeCollectionFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_collection_sheet_filters_to_selected_date(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $instituteId = (int) Institute::query()->value('id');
        $student = Student::query()->where('institute_id', $instituteId)->firstOrFail();

        FeePayment::query()->create([
            'institute_id' => $instituteId,
            'student_id' => $student->id,
            'receipt_no' => 'TEST-DATE-1',
            'amount' => 1000,
            'paid_on' => '2026-01-10',
            'method' => 'cash',
        ]);

        FeePayment::query()->create([
            'institute_id' => $instituteId,
            'student_id' => $student->id,
            'receipt_no' => 'TEST-DATE-2',
            'amount' => 2000,
            'paid_on' => '2026-01-11',
            'method' => 'cash',
        ]);

        $this->actingAs($admin)
            ->get(route('fees.collection', ['date' => '2026-01-10']))
            ->assertOk()
            ->assertSee('TEST-DATE-1', false)
            ->assertDontSee('TEST-DATE-2', false);
    }

    public function test_collection_sheet_defaults_to_today_when_no_date(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $instituteId = (int) Institute::query()->value('id');
        $student = Student::query()->where('institute_id', $instituteId)->firstOrFail();

        FeePayment::query()->create([
            'institute_id' => $instituteId,
            'student_id' => $student->id,
            'receipt_no' => 'TEST-TODAY-1',
            'amount' => 1000,
            'paid_on' => now()->toDateString(),
            'method' => 'cash',
        ]);

        FeePayment::query()->create([
            'institute_id' => $instituteId,
            'student_id' => $student->id,
            'receipt_no' => 'TEST-YESTERDAY-1',
            'amount' => 2000,
            'paid_on' => now()->subDay()->toDateString(),
            'method' => 'cash',
        ]);

        $this->actingAs($admin)
            ->get(route('fees.collection'))
            ->assertOk()
            ->assertSee('TEST-TODAY-1', false)
            ->assertDontSee('TEST-YESTERDAY-1', false);
    }

    public function test_collection_sheet_splits_tuition_and_other_fees(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $instituteId = (int) Institute::query()->value('id');
        $student = Student::query()->where('institute_id', $instituteId)->firstOrFail();

        $tuition = FeeCharge::query()->create([
            'institute_id' => $instituteId,
            'student_id' => $student->id,
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Installment 1',
            'amount' => 3000,
            'paid_amount' => 3000,
            'status' => 'paid',
        ]);
        $fund = FeeCharge::query()->create([
            'institute_id' => $instituteId,
            'student_id' => $student->id,
            'fee_fund_id' => null,
            'source' => 'college_fund',
            'title' => 'College fund',
            'amount' => 500,
            'paid_amount' => 500,
            'status' => 'paid',
        ]);
        $payment = FeePayment::query()->create([
            'institute_id' => $instituteId,
            'student_id' => $student->id,
            'receipt_no' => 'TEST-SPLIT-1',
            'amount' => 3500,
            'paid_on' => '2026-03-01',
            'method' => 'cash',
        ]);
        FeePaymentAllocation::query()->create([
            'payment_id' => $payment->id,
            'charge_id' => $tuition->id,
            'amount' => 3000,
        ]);
        FeePaymentAllocation::query()->create([
            'payment_id' => $payment->id,
            'charge_id' => $fund->id,
            'amount' => 500,
        ]);

        $this->actingAs($admin)
            ->get(route('fees.collection', ['date' => '2026-03-01']))
            ->assertOk()
            ->assertSee('Semester tuition fee', false)
            ->assertSee('University fees', false)
            ->assertDontSee('Other fees', false)
            ->assertSee('Grand total', false)
            ->assertSee('Tuition fee', false)
            ->assertSee('3,000', false)
            ->assertSee('500', false)
            ->assertSee('3,500', false);
    }
}
