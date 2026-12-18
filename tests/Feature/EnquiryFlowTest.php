<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Institute;
use App\Models\InterviewSession;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnquiryFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_view_enquiries(): void
    {
        $response = $this->get(route('enquiries.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_index_shows_empty_state_when_no_enquiries(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $response = $this->actingAs($user)->get(route('enquiries.index'));

        $response->assertOk();
        $response->assertSee('No enquiries yet', false);
    }

    public function test_index_shows_enquiry_notes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        Enquiry::query()->create([
            'institute_id' => Institute::query()->firstOrFail()->id,
            'child_name' => 'Notes Applicant',
            'father_name' => 'Notes Father',
            'notes' => 'Called the parent yesterday',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $response = $this->actingAs($user)->get(route('enquiries.index'));

        $response->assertOk();
        $response->assertSee('Notes', false);
        $response->assertSee('Called the parent yesterday', false);
    }

    public function test_create_form_loads_interview_sheet_fields(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $response = $this->actingAs($user)->get(route('enquiries.create'));

        $response->assertOk();
        $response->assertSee('Interview sheet data', false);
        $response->assertSee('English-I', false);
        $response->assertSee('LAT', false);
    }

    public function test_create_form_from_interviews_shows_add_applicant_controls(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('enquiries.create', ['return' => 'interviews']))
            ->assertOk()
            ->assertSee('New applicant', false)
            ->assertSee('Add another applicant', false)
            ->assertDontSee('Qualification status', false)
            ->assertSee('Father occupation', false)
            ->assertSee('Save applicants', false);
    }

    public function test_store_creates_multiple_applicants_from_interviews_form(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('enquiries.store'), [
                '_return' => 'interviews',
                'applicants' => [
                    [
                        'child_name' => 'Bulk Applicant One',
                        'father_name' => 'Father One',
                        'inter_marks_total' => '900/1100',
                    ],
                    [
                        'child_name' => 'Bulk Applicant Two',
                        'father_name' => '',
                        'father_occupation' => 'Teacher',
                    ],
                    [
                        'child_name' => 'Bulk Applicant Three',
                        'father_name' => 'Father Three',
                    ],
                ],
            ])
            ->assertRedirect(route('interviews.index'))
            ->assertSessionHas('status', '3 applicants saved.');

        $this->assertDatabaseHas('enquiries', [
            'child_name' => 'Bulk Applicant One',
            'inter_marks_total' => '900/1100',
        ]);
        $this->assertDatabaseHas('enquiries', [
            'child_name' => 'Bulk Applicant Two',
            'father_name' => null,
            'father_occupation' => 'Teacher',
        ]);
        $this->assertDatabaseHas('enquiries', ['child_name' => 'Bulk Applicant Three']);
        $this->assertSame(3, Enquiry::query()->whereIn('child_name', [
            'Bulk Applicant One',
            'Bulk Applicant Two',
            'Bulk Applicant Three',
        ])->count());
    }

    public function test_store_creates_enquiry(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $response = $this->actingAs($user)->post(route('enquiries.store'), [
            'child_name' => 'Test Child',
            'father_name' => 'Test Father',
            'mobile' => '03001112233',
            'email' => 'child@test.example',
            'notes' => 'Unit test',
            'matric_status' => Enquiry::TRACK_COMPLETED,
            'inter_status' => Enquiry::TRACK_INCOMPLETE,
            'lat_status' => Enquiry::TRACK_WAITING_RESULT,
        ]);

        $response->assertRedirect(route('enquiries.index'));
        $this->assertDatabaseHas('enquiries', [
            'child_name' => 'Test Child',
            'father_name' => 'Test Father',
            'matric_status' => Enquiry::TRACK_COMPLETED,
            'inter_status' => Enquiry::TRACK_INCOMPLETE,
            'lat_status' => Enquiry::TRACK_WAITING_RESULT,
        ]);
    }

    public function test_edit_form_updates_lead_and_track_statuses(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $enquiry = Enquiry::query()->create([
            'institute_id' => Institute::query()->firstOrFail()->id,
            'child_name' => 'Hassan Ali',
            'father_name' => 'Ali Raza',
            'mobile' => '03009998877',
            'email' => 'hassan.parent@example.test',
            'status' => Enquiry::STATUS_NEW,
            'notes' => 'Original note',
            'matric_status' => Enquiry::TRACK_COMPLETED,
            'inter_status' => Enquiry::TRACK_INCOMPLETE,
            'lat_status' => Enquiry::TRACK_WAITING_RESULT,
        ]);

        $this->actingAs($user)
            ->get(route('enquiries.edit', $enquiry))
            ->assertOk();

        $this->actingAs($user)->patch(route('enquiries.update', $enquiry), [
            'child_name' => 'Hassan Ali',
            'father_name' => 'Ali Raza',
            'mobile' => '03009998877',
            'email' => 'hassan.parent@example.test',
            'notes' => 'Updated note',
            'status' => Enquiry::STATUS_CONTACTED,
            'matric_status' => Enquiry::TRACK_INCOMPLETE,
            'inter_status' => '',
            'lat_status' => Enquiry::TRACK_WAITING_RESULT,
        ])->assertRedirect(route('enquiries.edit', $enquiry));

        $enquiry->refresh();
        $this->assertSame(Enquiry::TRACK_INCOMPLETE, $enquiry->matric_status);
        $this->assertNull($enquiry->inter_status);
        $this->assertSame(Enquiry::TRACK_WAITING_RESULT, $enquiry->lat_status);
        $this->assertStringContainsString('Updated note', (string) $enquiry->notes);
    }

    public function test_update_changes_status(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $enquiry = Enquiry::query()->create([
            'institute_id' => Institute::query()->firstOrFail()->id,
            'child_name' => 'Hassan Ali',
            'father_name' => 'Ali Raza',
            'mobile' => '03009998877',
            'email' => null,
            'status' => Enquiry::STATUS_NEW,
            'notes' => null,
            'matric_status' => null,
            'inter_status' => null,
            'lat_status' => null,
        ]);

        $response = $this->actingAs($user)->patch(route('enquiries.update', $enquiry), [
            'status' => Enquiry::STATUS_LOST,
        ]);

        $response->assertRedirect(route('enquiries.index'));
        $this->assertSame(Enquiry::STATUS_LOST, $enquiry->fresh()->status);
    }

    public function test_interview_sheet_print_shows_selected_enquiry_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();
        $institute->update([
            'interview_sheet_inter_total' => '1100',
            'interview_sheet_english_i_total' => '200',
            'interview_sheet_lat_total' => '100',
        ]);

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Ayesha Khan',
            'father_name' => 'Khan Sahib',
            'status' => Enquiry::STATUS_NEW,
            'inter_marks_total' => '980/1100',
            'english_i_marks_total' => '88',
            'english_ii_marks_total' => '84',
            'lat_marks_total' => '71',
            'father_occupation' => 'Teacher',
        ]);

        $this->actingAs($user)
            ->post(route('interviews.store'), [
                'enquiry_ids' => [$enquiry->id],
                'interviewed_on' => '2026-06-19',
            ]);

        $session = InterviewSession::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('interviews.print', $session))
            ->assertOk()
            ->assertSee('Interview Sheet')
            ->assertSee('Sr. No.')
            ->assertSee('Inter', false)
            ->assertDontSee('Inter (1100)', false)
            ->assertSee('LAT (100)')
            ->assertSee('Ayesha Khan')
            ->assertSee('980/1100')
            ->assertSee('Teacher');

        $printHtml = $this->actingAs($user)
            ->get(route('interviews.print', $session))
            ->getContent();
        $this->assertIsString($printHtml);
        $englishIiPos = strpos($printHtml, 'English-II');
        $englishIPos = strpos($printHtml, 'English-I (');
        $this->assertNotFalse($englishIiPos);
        $this->assertNotFalse($englishIPos);
        $this->assertLessThan($englishIPos, $englishIiPos);
    }

    public function test_store_accepts_enquiry_without_father_name(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $response = $this->actingAs($user)->post(route('enquiries.store'), [
            'child_name' => 'No Father Child',
            'father_name' => '',
            'mobile' => '03001112233',
        ]);

        $response->assertRedirect(route('enquiries.index'));
        $this->assertDatabaseHas('enquiries', [
            'child_name' => 'No Father Child',
            'father_name' => null,
        ]);
    }

    public function test_store_accepts_fraction_interview_marks(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('enquiries.store'), [
                'child_name' => 'Fraction Test',
                'father_name' => 'Father',
                'inter_marks_total' => '70 / 2000',
            ])
            ->assertRedirect(route('enquiries.index'));

        $enquiry = Enquiry::query()->where('child_name', 'Fraction Test')->firstOrFail();
        $this->assertSame('70/2000', $enquiry->inter_marks_total);
    }

    public function test_store_accepts_inter_marks_above_configured_total(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        Institute::query()->firstOrFail()->update(['interview_sheet_inter_total' => '1100']);

        $this->actingAs($user)
            ->post(route('enquiries.store'), [
                'child_name' => 'Over Total',
                'father_name' => 'Father',
                'inter_marks_total' => '1200',
            ])
            ->assertRedirect(route('enquiries.index'));

        $this->assertDatabaseHas('enquiries', [
            'child_name' => 'Over Total',
            'inter_marks_total' => '1200',
        ]);

        $this->actingAs($user)
            ->post(route('enquiries.store'), [
                'child_name' => 'Over Fraction',
                'father_name' => 'Father',
                'inter_marks_total' => '980/800',
            ])
            ->assertRedirect(route('enquiries.index'));

        $this->assertDatabaseHas('enquiries', [
            'child_name' => 'Over Fraction',
            'inter_marks_total' => '980/800',
        ]);
    }

    public function test_store_rejects_non_inter_marks_above_configured_total(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        Institute::query()->firstOrFail()->update(['interview_sheet_english_i_total' => '200']);

        $this->actingAs($user)
            ->post(route('enquiries.store'), [
                'child_name' => 'English Over Total',
                'father_name' => 'Father',
                'english_i_marks_total' => '250',
            ])
            ->assertSessionHasErrors('english_i_marks_total');
    }

    public function test_store_accepts_marks_equal_to_configured_total(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        Institute::query()->firstOrFail()->update(['interview_sheet_english_i_total' => '150']);

        $this->actingAs($user)
            ->post(route('enquiries.store'), [
                'applicants' => [
                    [
                        'child_name' => 'Full Marks Applicant',
                        'father_name' => 'Father',
                        'english_i_marks_total' => '150',
                    ],
                ],
            ])
            ->assertRedirect(route('enquiries.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('enquiries', [
            'child_name' => 'Full Marks Applicant',
            'english_i_marks_total' => '150',
        ]);

        $this->actingAs($user)
            ->post(route('enquiries.store'), [
                'applicants' => [
                    [
                        'child_name' => 'Full Fraction Applicant',
                        'father_name' => 'Father',
                        'english_i_marks_total' => '150/150',
                    ],
                ],
            ])
            ->assertRedirect(route('enquiries.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('enquiries', [
            'child_name' => 'Full Fraction Applicant',
            'english_i_marks_total' => '150/150',
        ]);
    }
}
