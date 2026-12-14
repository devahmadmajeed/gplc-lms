<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\LawTestData;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_allows_announcement_without_message_when_attachment_present(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('announcements.store'), [
                'title' => 'PDF only notice',
                'type' => Announcement::TYPE_STUDENTS,
                'body' => '',
                'audience_all' => '1',
                'attachment' => UploadedFile::fake()->create('notice.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('announcements.index'));

        $announcement = Announcement::query()->where('title', 'PDF only notice')->firstOrFail();
        $this->assertNull($announcement->body);
        $this->assertSame(Announcement::TYPE_STUDENTS, $announcement->type);
        $this->assertNotNull($announcement->pdf_path);
        $this->assertNull($announcement->image_path);
        $this->assertNull($announcement->published_at);
        $this->assertNull($announcement->expires_at);
    }

    public function test_store_rejects_announcement_without_message_or_attachment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('announcements.store'), [
                'title' => 'Empty notice',
                'type' => Announcement::TYPE_STUDENTS,
                'body' => '',
                'audience_all' => '1',
            ])
            ->assertSessionHasErrors('body');
    }

    public function test_store_allows_announcement_with_link_only(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('announcements.store'), [
                'title' => 'Link only notice',
                'type' => Announcement::TYPE_STUDENTS,
                'body' => '',
                'link_url' => 'example.com/fees',
                'audience_all' => '1',
            ])
            ->assertRedirect(route('announcements.index'));

        $announcement = Announcement::query()->where('title', 'Link only notice')->firstOrFail();
        $this->assertNull($announcement->body);
        $this->assertSame('https://example.com/fees', $announcement->link_url);
    }

    public function test_student_dashboard_shows_clickable_announcement_link(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $user = User::factory()->student()->create([
            'email' => 'announcement-student-link@example.test',
            'password' => 'secret123',
            'name' => $student->full_name,
        ]);
        $student->update(['user_id' => $user->id]);

        Announcement::query()->create([
            'institute_id' => $student->institute_id,
            'title' => 'Portal fee notice',
            'type' => Announcement::TYPE_STUDENTS,
            'body' => null,
            'link_url' => 'https://example.com/student-fees',
            'published_at' => null,
            'expires_at' => null,
            'is_active' => true,
        ]);

        $this->actingAs($user, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Portal fee notice')
            ->assertSee('https://example.com/student-fees', false)
            ->assertSee('Open link', false)
            ->assertSee('example.com', false);
    }

    public function test_announcement_without_dates_stays_visible_until_deleted(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $user = User::factory()->student()->create([
            'email' => 'announcement-student@example.test',
            'password' => 'secret123',
            'name' => $student->full_name,
        ]);
        $student->update(['user_id' => $user->id]);

        Announcement::query()->create([
            'institute_id' => $student->institute_id,
            'title' => 'Always visible notice',
            'type' => Announcement::TYPE_STUDENTS,
            'body' => 'No schedule on this one.',
            'published_at' => null,
            'expires_at' => null,
            'is_active' => true,
        ]);

        $this->actingAs($user, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Always visible notice');
    }

    public function test_announcement_with_future_publish_date_is_hidden(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $user = User::factory()->student()->create([
            'email' => 'announcement-student-future@example.test',
            'password' => 'secret123',
            'name' => $student->full_name,
        ]);
        $student->update(['user_id' => $user->id]);

        Announcement::query()->create([
            'institute_id' => $student->institute_id,
            'title' => 'Future notice',
            'type' => Announcement::TYPE_STUDENTS,
            'body' => 'Not yet.',
            'published_at' => now()->addDay(),
            'expires_at' => null,
            'is_active' => true,
        ]);

        $this->actingAs($user, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertDontSee('Future notice');
    }

    public function test_student_dashboard_shows_announcement_open_button(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $user = User::factory()->student()->create([
            'email' => 'announcement-student-open@example.test',
            'password' => 'secret123',
            'name' => $student->full_name,
        ]);
        $student->update(['user_id' => $user->id]);

        Announcement::query()->create([
            'institute_id' => $student->institute_id,
            'title' => 'Portal popup notice',
            'type' => Announcement::TYPE_STUDENTS,
            'body' => 'Please read this carefully.',
            'published_at' => null,
            'expires_at' => null,
            'is_active' => true,
        ]);

        $this->actingAs($user, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Portal popup notice')
            ->assertSee('Open', false);
    }

    public function test_student_dashboard_shows_view_file_for_attachment_only_announcement(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('announcements.store'), [
                'title' => 'Attachment only notice',
                'type' => Announcement::TYPE_STUDENTS,
                'body' => '',
                'audience_all' => '1',
                'attachment' => UploadedFile::fake()->create('notice.pdf', 100, 'application/pdf'),
            ]);

        $student = LawTestData::studentSectionA(1);
        $studentUser = User::factory()->student()->create([
            'email' => 'announcement-student-file@example.test',
            'password' => 'secret123',
            'name' => $student->full_name,
        ]);
        $student->update(['user_id' => $studentUser->id]);

        $this->actingAs($studentUser, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Attachment only notice')
            ->assertSee('Open', false)
            ->assertSee('PDF attached')
            ->assertSee('lms-announcement-list-preview', false);
    }

    public function test_student_does_not_see_teacher_announcements(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);
        $user = User::factory()->student()->create([
            'email' => 'announcement-student-type@example.test',
            'password' => 'secret123',
            'name' => $student->full_name,
        ]);
        $student->update(['user_id' => $user->id]);

        Announcement::query()->create([
            'institute_id' => $student->institute_id,
            'title' => 'Teachers only notice',
            'type' => Announcement::TYPE_TEACHERS,
            'body' => 'For staff only.',
            'published_at' => null,
            'expires_at' => null,
            'is_active' => true,
        ]);

        $this->actingAs($user, 'student')
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertDontSee('Teachers only notice');
    }

    public function test_teacher_sees_teacher_announcements_not_student(): void
    {
        $this->seed(DatabaseSeeder::class);
        $instituteId = (int) LawTestData::batchLlb1SectionA()->institute_id;
        $teacher = User::factory()->teacher()->create([
            'email' => 'announcement-teacher-type@example.test',
            'name' => 'Announcement Teacher',
        ]);

        Announcement::query()->create([
            'institute_id' => $instituteId,
            'title' => 'Staff briefing',
            'type' => Announcement::TYPE_TEACHERS,
            'body' => 'Please submit marks.',
            'published_at' => null,
            'expires_at' => null,
            'is_active' => true,
        ]);
        Announcement::query()->create([
            'institute_id' => $instituteId,
            'title' => 'Student fee reminder',
            'type' => Announcement::TYPE_STUDENTS,
            'body' => 'Pay fees soon.',
            'published_at' => null,
            'expires_at' => null,
            'is_active' => true,
        ]);

        $this->actingAs($teacher, 'teacher')
            ->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('Staff briefing')
            ->assertDontSee('Student fee reminder');
    }
}
