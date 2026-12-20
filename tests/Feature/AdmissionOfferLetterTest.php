<?php

use App\Mail\AdmissionOfferLetterMail;
use App\Models\Enquiry;
use App\Models\Institute;
use App\Models\User;
use App\Support\AdmissionOfferLetter;
use App\Support\AdmissionOfferLetterPdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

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
        ->assertSee('Offer letter preview', false)
        ->assertSee('offer-letter-preview-frame', false)
        ->assertSee('height: 70vh', false)
        ->assertSee('min-height: 70vh', false)
        ->assertSee('Download', false)
        ->assertSee('Email', false)
        ->assertSee($enquiry->child_name, false)
        ->assertSee($enquiry->application_number, false);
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
        ->assertSee($enquiry->application_number, false)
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
        ->assertSee('class="letterhead"', false)
        ->assertSee('Knowledge Avenue, G Magnolia Park', false)
        ->assertSee('Yours sincerely,', false)
        ->assertSee('class="sincerely"', false)
        ->assertSee('.sign .sincerely { margin-bottom: 10px; }', false)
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

test('admin can preview a generated offer letter as json', function () {
    $admin = User::query()->firstOrFail();
    $enquiry = enquiryForOfferLetter();

    $this->actingAs($admin)
        ->postJson(route('enquiries.offer-letter', $enquiry), offerLetterPayload())
        ->assertOk()
        ->assertJsonPath('email', 'abdur@example.com')
        ->assertJsonPath('filename', 'offer-letter-1000260011.pdf')
        ->assertJsonPath('applicant_name', 'Abdur Rehman')
        ->assertSee('OFFER ACCEPTANCE FORM', false)
        ->assertDontSee('Back to enquiries', false);
});

test('admin can download a generated offer letter pdf', function () {
    $admin = User::query()->firstOrFail();
    $enquiry = enquiryForOfferLetter();

    $response = $this->actingAs($admin)
        ->post(route('enquiries.offer-letter.download', $enquiry), offerLetterPayload());

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->headers->get('content-disposition'))->toContain('offer-letter-1000260011.pdf')
        ->and(substr((string) $response->getContent(), 0, 4))->toBe('%PDF');
});

test('dompdf fallback keeps offer letter pages inside a4 margins', function () {
    $enquiry = enquiryForOfferLetter();
    $letter = AdmissionOfferLetter::forEnquiry($enquiry, offerLetterPayload(), User::query()->firstOrFail());
    $html = app(AdmissionOfferLetterPdf::class)->html($letter, true, true, true);

    expect($html)
        ->toContain('class="dompdf"')
        ->toContain('width: 170mm')
        ->toContain('margin: 0 20mm')
        ->toContain('December 08, 2026')
        ->toContain('www.global.premiergroup.edu.pk');

    $pdf = Pdf::loadHTML($html)
        ->setPaper('a4', 'portrait')
        ->setOption('isRemoteEnabled', false)
        ->setOption('dpi', 96)
        ->output();

    preg_match_all('/\/Type\s*\/Page(?![s\w])/', $pdf, $pages);

    expect(substr($pdf, 0, 4))->toBe('%PDF')
        ->and($pages[0])->toHaveCount(3);
});

test('admin can email a generated offer letter to the applicant', function () {
    Mail::fake();

    $admin = User::query()->firstOrFail();
    $enquiry = enquiryForOfferLetter();

    $this->actingAs($admin)
        ->postJson(route('enquiries.offer-letter.email', $enquiry), offerLetterPayload())
        ->assertOk()
        ->assertJsonPath('email', 'abdur@example.com')
        ->assertJsonPath('message', 'Offer letter emailed to abdur@example.com.');

    Mail::assertSent(AdmissionOfferLetterMail::class, function (AdmissionOfferLetterMail $mail) use ($enquiry): bool {
        return $mail->hasTo($enquiry->email)
            && $mail->filename === 'offer-letter-1000260011.pdf'
            && str_starts_with($mail->pdfBytes, '%PDF')
            && $mail->letter['applicantName'] === 'Abdur Rehman';
    });
});

test('offer letter email requires an applicant email address', function () {
    Mail::fake();

    $admin = User::query()->firstOrFail();
    $enquiry = enquiryForOfferLetter();
    $enquiry->update(['email' => null]);

    $this->actingAs($admin)
        ->postJson(route('enquiries.offer-letter.email', $enquiry), offerLetterPayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    Mail::assertNothingSent();
});

test('guest cannot download or email an offer letter', function () {
    $enquiry = enquiryForOfferLetter();

    $this->post(route('enquiries.offer-letter.download', $enquiry), offerLetterPayload())
        ->assertRedirect(route('login'));

    $this->post(route('enquiries.offer-letter.email', $enquiry), offerLetterPayload())
        ->assertRedirect(route('login'));
});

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
        'applicant_id' => '11',
        'salutation' => 'Mr',
        'cnic' => '35202-6601926-9',
        'offered_on' => '2026-12-08',
        'payment_due_on' => '2026-12-15',
        'programme' => AdmissionOfferLetter::PROGRAMME_LAW,
    ], $overrides);
}
