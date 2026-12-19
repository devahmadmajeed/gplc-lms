<?php

use App\Models\Enquiry;
use App\Models\Institute;
use App\Models\User;
use App\Support\AdmissionOfferLetter;
use App\Support\AdmissionOfferLetterPdf;
use App\Support\OfferLetterLogo;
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

test('settings page offers an offer letter GPLC icon upload', function () {
    $admin = User::query()->firstOrFail();

    $this->actingAs($admin)
        ->get(route('settings.index'))
        ->assertOk()
        ->assertSee('Offer letter GPLC icon', false)
        ->assertSee('Shown on the offer letter preview and PDF', false)
        ->assertSee('images/offer-letter/logo.png', false);
});

test('admin can upload and replace the offer letter GPLC icon', function () {
    $admin = User::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_logo' => UploadedFile::fake()->image('gplc-one.png', 80, 80),
        ])
        ->assertRedirect(route('settings.index'));

    $firstPath = Institute::query()->firstOrFail()->brand_offer_letter_logo_path;
    expect($firstPath)->not->toBeNull();
    Storage::disk('public')->assertExists(StoredPublicPath::diskRelative($firstPath));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_logo' => UploadedFile::fake()->image('gplc-two.png', 90, 90),
        ])
        ->assertRedirect(route('settings.index'));

    $secondPath = Institute::query()->firstOrFail()->brand_offer_letter_logo_path;
    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('public')->assertMissing(StoredPublicPath::diskRelative($firstPath));
    Storage::disk('public')->assertExists(StoredPublicPath::diskRelative($secondPath));
});

test('admin can remove the offer letter GPLC icon and fall back to the default crest', function () {
    $admin = User::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_logo' => UploadedFile::fake()->image('gplc-remove.png', 80, 80),
        ])
        ->assertRedirect(route('settings.index'));

    $storedPath = Institute::query()->firstOrFail()->brand_offer_letter_logo_path;
    expect($storedPath)->not->toBeNull();

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'remove_offer_letter_logo' => '1',
        ])
        ->assertRedirect(route('settings.index'));

    $institute = Institute::query()->firstOrFail();
    expect($institute->brand_offer_letter_logo_path)->toBeNull()
        ->and(OfferLetterLogo::publicUrl($institute))->toContain('images/offer-letter/logo.png');
    Storage::disk('public')->assertMissing(StoredPublicPath::diskRelative($storedPath));
});

test('offer letter preview uses the uploaded GPLC icon', function () {
    $admin = User::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_logo' => UploadedFile::fake()->image('gplc-preview.png', 80, 80),
        ])
        ->assertRedirect(route('settings.index'));

    $institute = Institute::query()->firstOrFail();
    $logoUrl = OfferLetterLogo::publicUrl($institute);
    expect($logoUrl)->toContain('offer-letter-logo')
        ->and($logoUrl)->toContain('gplc-preview.png');

    $enquiry = enquiryForOfferLetterLogo();

    $this->actingAs($admin)
        ->post(route('enquiries.offer-letter', $enquiry), offerLetterLogoPayload())
        ->assertOk()
        ->assertSee($logoUrl, false)
        ->assertDontSee('images/offer-letter/logo.png', false);
});

test('offer letter pdf embeds the uploaded GPLC icon', function () {
    $admin = User::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_logo' => UploadedFile::fake()->image('gplc-pdf.png', 80, 80),
        ])
        ->assertRedirect(route('settings.index'));

    $institute = Institute::query()->firstOrFail();
    $enquiry = enquiryForOfferLetterLogo();
    $letter = AdmissionOfferLetter::forEnquiry($enquiry, offerLetterLogoPayload(), $admin);
    $html = app(AdmissionOfferLetterPdf::class)->html($letter, true, true, true);
    $embedded = OfferLetterLogo::src(true, $institute);

    expect($embedded)->toStartWith('data:image/')
        ->and($html)->toContain($embedded)
        ->and($html)->not->toContain('images/offer-letter/logo.png');
});

test('repair migration restores the offer letter logo column when it is missing', function () {
    Schema::table('institutes', function (Blueprint $table) {
        $table->dropColumn('brand_offer_letter_logo_path');
    });

    expect(Schema::hasColumn('institutes', 'brand_offer_letter_logo_path'))->toBeFalse();

    $migration = require database_path('migrations/2026_12_19_202909_ensure_offer_letter_logo_column_on_institutes_table.php');
    $migration->up();

    expect(Schema::hasColumn('institutes', 'brand_offer_letter_logo_path'))->toBeTrue();
});

test('saving the offer letter GPLC icon fails clearly when the database column is missing', function () {
    $admin = User::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    Schema::table('institutes', function (Blueprint $table) {
        $table->dropColumn('brand_offer_letter_logo_path');
    });

    $this->actingAs($admin)
        ->from(route('settings.index'))
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_logo' => UploadedFile::fake()->image('gplc-missing-column.png', 80, 80),
        ])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHasErrors('offer_letter_logo');
});

test('offer letter keeps the default GPLC crest when no icon is uploaded', function () {
    $admin = User::query()->firstOrFail();
    $enquiry = enquiryForOfferLetterLogo();

    $this->actingAs($admin)
        ->post(route('enquiries.offer-letter', $enquiry), offerLetterLogoPayload())
        ->assertOk()
        ->assertSee('images/offer-letter/logo.png', false);
});

function enquiryForOfferLetterLogo(): Enquiry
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
function offerLetterLogoPayload(array $overrides = []): array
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
