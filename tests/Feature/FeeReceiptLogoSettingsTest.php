<?php

use App\Models\FeeCharge;
use App\Models\FeePayment;
use App\Models\Institute;
use App\Models\Student;
use App\Models\User;
use App\Support\InstituteBranding;
use App\Support\StoredPublicPath;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\LawTestData;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('public');
    $this->actingAs(User::query()->firstOrFail());
});

test('settings page offers a fee receipt logo upload', function () {
    $this->get(route('settings.index'))
        ->assertOk()
        ->assertSee('Fee receipt logos')
        ->assertSee('Shown on the fee receipt preview and print', false)
        ->assertSee('name="receipt_logo"', false)
        ->assertSee('images/receipt/gplc-crest.png', false);
});

test('admin can upload and replace the fee receipt logo', function () {
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->put(route('settings.update'), [
        'app_timezone' => $timezone,
        'receipt_logo' => UploadedFile::fake()->image('receipt-one.png', 80, 80),
    ])->assertRedirect(route('settings.index'));

    $firstPath = Institute::query()->firstOrFail()->brand_receipt_logo_path;
    expect($firstPath)->not->toBeNull();
    Storage::disk('public')->assertExists(StoredPublicPath::diskRelative($firstPath));

    $this->put(route('settings.update'), [
        'app_timezone' => $timezone,
        'receipt_logo' => UploadedFile::fake()->image('receipt-two.png', 90, 90),
    ])->assertRedirect(route('settings.index'));

    $secondPath = Institute::query()->firstOrFail()->brand_receipt_logo_path;
    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('public')->assertMissing(StoredPublicPath::diskRelative($firstPath));
    Storage::disk('public')->assertExists(StoredPublicPath::diskRelative($secondPath));
});

test('admin can remove the fee receipt logo and fall back to the default crest', function () {
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->put(route('settings.update'), [
        'app_timezone' => $timezone,
        'receipt_logo' => UploadedFile::fake()->image('receipt-remove.png', 80, 80),
    ])->assertRedirect(route('settings.index'));

    $storedPath = Institute::query()->firstOrFail()->brand_receipt_logo_path;
    expect($storedPath)->not->toBeNull();

    $this->put(route('settings.update'), [
        'app_timezone' => $timezone,
        'remove_receipt_logo' => '1',
    ])->assertRedirect(route('settings.index'));

    $institute = Institute::query()->firstOrFail();
    expect($institute->brand_receipt_logo_path)->toBeNull()
        ->and(InstituteBranding::collegeReceiptPrintLogoAssetUrl())->toContain('images/receipt/gplc-crest.png');
    Storage::disk('public')->assertMissing(StoredPublicPath::diskRelative($storedPath));
});

test('printed receipt uses the uploaded institute settings logo', function () {
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->put(route('settings.update'), [
        'app_timezone' => $timezone,
        'receipt_logo' => UploadedFile::fake()->image('receipt-print.png', 80, 80),
    ])->assertRedirect(route('settings.index'));

    $logoUrl = InstituteBranding::collegeReceiptPrintLogoAssetUrl();
    expect($logoUrl)->toContain('institute-branding')
        ->and($logoUrl)->toContain('receipt-print.png');

    $payment = paidReceiptForLogoSettings('RCP-LOGO', 'Receipt Logo Student');

    $this->get(route('fees.receipts.print', $payment))
        ->assertOk()
        ->assertSee($logoUrl, false)
        ->assertDontSee('images/receipt/gplc-crest.png', false);

    $this->get(route('fees.receipts.show', $payment))
        ->assertOk()
        ->assertSee($logoUrl, false)
        ->assertDontSee('images/receipt/gplc-crest.png', false);
});

function paidReceiptForLogoSettings(string $roll, string $name): FeePayment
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

    $student = Student::query()->where('full_name', $name)->firstOrFail();
    $installment = FeeCharge::query()
        ->where('student_id', $student->id)
        ->where('source', 'semester_installment')
        ->orderBy('id')
        ->firstOrFail();

    test()->post(route('fees.receipts.store'), [
        'student_id' => $student->id,
        'paid_on' => '2026-12-17',
        'method' => 'cash',
        'gbp_rate_pkr' => '360',
        'pay' => [
            (string) $installment->id => (string) $installment->amount,
        ],
    ])->assertRedirect();

    return FeePayment::query()->where('student_id', $student->id)->firstOrFail();
}
