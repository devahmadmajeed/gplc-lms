<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentSectionTransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_section_transfer_updates_enrollment_and_fee_charge_batch_without_new_enrollment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->firstOrFail();

        $from = LawTestData::batchLlb1SectionA();
        $to = LawTestData::batchLlb1SectionB();

        $this->assertTrue($from->isSameSemesterPlacementAs($to));

        $student = LawTestData::studentSectionA(1);
        $enrollment = $student->currentEnrollment;
        $this->assertNotNull($enrollment);
        $this->assertSame((int) $from->id, (int) $enrollment->batch_id);

        $charge = FeeCharge::query()->create([
            'institute_id' => $student->institute_id,
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'batch_id' => $from->id,
            'fee_package_id' => null,
            'fee_fund_id' => null,
            'source' => 'test',
            'title' => 'Test charge',
            'due_on' => now()->toDateString(),
            'amount' => 1000,
            'paid_amount' => 0,
            'status' => 'open',
            'meta' => null,
        ]);

        $this->actingAs($admin)->post(route('students.section-transfer.store'), [
            'from_batch_id' => $from->id,
            'to_batch_id' => $to->id,
            'student_ids' => [$student->id],
        ])->assertRedirect(route('students.section-transfer'));

        $enrollment->refresh();
        $this->assertSame((int) $to->id, (int) $enrollment->batch_id);
        $this->assertSame('active', $enrollment->status);

        $charge->refresh();
        $this->assertSame((int) $to->id, (int) $charge->batch_id);
        $this->assertSame((int) $enrollment->id, (int) $charge->enrollment_id);
    }

    public function test_section_transfer_rejects_different_programme_level(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->firstOrFail();

        $from = LawTestData::batchLlb1SectionA();
        $to = LawTestData::batchLlb2SectionA();

        $this->assertFalse($from->isSameSemesterPlacementAs($to));

        $student = LawTestData::studentSectionA(1);

        $this->actingAs($admin)->post(route('students.section-transfer.store'), [
            'from_batch_id' => $from->id,
            'to_batch_id' => $to->id,
            'student_ids' => [$student->id],
        ])->assertSessionHasErrors('to_batch_id');
    }
}
