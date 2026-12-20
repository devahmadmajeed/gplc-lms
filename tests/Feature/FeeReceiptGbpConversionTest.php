<?php

use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\User;
use App\Support\MoneyAmount;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->actingAs(User::query()->firstOrFail());
});

function admitStudentWithGbpMainFee(string $roll, string $name): Student
{
    $batch = LawTestData::batchLlb2SectionA();

    test()->post(route('students.store'), [
        'batch_id' => $batch->id,
        'roll_no' => $roll,
        'enrolled_on' => '2025-09-01',
        'admission_no' => 'ADM-'.$roll,
        'full_name' => $name,
        'father_name' => 'Father',
        'gender' => 'male',
        'date_of_birth' => null,
        'cnic' => null,
        'email' => null,
        'student_mobile' => null,
        'parent_mobile' => null,
        'address' => null,
        'reference_note' => null,
        'final_fee_preview' => '3000',
        'fund_rows' => [
            ['label' => 'Library fund', 'amount' => '500'],
        ],
        'prev_education' => [],
        'admission_confirm' => '1',
    ])->assertRedirect();

    return Student::query()->where('full_name', $name)->firstOrFail();
}

test('student registration stores main fees in gbp and secondary funds in pkr', function () {
    $student = admitStudentWithGbpMainFee('GBP-REG', 'GBP Register Student');

    $tuition = FeeCharge::query()
        ->where('student_id', $student->id)
        ->where('source', 'semester_installment')
        ->get();
    $library = FeeCharge::query()
        ->where('student_id', $student->id)
        ->where('title', 'like', '%Library%')
        ->firstOrFail();

    expect($tuition)->not->toBeEmpty()
        ->and($tuition->every(fn (FeeCharge $charge): bool => $charge->currency === 'gbp'))->toBeTrue()
        ->and($library->currency)->toBe('pkr');

    $this->get(route('students.create'))
        ->assertOk()
        ->assertSee('Semester fee (GBP)', false)
        ->assertSee('Secondary funds (PKR)', false);
});

test('receipt generating screen shows gbp pkr and a pounds rate field', function () {
    $student = admitStudentWithGbpMainFee('GBP-UI', 'GBP Receipt Student');
    $installment = FeeCharge::query()
        ->where('student_id', $student->id)
        ->where('source', 'semester_installment')
        ->orderBy('id')
        ->firstOrFail();

    $response = $this->get(route('fees.receipts', ['student_id' => $student->id]));

    $response->assertOk();
    $response->assertSee('GBP '.MoneyAmount::formatMoneyDisplay($installment->amount), false);
    $response->assertSee('PKR 500', false);
    $response->assertSee('Pounds rate in PKR', false);
    $response->assertSee('name="gbp_rate_pkr"', false);
    $response->assertSee('Library fund', false);
    $response->assertSee('data-currency="gbp"', false);
    $response->assertSee('data-currency="pkr"', false);
});

test('receive fees popup shows gbp pkr and a pounds rate field', function () {
    $student = admitStudentWithGbpMainFee('GBP-MODAL', 'GBP Modal Student');

    $response = $this->get(route('fees.receipts.due-form', $student));

    $response->assertOk();
    $response->assertSee('PKR 500', false);
    $response->assertSee('Pounds rate in PKR', false);
    $response->assertSee('name="gbp_rate_pkr"', false);
    $response->assertSee('data-currency="gbp"', false);
    $response->assertSee('data-currency="pkr"', false);
});

test('paying a main gbp fee requires the pounds rate and stores converted pkr', function () {
    $student = admitStudentWithGbpMainFee('GBP-PAY', 'GBP Pay Student');
    $installment = FeeCharge::query()
        ->where('student_id', $student->id)
        ->where('source', 'semester_installment')
        ->orderBy('id')
        ->firstOrFail();
    $library = FeeCharge::query()
        ->where('student_id', $student->id)
        ->where('title', 'like', '%Library%')
        ->firstOrFail();
    $gbpPay = (int) round((float) $installment->amount);

    $this->from(route('fees.receipts', ['student_id' => $student->id]))
        ->post(route('fees.receipts.store'), [
            'student_id' => $student->id,
            'paid_on' => '2026-12-20',
            'method' => 'cash',
            'pay' => [
                (string) $installment->id => (string) $gbpPay,
                (string) $library->id => '500',
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('gbp_rate_pkr');

    $this->post(route('fees.receipts.store'), [
        'student_id' => $student->id,
        'paid_on' => '2026-12-20',
        'method' => 'cash',
        'gbp_rate_pkr' => '360',
        'pay' => [
            (string) $installment->id => (string) $gbpPay,
            (string) $library->id => '500',
        ],
    ])->assertRedirect();

    $installment->refresh();
    $library->refresh();
    expect((float) $installment->paid_amount)->toBe((float) $gbpPay)
        ->and((float) $library->paid_amount)->toBe(500.0);

    $payment = FeePayment::query()->where('student_id', $student->id)->firstOrFail();
    $expectedPkr = ($gbpPay * 360) + 500;
    expect((float) $payment->amount)->toBe((float) $expectedPkr)
        ->and((float) $payment->gbp_amount)->toBe((float) $gbpPay)
        ->and((float) $payment->gbp_rate_pkr)->toBe(360.0)
        ->and((float) $payment->gbp_pkr_amount)->toBe((float) ($gbpPay * 360));

    $conversion = FeeLedgerEntry::query()
        ->where('reference_type', 'fee_payment')
        ->where('reference_id', $payment->id)
        ->where('entry_type', 'gbp_conversion')
        ->firstOrFail();
    expect((float) $conversion->debit)->toBe((float) (($gbpPay * 360) - $gbpPay));

    $print = $this->get(route('fees.receipts.print', $payment));
    $remainingGbp = 3000 - $gbpPay;
    $print->assertOk();
    $print->assertSee('PKR '.MoneyAmount::formatMoneyDisplay($expectedPkr), false);
    $print->assertSee('1 GBP = 360 PKR', false);
    $print->assertSee('GBP '.MoneyAmount::formatMoneyDisplay($remainingGbp), false);
    $print->assertDontSee('GBP '.MoneyAmount::formatMoneyDisplay($remainingGbp).' / PKR '.MoneyAmount::formatMoneyDisplay($remainingGbp * 360), false);
});

test('pkr only receipt lines require the pounds rate and print both currencies', function () {
    $student = admitStudentWithGbpMainFee('GBP-PKR', 'GBP Skip Student');
    $library = FeeCharge::query()
        ->where('student_id', $student->id)
        ->where('title', 'like', '%Library%')
        ->firstOrFail();

    $this->from(route('fees.receipts', ['student_id' => $student->id]))
        ->post(route('fees.receipts.store'), [
            'student_id' => $student->id,
            'paid_on' => '2026-12-20',
            'method' => 'cash',
            'pay' => [
                (string) $library->id => '500',
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('gbp_rate_pkr');

    $this->post(route('fees.receipts.store'), [
        'student_id' => $student->id,
        'paid_on' => '2026-12-20',
        'method' => 'cash',
        'gbp_rate_pkr' => '360',
        'pay' => [
            (string) $library->id => '500',
        ],
    ])->assertRedirect();

    $payment = FeePayment::query()->where('student_id', $student->id)->firstOrFail();
    expect((float) $payment->amount)->toBe(500.0)
        ->and($payment->gbp_amount)->toBeNull()
        ->and((float) $payment->gbp_rate_pkr)->toBe(360.0);

    $this->get(route('fees.receipts.print', $payment))
        ->assertOk()
        ->assertSee('GBP 1.39', false)
        ->assertSee('PKR 500', false)
        ->assertSee('1 GBP = 360 PKR', false);
});
