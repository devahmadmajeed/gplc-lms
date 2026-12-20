<?php

use App\Models\Enquiry;
use App\Models\Institute;
use App\Models\User;
use App\Support\AdmissionOfferLetter;
use App\Support\AdmissionOfferLetterPdf;
use App\Support\OfferLetterSignature;
use App\Support\StoredPublicPath;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('public');
});

test('settings page offers an offer letter signature upload', function () {
    $admin = User::query()->firstOrFail();

    $this->actingAs($admin)
        ->get(route('settings.index'))
        ->assertOk()
        ->assertSee('Offer letter signature', false)
        ->assertSee('Shown on the offer letter preview and PDF', false)
        ->assertSee('images/offer-letter/signature.png', false);
});

test('admin can upload and replace the offer letter signature', function () {
    $admin = User::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_signature' => UploadedFile::fake()->image('sign-one.png', 240, 80),
        ])
        ->assertRedirect(route('settings.index'));

    $firstPath = Institute::query()->firstOrFail()->brand_offer_letter_signature_path;
    expect($firstPath)->not->toBeNull();
    Storage::disk('public')->assertExists(StoredPublicPath::diskRelative($firstPath));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_signature' => UploadedFile::fake()->image('sign-two.png', 260, 90),
        ])
        ->assertRedirect(route('settings.index'));

    $secondPath = Institute::query()->firstOrFail()->brand_offer_letter_signature_path;
    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('public')->assertMissing(StoredPublicPath::diskRelative($firstPath));
    Storage::disk('public')->assertExists(StoredPublicPath::diskRelative($secondPath));
});

test('admin can remove the offer letter signature and fall back to the default image', function () {
    $admin = User::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_signature' => UploadedFile::fake()->image('sign-remove.png', 240, 80),
        ])
        ->assertRedirect(route('settings.index'));

    $storedPath = Institute::query()->firstOrFail()->brand_offer_letter_signature_path;
    expect($storedPath)->not->toBeNull();

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'remove_offer_letter_signature' => '1',
        ])
        ->assertRedirect(route('settings.index'));

    $institute = Institute::query()->firstOrFail();
    expect($institute->brand_offer_letter_signature_path)->toBeNull()
        ->and(OfferLetterSignature::publicUrl($institute))->toContain('images/offer-letter/signature.png');
    Storage::disk('public')->assertMissing(StoredPublicPath::diskRelative($storedPath));
});

test('offer letter preview uses the uploaded signature', function () {
    $admin = User::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_signature' => UploadedFile::fake()->image('sign-preview.png', 240, 80),
        ])
        ->assertRedirect(route('settings.index'));

    $institute = Institute::query()->firstOrFail();
    $signatureUrl = OfferLetterSignature::publicUrl($institute);
    expect($signatureUrl)->toContain('offer-letter-signature')
        ->and($signatureUrl)->toContain('sign-preview.png');

    $enquiry = enquiryForOfferLetterSignature();

    $this->actingAs($admin)
        ->post(route('enquiries.offer-letter', $enquiry), offerLetterSignaturePayload())
        ->assertOk()
        ->assertSee($signatureUrl, false)
        ->assertDontSee('images/offer-letter/signature.png', false);
});

test('offer letter pdf embeds the uploaded signature', function () {
    $admin = User::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_signature' => UploadedFile::fake()->image('sign-pdf.png', 240, 80),
        ])
        ->assertRedirect(route('settings.index'));

    $institute = Institute::query()->firstOrFail();
    $enquiry = enquiryForOfferLetterSignature();
    $letter = AdmissionOfferLetter::forEnquiry($enquiry, offerLetterSignaturePayload(), $admin);
    $html = app(AdmissionOfferLetterPdf::class)->html($letter, true, true, true);
    $embedded = OfferLetterSignature::src(true, $institute);

    expect($embedded)->toStartWith('data:image/')
        ->and($html)->toContain($embedded)
        ->and($html)->not->toContain('images/offer-letter/signature.png');
});

test('saving the offer letter signature fails clearly when the database column is missing', function () {
    $admin = User::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    Schema::table('institutes', function (Blueprint $table) {
        $table->dropColumn('brand_offer_letter_signature_path');
    });

    $this->actingAs($admin)
        ->from(route('settings.index'))
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_signature' => UploadedFile::fake()->image('sign-missing-column.png', 240, 80),
        ])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHasErrors('offer_letter_signature');
});

test('offer letter keeps the default signature when none is uploaded', function () {
    $admin = User::query()->firstOrFail();
    $enquiry = enquiryForOfferLetterSignature();

    $this->actingAs($admin)
        ->post(route('enquiries.offer-letter', $enquiry), offerLetterSignaturePayload())
        ->assertOk()
        ->assertSee('images/offer-letter/signature.png', false);
});

function enquiryForOfferLetterSignature(): Enquiry
{
    return Enquiry::query()->create([
        'institute_id' => Institute::query()->value('id'),
        'child_name' => 'Abdur Rehman',
        'father_name' => 'Muhammad Amin',
        'date_of_birth' => '2001-07-21',
        'email' => 'abdur@example.com',
        'mobile' => '03001234567',
        'status' => Enquiry::STATUS_NEW,
    ]);
}

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function offerLetterSignaturePayload(array $overrides = []): array
{
    return array_merge([
        'applicant_id' => '11',
        'salutation' => 'Mr',
        'cnic' => '35202-6601926-9',
        'offered_on' => '2026-12-08',
        'payment_due_on' => '2026-12-15',
        'programme' => AdmissionOfferLetter::PROGRAMME_LAW,
    ], $overrides);
}
