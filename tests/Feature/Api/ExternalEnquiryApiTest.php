<?php

use App\Models\Enquiry;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    config(['lms.enquiry_api_key' => 'test-enquiry-api-key']);
});

test('missing api key returns unauthorized', function () {
    $this->postJson('/api/v1/enquiries', validEnquiryPayload())
        ->assertUnauthorized()
        ->assertJson(['message' => 'Unauthorized.']);
});

test('wrong api key returns unauthorized', function () {
    $this->withHeader('X-Api-Key', 'wrong-key')
        ->postJson('/api/v1/enquiries', validEnquiryPayload())
        ->assertUnauthorized()
        ->assertJson(['message' => 'Unauthorized.']);
});

test('valid payload creates enquiry', function () {
    $response = $this->withHeader('X-Api-Key', 'test-enquiry-api-key')
        ->postJson('/api/v1/enquiries', validEnquiryPayload())
        ->assertCreated()
        ->assertJsonPath('message', 'Enquiry created.');

    $enquiryId = $response->json('id');
    expect($enquiryId)->toBeInt();

    $enquiry = Enquiry::query()->findOrFail($enquiryId);

    expect($enquiry->child_name)->toBe('Ali Khan')
        ->and($enquiry->application_number)->toBe('1000260011')
        ->and($enquiry->father_name)->toBe('Ahmed Khan')
        ->and($enquiry->date_of_birth?->toDateString())->toBe('2005-03-15')
        ->and($enquiry->email)->toBe('ali@example.com')
        ->and($enquiry->mobile)->toBe('03001234567')
        ->and($enquiry->status)->toBe(Enquiry::STATUS_NEW)
        ->and($enquiry->notes)->toBe('Submitted via college website admission form');
});

test('invalid payload returns validation errors', function () {
    $this->withHeader('X-Api-Key', 'test-enquiry-api-key')
        ->postJson('/api/v1/enquiries', [
            'name' => '',
            'father_name' => '',
            'date_of_birth' => 'not-a-date',
            'email' => 'not-an-email',
            'phone' => '',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'father_name', 'date_of_birth', 'email', 'phone']);
});

/**
 * @return array<string, string>
 */
function validEnquiryPayload(): array
{
    return [
        'name' => 'Ali Khan',
        'father_name' => 'Ahmed Khan',
        'date_of_birth' => '2005-03-15',
        'email' => 'ali@example.com',
        'phone' => '03001234567',
    ];
}
