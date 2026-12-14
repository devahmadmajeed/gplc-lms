<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentBatchTransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_batch_transfer_creates_new_enrollment_and_closes_old(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $student = LawTestData::studentSectionA(1);
        $fromBatchId = LawTestData::batchLlb1SectionA()->id;
        $toBatch = LawTestData::batchLlb2SectionA();

        $response = $this->post(route('students.transfers.store'), [
            'student_id' => $student->id,
            'from_batch_id' => $fromBatchId,
            'to_batch_id' => $toBatch->id,
            'new_roll_no' => '999',
            'effective_on' => '2025-09-01',
            'reason' => 'Unit test',
        ]);

        $response->assertRedirect(route('students.show', $student));
        $response->assertSessionHas('status');

        $student->refresh();
        $this->assertEquals('999', $student->currentEnrollment->roll_no);
        $this->assertEquals($toBatch->id, $student->currentEnrollment->batch_id);
    }
}
