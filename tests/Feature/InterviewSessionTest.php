<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Institute;
use App\Models\InterviewSession;
use App\Models\InterviewSessionEntry;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class InterviewSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_creates_session_and_redirects_to_show(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Sara Ahmed',
            'father_name' => 'Ahmed Ali',
            'status' => Enquiry::STATUS_NEW,
            'inter_marks_total' => '980',
            'father_occupation' => 'Doctor',
        ]);

        $response = $this->actingAs($user)->post(route('interviews.store'), [
            'enquiry_ids' => [$enquiry->id],
            'interviewed_on' => '2026-06-19',
        ]);

        $session = InterviewSession::query()->firstOrFail();
        $response->assertRedirect(route('interviews.show', $session));

        $entry = InterviewSessionEntry::query()->where('interview_session_id', $session->id)->firstOrFail();
        $this->assertSame('980', $entry->inter_marks);
        $this->assertNull($entry->comment_status);
    }

    public function test_store_merges_applicants_into_existing_session_for_same_date(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $first = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'First Applicant',
            'father_name' => 'First Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $second = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Second Applicant',
            'father_name' => 'Second Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $this->actingAs($user)->post(route('interviews.store'), [
            'enquiry_ids' => [$first->id],
            'interviewed_on' => '2026-06-20',
        ]);

        $session = InterviewSession::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('interviews.store'), [
                'enquiry_ids' => [$second->id],
                'interviewed_on' => '2026-06-20',
            ])
            ->assertRedirect(route('interviews.show', $session))
            ->assertSessionHas('status');

        $this->assertSame(1, InterviewSession::query()->count());

        $entries = InterviewSessionEntry::query()
            ->where('interview_session_id', $session->id)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(2, $entries);
        $this->assertSame($first->id, $entries[0]->enquiry_id);
        $this->assertSame(1, $entries[0]->sort_order);
        $this->assertSame($second->id, $entries[1]->enquiry_id);
        $this->assertSame(2, $entries[1]->sort_order);
    }

    public function test_update_saves_comments_and_syncs_enquiry_marks(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Bilal Khan',
            'father_name' => 'Khan Sahib',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        $entry = InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
            'comment_status' => InterviewSessionEntry::COMMENT_PENDING,
        ]);

        $this->actingAs($user)
            ->patch(route('interviews.update', $session), [
                'interviewed_on' => '2026-06-20',
                'entries' => [
                    $entry->id => [
                        'inter_marks' => '70/1100',
                        'english_i_marks' => '85',
                        'english_ii_marks' => '82',
                        'lat_marks' => '71',
                        'father_occupation' => 'Teacher',
                        'comment_status' => InterviewSessionEntry::COMMENT_OTHER,
                        'comment_other' => 'Strong communication skills',
                    ],
                ],
            ])
            ->assertRedirect(route('interviews.index'));

        $entry->refresh();
        $enquiry->refresh();

        $this->assertSame('70/1100', $entry->inter_marks);
        $this->assertSame('Strong communication skills', $entry->commentDisplay());
        $this->assertSame('70/1100', $enquiry->inter_marks_total);
    }

    public function test_print_shows_date_and_comments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();
        $institute->update(['interview_sheet_inter_total' => '1100']);

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Ayesha Khan',
            'father_name' => 'Khan Sahib',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
            'inter_marks' => '980/1100',
            'comment_status' => InterviewSessionEntry::COMMENT_RECOMMENDED,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.print', $session))
            ->assertOk()
            ->assertSee('Sr. No.')
            ->assertSee('Date:')
            ->assertSee('Ayesha Khan')
            ->assertSee('980/1100')
            ->assertSee('Recommended');
    }

    public function test_print_shows_blank_father_occupation_cell_when_missing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'No Occupation Applicant',
            'father_name' => null,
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
            'father_occupation' => 'None',
        ]);

        $html = $this->actingAs($user)
            ->get(route('interviews.print', $session))
            ->assertOk()
            ->assertSee('No Occupation Applicant')
            ->assertDontSee('>None<', false)
            ->getContent();

        $this->assertIsString($html);
        $this->assertMatchesRegularExpression(
            '/<td class="occupation"><\/td>/',
            $html,
        );
    }

    public function test_show_displays_edit_link_for_applicants_on_interview_sheet(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Editable Sheet Applicant',
            'father_name' => 'Editable Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.show', $session))
            ->assertOk()
            ->assertSee('Editable Sheet Applicant')
            ->assertSee('Edit', false)
            ->assertSee('session_id='.$session->id, false);
    }

    public function test_enquiry_update_from_interview_sheet_returns_to_session_and_syncs_marks(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Sync Marks Applicant',
            'father_name' => 'Sync Father',
            'status' => Enquiry::STATUS_NEW,
            'inter_marks_total' => '800',
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        $entry = InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
            'inter_marks' => '800',
        ]);

        $this->actingAs($user)
            ->patch(route('enquiries.update', $enquiry), [
                '_return' => 'interviews',
                '_interview_session_id' => $session->id,
                'child_name' => 'Sync Marks Applicant Updated',
                'father_name' => 'Sync Father',
                'status' => Enquiry::STATUS_NEW,
                'inter_marks_total' => '950',
                'english_i_marks_total' => '88',
                'english_ii_marks_total' => '86',
                'lat_marks_total' => '72',
                'father_occupation' => 'Engineer',
            ])
            ->assertRedirect(route('interviews.show', $session));

        $enquiry->refresh();
        $entry->refresh();

        $this->assertSame('Sync Marks Applicant Updated', $enquiry->child_name);
        $this->assertSame('950', $entry->inter_marks);
        $this->assertSame('88', $entry->english_i_marks);
        $this->assertSame('Engineer', $entry->father_occupation);
    }

    public function test_show_displays_admit_for_recommended_applicants(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Sheet Admit Applicant',
            'father_name' => 'Sheet Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
            'comment_status' => InterviewSessionEntry::COMMENT_RECOMMENDED,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.show', $session))
            ->assertOk()
            ->assertSee('Sheet Admit Applicant')
            ->assertSee(route('students.create', ['enquiry_id' => $enquiry->id]), false);
    }

    public function test_index_filters_by_comment_status(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Filter Test',
            'father_name' => 'Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
            'comment_status' => InterviewSessionEntry::COMMENT_ABSENT,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.index', ['comment_status' => InterviewSessionEntry::COMMENT_ABSENT]))
            ->assertOk()
            ->assertSee('Absent (1)', false);
    }

    public function test_index_search_finds_student_interview_records(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Unique Search Name',
            'father_name' => 'Search Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-03-15',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
            'inter_marks' => '900/1100',
            'english_i_marks' => '88',
            'lat_marks' => '70',
            'father_occupation' => 'Business',
            'comment_status' => InterviewSessionEntry::COMMENT_RECOMMENDED,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.index', ['q' => 'Unique Search']))
            ->assertOk()
            ->assertSee('Student interview records', false)
            ->assertSee('Unique Search Name')
            ->assertSee('900/1100')
            ->assertSee('Recommended')
            ->assertSee('15 March 2026', false)
            ->assertSee('across all interview dates', false)
            ->assertSee(route('interviews.print', $session), false)
            ->assertSee('Print', false);
    }

    public function test_index_search_is_independent_of_date_and_comment_filters(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Cross Date Search',
            'father_name' => 'Cross Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $matchedSession = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-03-15',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $matchedSession->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
            'comment_status' => InterviewSessionEntry::COMMENT_RECOMMENDED,
        ]);

        $otherSession = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-01',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $otherSession->id,
            'enquiry_id' => Enquiry::query()->create([
                'institute_id' => $institute->id,
                'child_name' => 'Other Day Student',
                'father_name' => 'Other Father',
                'status' => Enquiry::STATUS_NEW,
            ])->id,
            'sort_order' => 1,
            'comment_status' => InterviewSessionEntry::COMMENT_ABSENT,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.index', [
                'q' => 'Cross Date',
                'date' => '2026-06-01',
                'comment_status' => InterviewSessionEntry::COMMENT_ABSENT,
            ]))
            ->assertOk()
            ->assertSee('Cross Date Search')
            ->assertSee('15 March 2026', false)
            ->assertSee('Interview sessions on 01 June 2026', false)
            ->assertDontSee('Other Day Student');
    }

    public function test_index_live_search_returns_partial_html(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $response = $this->actingAs($user)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->get(route('interviews.index', ['q' => 'missing-name']));

        $response->assertOk();
        $response->assertDontSee('<!doctype html>', false);
        $response->assertSee('No interview records found', false);
    }

    public function test_index_filters_by_single_interview_date(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-01',
        ]);

        InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-02',
        ]);

        $this->actingAs($user)
            ->get(route('interviews.index', ['date' => '2026-06-01']))
            ->assertOk()
            ->assertSee('Interview sessions on 01 June 2026', false)
            ->assertDontSee('Interview sessions on 02 June 2026', false);
    }

    public function test_index_shows_not_interviewed_and_re_interview_applicants(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $fresh = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Fresh Applicant',
            'father_name' => 'Fresh Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $reInterview = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Retry Applicant',
            'father_name' => 'Retry Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $done = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Done Applicant',
            'father_name' => 'Done Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $oldSession = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-05-01',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $oldSession->id,
            'enquiry_id' => $reInterview->id,
            'sort_order' => 1,
            'comment_status' => InterviewSessionEntry::COMMENT_RE_INTERVIEW,
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $oldSession->id,
            'enquiry_id' => $done->id,
            'sort_order' => 2,
            'comment_status' => InterviewSessionEntry::COMMENT_RECOMMENDED,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertSee('Start new interview session', false)
            ->assertSee('Fresh Applicant')
            ->assertSee('Retry Applicant')
            ->assertSee('Not interviewed', false)
            ->assertSee('Re-interview', false)
            ->assertDontSee('Done Applicant');
    }

    public function test_index_hides_re_interview_applicant_after_added_to_new_session(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $reInterview = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Retry Applicant',
            'father_name' => 'Retry Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $oldSession = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-05-01',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $oldSession->id,
            'enquiry_id' => $reInterview->id,
            'sort_order' => 1,
            'comment_status' => InterviewSessionEntry::COMMENT_RE_INTERVIEW,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertSee('Retry Applicant');

        $newSession = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-04-01',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $newSession->id,
            'enquiry_id' => $reInterview->id,
            'sort_order' => 1,
            'comment_status' => null,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertDontSee('Retry Applicant');
    }

    public function test_enquiry_created_from_interviews_returns_to_interviews_index(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('enquiries.store'), [
                '_return' => 'interviews',
                'child_name' => 'Interview Page Applicant',
                'father_name' => 'Interview Father',
            ])
            ->assertRedirect(route('interviews.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('enquiries', [
            'child_name' => 'Interview Page Applicant',
        ]);
    }

    public function test_interviews_index_shows_applicant_actions(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Action Row Applicant',
            'father_name' => 'Action Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertSee('New applicant', false)
            ->assertSee('Action Row Applicant')
            ->assertDontSee('Admit', false)
            ->assertSee(route('enquiries.create', ['return' => 'interviews']), false);
    }

    public function test_enquiries_index_shows_admit_only_when_recommended(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $pending = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Pending Applicant',
            'father_name' => 'Pending Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $recommended = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Recommended Applicant',
            'father_name' => 'Recommended Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-01',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $pending->id,
            'sort_order' => 1,
            'comment_status' => InterviewSessionEntry::COMMENT_PENDING,
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $recommended->id,
            'sort_order' => 2,
            'comment_status' => InterviewSessionEntry::COMMENT_RECOMMENDED,
        ]);

        $response = $this->actingAs($user)->get(route('enquiries.index'));

        $response->assertOk()
            ->assertSee('Recommended Applicant')
            ->assertSee('Pending Applicant');

        $content = $response->getContent();
        $this->assertIsString($content);
        $this->assertStringContainsString('Recommended Applicant', $content);
        $this->assertStringContainsString(
            route('students.create', ['enquiry_id' => $recommended->id]),
            $content
        );
        $this->assertStringNotContainsString(
            route('students.create', ['enquiry_id' => $pending->id]),
            $content
        );
    }

    public function test_students_create_rejects_non_recommended_enquiry(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Not Recommended',
            'father_name' => 'Not Recommended Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $this->actingAs($user)
            ->get(route('students.create', ['enquiry_id' => $enquiry->id, 'return' => 'interviews']))
            ->assertRedirect(route('interviews.index'))
            ->assertSessionHasErrors('admit');
    }

    public function test_students_store_rejects_non_recommended_enquiry(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();
        $batch = LawTestData::batchLlb2SectionA();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Blocked Applicant',
            'father_name' => 'Blocked Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $this->actingAs($user)
            ->post(route('students.store'), [
                'batch_id' => $batch->id,
                'roll_no' => '888',
                'enrolled_on' => '2025-09-01',
                'full_name' => 'Blocked Applicant',
                'father_name' => 'Blocked Father',
                'gender' => 'male',
                'admission_confirm' => '1',
                'from_enquiry_id' => $enquiry->id,
            ])
            ->assertSessionHasErrors('from_enquiry_id');

        $this->assertDatabaseMissing('students', [
            'full_name' => 'Blocked Applicant',
        ]);
    }

    public function test_destroy_deletes_session_and_returns_applicants_to_start_list(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Return To Pool Applicant',
            'father_name' => 'Pool Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
            'comment_status' => InterviewSessionEntry::COMMENT_RECOMMENDED,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertDontSee('Return To Pool Applicant');

        $this->actingAs($user)
            ->delete(route('interviews.destroy', $session))
            ->assertRedirect(route('interviews.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('interview_sessions', ['id' => $session->id]);
        $this->assertDatabaseMissing('interview_session_entries', [
            'interview_session_id' => $session->id,
            'enquiry_id' => $enquiry->id,
        ]);
        $this->assertDatabaseHas('enquiries', [
            'id' => $enquiry->id,
            'child_name' => 'Return To Pool Applicant',
        ]);

        $this->actingAs($user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertSee('Return To Pool Applicant')
            ->assertSee('Not interviewed', false);
    }

    public function test_destroy_rejects_other_institute_session(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $otherInstitute = Institute::query()->create([
            'name' => 'Other Institute',
            'slug' => 'other-institute-'.uniqid(),
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $otherInstitute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        $this->actingAs($user)
            ->delete(route('interviews.destroy', $session))
            ->assertNotFound();

        $this->assertDatabaseHas('interview_sessions', ['id' => $session->id]);
    }

    public function test_destroy_entry_removes_applicant_from_sheet_and_returns_to_start_list(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $removed = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Alpha Removed',
            'father_name' => 'Removed Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $kept = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Kept Applicant',
            'father_name' => 'Kept Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        $removedEntry = InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $removed->id,
            'sort_order' => 1,
            'comment_status' => null,
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $kept->id,
            'sort_order' => 2,
            'comment_status' => null,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertDontSee('Alpha Removed')
            ->assertDontSee('Kept Applicant');

        $this->actingAs($user)
            ->delete(route('interviews.entries.destroy', ['interview' => $session, 'entry' => $removedEntry]))
            ->assertRedirect(route('interviews.show', $session))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('interview_session_entries', ['id' => $removedEntry->id]);
        $this->assertDatabaseHas('interview_sessions', ['id' => $session->id]);
        $this->assertDatabaseHas('interview_session_entries', [
            'interview_session_id' => $session->id,
            'enquiry_id' => $kept->id,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.show', $session))
            ->assertOk()
            ->assertSee('Kept Applicant');

        $this->actingAs($user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertSee('Alpha Removed')
            ->assertSee('Not interviewed', false)
            ->assertDontSee('Kept Applicant');
    }

    public function test_destroy_entry_deletes_empty_session_when_last_applicant_removed(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Last Applicant',
            'father_name' => 'Last Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        $entry = InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
            'comment_status' => null,
        ]);

        $this->actingAs($user)
            ->delete(route('interviews.entries.destroy', ['interview' => $session, 'entry' => $entry]))
            ->assertRedirect(route('interviews.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('interview_sessions', ['id' => $session->id]);
        $this->assertDatabaseMissing('interview_session_entries', ['id' => $entry->id]);

        $this->actingAs($user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertSee('Last Applicant')
            ->assertSee('Not interviewed', false);
    }

    public function test_destroy_entry_returns_re_interview_applicant_to_start_list(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $reInterview = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Retry Removed Applicant',
            'father_name' => 'Retry Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $oldSession = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-05-01',
        ]);

        InterviewSessionEntry::query()->create([
            'interview_session_id' => $oldSession->id,
            'enquiry_id' => $reInterview->id,
            'sort_order' => 1,
            'comment_status' => InterviewSessionEntry::COMMENT_RE_INTERVIEW,
        ]);

        $newSession = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        $pendingEntry = InterviewSessionEntry::query()->create([
            'interview_session_id' => $newSession->id,
            'enquiry_id' => $reInterview->id,
            'sort_order' => 1,
            'comment_status' => null,
        ]);

        $this->actingAs($user)
            ->delete(route('interviews.entries.destroy', ['interview' => $newSession, 'entry' => $pendingEntry]))
            ->assertRedirect(route('interviews.index'))
            ->assertSessionHas('status');

        $this->actingAs($user)
            ->get(route('interviews.index'))
            ->assertOk()
            ->assertSee('Retry Removed Applicant')
            ->assertSee('Re-interview', false);
    }

    public function test_destroy_entry_rejects_entry_from_other_session(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        $otherSession = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-20',
        ]);

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Mismatch Applicant',
            'father_name' => 'Mismatch Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $entry = InterviewSessionEntry::query()->create([
            'interview_session_id' => $otherSession->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
        ]);

        $this->actingAs($user)
            ->delete(route('interviews.entries.destroy', ['interview' => $session, 'entry' => $entry]))
            ->assertNotFound();

        $this->assertDatabaseHas('interview_session_entries', ['id' => $entry->id]);
    }

    public function test_show_displays_remove_from_sheet_action(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $institute = Institute::query()->firstOrFail();

        $enquiry = Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Removable Applicant',
            'father_name' => 'Removable Father',
            'status' => Enquiry::STATUS_NEW,
        ]);

        $session = InterviewSession::query()->create([
            'institute_id' => $institute->id,
            'interviewed_on' => '2026-06-19',
        ]);

        $entry = InterviewSessionEntry::query()->create([
            'interview_session_id' => $session->id,
            'enquiry_id' => $enquiry->id,
            'sort_order' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('interviews.show', $session))
            ->assertOk()
            ->assertSee('Removable Applicant')
            ->assertSee('Remove from sheet', false)
            ->assertSee(route('interviews.entries.destroy', ['interview' => $session, 'entry' => $entry]), false);
    }
}
