<?php

use App\Mail\AdmissionOfferLetterMail;
use App\Models\Enquiry;
use App\Models\Institute;
use App\Models\User;
use App\Support\AdmissionOfferLetter;
use App\Support\OfferLetterEmailBackground;
use App\Support\StoredPublicPath;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('public');
});

test('settings page offers an offer letter email background upload', function () {
    $admin = User::query()->firstOrFail();

    $this->actingAs($admin)
        ->get(route('settings.index'))
        ->assertOk()
        ->assertSee('Offer letter email background', false)
        ->assertSee('Shown faintly behind the offer letter email', false);
});

test('admin can upload and replace the offer letter email background', function () {
    $admin = User::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_email_background' => fadedBackgroundUpload('campus-one.png', 40, 20, 20),
        ])
        ->assertRedirect(route('settings.index'));

    $firstPath = Institute::query()->firstOrFail()->brand_offer_letter_email_background_path;
    expect($firstPath)->not->toBeNull();
    Storage::disk('public')->assertExists(StoredPublicPath::diskRelative($firstPath));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_email_background' => fadedBackgroundUpload('campus-two.png', 20, 40, 80),
        ])
        ->assertRedirect(route('settings.index'));

    $secondPath = Institute::query()->firstOrFail()->brand_offer_letter_email_background_path;
    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('public')->assertMissing(StoredPublicPath::diskRelative($firstPath));
    Storage::disk('public')->assertExists(StoredPublicPath::diskRelative($secondPath));
});

test('offer letter email uses a low opacity background image', function () {
    $admin = User::query()->firstOrFail();
    $institute = Institute::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'offer_letter_email_background' => fadedBackgroundUpload('email-bg.png', 180, 20, 20),
        ])
        ->assertRedirect(route('settings.index'));

    $institute->refresh();
    $backgroundUrl = OfferLetterEmailBackground::publicUrl($institute);
    expect($backgroundUrl)->toContain('faded-');

    $fadedRelative = StoredPublicPath::diskRelative(
        OfferLetterEmailBackground::fadedStoredPath($institute)
    );
    Storage::disk('public')->assertExists($fadedRelative);

    $faded = imagecreatefromstring(Storage::disk('public')->get($fadedRelative));
    expect($faded)->not->toBeFalse();
    $rgb = imagecolorsforindex($faded, imagecolorat($faded, 10, 10));
    imagedestroy($faded);
    expect($rgb['red'])->toBeGreaterThan(220)
        ->and($rgb['green'])->toBeGreaterThan(220)
        ->and($rgb['blue'])->toBeGreaterThan(220);

    $enquiry = Enquiry::query()->create([
        'institute_id' => $institute->id,
        'child_name' => 'Abdur Rehman',
        'father_name' => 'Muhammad Amin',
        'date_of_birth' => '2001-07-21',
        'email' => 'abdur@example.com',
        'mobile' => '03001234567',
        'status' => Enquiry::STATUS_NEW,
    ]);

    $letter = AdmissionOfferLetter::forEnquiry($enquiry->load('institute'), [
        'applicant_id' => '11',
        'salutation' => 'Mr',
        'cnic' => '35202-6601926-9',
        'offered_on' => '2026-12-08',
        'payment_due_on' => '2026-12-15',
        'programme' => AdmissionOfferLetter::PROGRAMME_LAW,
    ], $admin);

    $html = (new AdmissionOfferLetterMail($letter, '%PDF-fake', 'offer-letter-11.pdf'))->render();

    expect($html)->toContain($backgroundUrl)
        ->and($html)->toContain('background-image:url(')
        ->and($html)->toContain('Offer of Admission')
        ->and($html)->toContain('Abdur Rehman');
});

test('offer letter email falls back to the landing background when no email image is set', function () {
    $institute = Institute::query()->firstOrFail();
    $relative = 'institute-branding/landing/campus.png';
    Storage::disk('public')->put($relative, fadedBackgroundBytes(30, 90, 40));
    $institute->update([
        'brand_landing_background_path' => StoredPublicPath::forDatabase($relative),
        'brand_offer_letter_email_background_path' => null,
    ]);

    $backgroundUrl = OfferLetterEmailBackground::publicUrl($institute->fresh());

    expect($backgroundUrl)->toContain('faded-')
        ->and(OfferLetterEmailBackground::sourceStoredPath($institute->fresh()))
        ->toBe(StoredPublicPath::forDatabase($relative));
});

function fadedBackgroundUpload(string $name, int $red, int $green, int $blue): UploadedFile
{
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.$name;
    file_put_contents($path, fadedBackgroundBytes($red, $green, $blue));

    return new UploadedFile($path, $name, 'image/png', null, true);
}

function fadedBackgroundBytes(int $red, int $green, int $blue): string
{
    $image = imagecreatetruecolor(80, 50);
    $color = imagecolorallocate($image, $red, $green, $blue);
    imagefilledrectangle($image, 0, 0, 79, 49, $color);

    ob_start();
    imagepng($image);
    $bytes = (string) ob_get_clean();
    imagedestroy($image);

    return $bytes;
}
