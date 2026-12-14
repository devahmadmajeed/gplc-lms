<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\EnquiryChallan;
use App\Models\Institute;
use App\Models\InterviewSession;
use App\Models\InterviewSessionEntry;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnquiryChallanTest extends TestCase
{
    use RefreshDatabase;

    public function test_interview_records_do_not_show_challan_action(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Records Applicant',
            'father_name' => 'Records Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-20',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
            'comment_status' => InterviewSessionEntry::COMMENT_RECOMMENDED,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.index', ['q' => 'Records Applicant']))
            ->assertOk()
            ->assertSee('Admit', false)
            ->assertDontSee('>Challan<', false);
    }

    public function test_interviews_page_shows_generate_challan_button(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertSee('Generate challan', false)
            ->assertSee(route('interviews.challans.create'), false);
    }

    public function test_create_form_accepts_manual_applicant_details(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('interviews.challans.create'))
            ->assertOk()
            ->assertSee('Applicant name', false)
            ->assertSee('Challan no.', false)
            ->assertSee(EnquiryChallan::INTERVIEW_PRINT_CLASS, false);
    }

    public function test_store_saves_manual_challan_and_prints(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $response = $this->actingAs($user)->post(route('interviews.challans.store'), [
            'applicant_name' => 'Manual Applicant',
            'father_name' => 'Manual Father',
            'challan_no' => 'APP-251001',
            'due_on' => '2026-07-01',
            'registration_fee' => 5000,
            'tuition_fee' => 10000,
        ]);

        $response->assertOk()
            ->assertSee('Manual Applicant')
            ->assertSee('Manual Father')
            ->assertSee('APP-251001')
            ->assertSee(EnquiryChallan::INTERVIEW_PRINT_CLASS)
            ->assertSee(EnquiryChallan::INTERVIEW_PRINT_ROLL);

        $this->assertDatabaseHas('enquiry_challans', [
            'applicant_name' => 'Manual Applicant',
            'father_name' => 'Manual Father',
            'challan_no' => 'APP-251001',
            'enquiry_id' => null,
        ]);
    }

    public function test_rejects_duplicate_challan_no(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)->post(route('interviews.challans.store'), [
            'applicant_name' => 'First Applicant',
            'challan_no' => 'APP-251002',
            'due_on' => '2026-07-01',
            'registration_fee' => 1000,
        ])->assertOk();

        $this->actingAs($user)->post(route('interviews.challans.store'), [
            'applicant_name' => 'Second Applicant',
            'challan_no' => 'APP-251002',
            'due_on' => '2026-07-01',
            'registration_fee' => 1000,
        ])->assertSessionHasErrors('challan_no');
    }

    public function test_update_edits_saved_challan(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)->post(route('interviews.challans.store'), [
            'applicant_name' => 'Edit Applicant',
            'challan_no' => 'APP-EDIT-1',
            'due_on' => '2026-07-01',
            'registration_fee' => 5000,
        ])->assertOk();

        $challan = EnquiryChallan::query()->where('challan_no', 'APP-EDIT-1')->firstOrFail();

        $this->actingAs($user)
            ->get(route('interviews.challans.edit', $challan))
            ->assertOk()
            ->assertSee('Edit interview challan', false)
            ->assertSee('Edit Applicant')
            ->assertSee('value="5000"', false);

        $this->actingAs($user)->patch(route('interviews.challans.update', $challan), [
            'applicant_name' => 'Updated Applicant',
            'father_name' => 'Updated Father',
            'challan_no' => 'APP-EDIT-1',
            'due_on' => '2026-08-15',
            'registration_fee' => 6000,
            'tuition_fee' => 2000,
        ])->assertOk()
            ->assertSee('Updated Applicant')
            ->assertSee('Updated Father');

        $challan->refresh();
        $this->assertSame('Updated Applicant', $challan->applicant_name);
        $this->assertSame('2026-08-15', $challan->due_on?->toDateString());
        $this->assertSame('8000.00', (string) $challan->total_amount);
        $this->assertCount(2, $challan->items()->get());
    }

    public function test_saved_challans_search_and_paginate(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        for ($i = 1; $i <= 31; $i++) {
            EnquiryChallan::query()->create([
                'institute_id' => $institute->id,
                'applicant_name' => 'Bulk #'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'challan_no' => 'BULK-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'due_on' => '2026-07-01',
                'total_amount' => 1000,
            ]);
        }

        EnquiryChallan::query()->create([
            'institute_id' => $institute->id,
            'applicant_name' => 'Unique Search Target',
            'challan_no' => 'FIND-ME-999',
            'due_on' => '2026-07-01',
            'total_amount' => 2000,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.challans.create'))
            ->assertOk()
            ->assertSee('Search saved challans', false)
            ->assertSee('Bulk #31')
            ->assertDontSee('Bulk #01', false);

        $this->actingAs($user)
            ->get(route('interviews.challans.create', ['q' => 'Unique Search']))
            ->assertOk()
            ->assertSee('Unique Search Target')
            ->assertDontSee('Bulk #31', false);

        $this->actingAs($user)
            ->get(route('interviews.challans.create', ['q' => 'FIND-ME-999']))
            ->assertOk()
            ->assertSee('Unique Search Target');

        $this->actingAs($user)
            ->get(route('interviews.challans.create', ['q' => 'Unique Search']), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk()
            ->assertSee('Unique Search Target')
            ->assertDontSee('Search saved challans', false);
    }
}
