<?php

namespace Tests\Unit;

use App\Models\Assignment;
use App\Models\FeeCharge;
use App\Models\Quiz;
use App\Services\StudentNotificationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentNotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_includes_pending_assignment_quiz_and_fee_items(): void
    {
        $this->seed(DatabaseSeeder::class);
        $service = new StudentNotificationService;
        $student = LawTestData::studentSectionA(1);
        $student->load('currentEnrollment.batch');
        $batch = $student->currentEnrollment?->batch;
        $this->assertNotNull($batch);

        Assignment::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => null,
            'title' => 'Contract law essay',
            'due_at' => now()->addDay(),
            'submissions_closed' => false,
        ]);

        Quiz::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => null,
            'title' => 'Weekly quiz',
            'scheduled_at' => now()->addDays(2),
            'submissions_closed' => false,
        ]);

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $student->currentEnrollment->id,
            'batch_id' => (int) $batch->id,
            'source' => 'manual',
            'title' => 'College fund',
            'due_on' => now()->toDateString(),
            'amount' => '1500.00',
            'paid_amount' => 0,
            'status' => 'open',
        ]);

        $feed = $service->previewFeed($student);
        $types = array_column($feed['items'], 'type');

        $this->assertGreaterThanOrEqual(3, $feed['count']);
        $this->assertContains('assignment', $types);
        $this->assertContains('quiz', $types);
        $this->assertContains('fee', $types);
        $this->assertSame(1500.0, $service->pendingFeeBalance($student));
    }

    public function test_login_alerts_exclude_fees(): void
    {
        $this->seed(DatabaseSeeder::class);
        $service = new StudentNotificationService;
        $student = LawTestData::studentSectionA(1);
        $student->load('currentEnrollment.batch');
        $batch = $student->currentEnrollment?->batch;
        $this->assertNotNull($batch);

        Assignment::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => null,
            'title' => 'Pending task',
            'due_at' => now()->addDay(),
            'submissions_closed' => false,
        ]);

        FeeCharge::query()->create([
            'institute_id' => (int) $student->institute_id,
            'student_id' => (int) $student->id,
            'enrollment_id' => (int) $student->currentEnrollment->id,
            'batch_id' => (int) $batch->id,
            'source' => 'manual',
            'title' => 'College fund',
            'due_on' => now()->toDateString(),
            'amount' => '500.00',
            'paid_amount' => 0,
            'status' => 'open',
        ]);

        $alerts = $service->loginAlertItems($student);
        $types = array_column($alerts, 'type');

        $this->assertContains('assignment', $types);
        $this->assertNotContains('fee', $types);

        $counts = $service->pendingWorkCounts($student);
        $this->assertSame(1, $counts['assignments']);
        $this->assertSame(0, $counts['quizzes']);
    }
}
