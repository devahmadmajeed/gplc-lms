<?php

use App\Models\Enquiry;
use App\Models\Institute;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('new enquiries receive application numbers starting from 1000260011 without dashes', function () {
    $admin = User::query()->firstOrFail();

    $this->actingAs($admin)
        ->post(route('enquiries.store'), [
            'child_name' => 'First Applicant',
            'father_name' => 'First Father',
        ])
        ->assertRedirect(route('enquiries.index'));

    $this->actingAs($admin)
        ->post(route('enquiries.store'), [
            'child_name' => 'Second Applicant',
            'father_name' => 'Second Father',
        ])
        ->assertRedirect(route('enquiries.index'));

    expect(Enquiry::query()->where('child_name', 'First Applicant')->value('application_number'))->toBe('1000260011')
        ->and(Enquiry::query()->where('child_name', 'Second Applicant')->value('application_number'))->toBe('1000260012');

    $this->actingAs($admin)
        ->get(route('enquiries.index'))
        ->assertOk()
        ->assertSee('App. no.', false)
        ->assertSee('1000260011', false)
        ->assertSee('1000260012', false);
});

test('admin can set the application number start in institute settings', function () {
    $admin = User::query()->firstOrFail();
    $timezone = array_key_first(config('lms.timezones', ['Asia/Karachi' => 'Pakistan']));

    $this->actingAs($admin)
        ->get(route('settings.index'))
        ->assertOk()
        ->assertSee('Application number starts from', false)
        ->assertSee('1000260011', false);

    $this->actingAs($admin)
        ->put(route('settings.update'), [
            'app_timezone' => $timezone,
            'application_number_start' => 25,
        ])
        ->assertRedirect(route('settings.index'));

    expect(Institute::query()->firstOrFail()->application_number_start)->toBe(25);

    $this->actingAs($admin)
        ->post(route('enquiries.store'), [
            'child_name' => 'Settings Applicant',
        ])
        ->assertRedirect(route('enquiries.index'));

    expect(Enquiry::query()->where('child_name', 'Settings Applicant')->value('application_number'))->toBe('25');
});

test('raising the start number skips unused values and never reuses assigned numbers', function () {
    $admin = User::query()->firstOrFail();
    $institute = Institute::query()->firstOrFail();

    Enquiry::query()->create([
        'institute_id' => $institute->id,
        'child_name' => 'Existing Applicant',
        'status' => Enquiry::STATUS_NEW,
    ]);

    $institute->update(['application_number_start' => 1000260040]);

    $enquiry = Enquiry::query()->create([
        'institute_id' => $institute->id,
        'child_name' => 'Later Applicant',
        'status' => Enquiry::STATUS_NEW,
    ]);

    expect(Enquiry::query()->where('child_name', 'Existing Applicant')->value('application_number'))->toBe('1000260011')
        ->and($enquiry->application_number)->toBe('1000260040');
});
