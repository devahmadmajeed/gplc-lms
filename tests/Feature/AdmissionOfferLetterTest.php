<?php

use App\Models\Enquiry;
use App\Models\Institute;
use App\Models\User;
use App\Support\AdmissionOfferLetter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('enquiries index offers an offer letter action', function () {
    $admin = User::query()->firstOrFail();
    $enquiry = enquiryForOfferLetter();

    $this->actingAs($admin)
        ->get(route('enquiries.index'))
        ->assertOk()
        ->assertSee('Offer letter', false)
        ->assertSee($enquiry->child_name, false);
});

test('guest cannot generate an offer letter', function () {
    $enquiry = enquiryForOfferLetter();

    $this->post(route('enquiries.offer-letter', $enquiry), offerLetterPayload())
        ->assertRedirect(route('login'));
});

test('admin generates a three-page offer letter from enquiry details and popup fields', function (string $programme, string $heading) {
    $admin = User::query()->firstOrFail();
    $enquiry = enquiryForOfferLetter();

    $response = $this->actingAs($admin)
        ->post(route('enquiries.offer-letter', $enquiry), offerLetterPayload(['programme' => $programme]))
        ->assertOk()
        ->assertSee('100026002', false)
        ->assertSee('Abdur Rehman S/O Muhammad Amin', false)
        ->assertSee('21/07/2001', false)
        ->assertSee('35202-6601926-9', false)
        ->assertSee('December 08, 2026')
        ->assertSee('Dear Mr. Abdur Rehman,')
        ->assertSee('15<sup>th</sup> of December 2026', false)
        ->assertSee($admin->name, false)
        ->assertSee('abdur@example.com', false)
        ->assertSee('03001234567', false)
        ->assertSee('Premier Group of Colleges', false)
        ->assertSee('Knowledge Avenue, G Magnolia Park', false)
        ->assertSeeInOrder([
            '<section class="a4">', 'images/offer-letter/logo.png', $heading, 'Tuition Fees', 'Page 1 of 3',
            '<section class="a4">', 'Global Premier College | Offer of Admission', 'How to Pay',
            'Conditions of Your Offer', 'images/offer-letter/signature.png', 'Page 2 of 3',
            '<section class="a4">', 'Global Premier College | Offer of Admission', 'OFFER ACCEPTANCE FORM',
            'Section A: Student Details', 'Section B: Payment Details', 'Section C: Declaration',
            'For Office Use Only', 'Page 3 of 3',
        ], false);

    $html = $response->getContent();
    expect(substr_count($html, '<section class="a4">'))->toBe(3)
        ->and(substr_count($html, 'images/offer-letter/logo.png'))->toBe(1)
        ->and(substr_count($html, 'authorised officer of the College'))->toBe(3)
        ->and(substr_count($html, 'OFFER ACCEPTANCE FORM'))->toBe(1);
})->with([
    'business top-up' => [AdmissionOfferLetter::PROGRAMME_BUSINESS, 'BA (HONS) BUSINESS MANAGEMENT (TOP-UP)'],
    'law' => [AdmissionOfferLetter::PROGRAMME_LAW, 'LLB (HONS) LAW'],
]);

test('last date of payment is required', function () {
    $admin = User::query()->firstOrFail();
    $enquiry = enquiryForOfferLetter();

    $this->actingAs($admin)
        ->from(route('enquiries.index'))
        ->post(route('enquiries.offer-letter', $enquiry), offerLetterPayload(['payment_due_on' => '']))
        ->assertRedirect(route('enquiries.index'))
        ->assertSessionHasErrors('payment_due_on');
});

function enquiryForOfferLetter(): Enquiry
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
function offerLetterPayload(array $overrides = []): array
{
    return array_merge([
        'applicant_id' => '100026002',
        'salutation' => 'Mr',
        'cnic' => '35202-6601926-9',
        'offered_on' => '2026-12-08',
        'payment_due_on' => '2026-12-15',
        'programme' => AdmissionOfferLetter::PROGRAMME_LAW,
    ], $overrides);
}
