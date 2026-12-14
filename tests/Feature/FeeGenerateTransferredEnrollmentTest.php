<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeGenerateTransferredEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_students_endpoint_includes_transferred_enrollment_when_requested(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        [$student, $fromBatch] = $this->studentTransferredFromSemesterOne();

        $this->getJson(route('fees.generate.bulk.students', [
            'batch_id' => $fromBatch->id,
            'include_transferred' => '1',
        ]))
            ->assertOk()
            ->assertJsonFragment([
                'student_id' => $student->id,
                'enrollment_status' => 'transferred',
            ]);

        $this->getJson(route('fees.generate.bulk.students', [
            'batch_id' => $fromBatch->id,
        ]))
            ->assertOk()
            ->assertJsonMissing(['student_id' => $student->id]);
    }

    public function test_bulk_store_posts_full_concession_tuition_on_transferred_enrollment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        [$student, $fromBatch, $fromEnrollment] = $this->studentTransferredFromSemesterOne();

        $this->post(route('fees.generate.bulk.store'), [
            'batch_id' => $fromBatch->id,
            'tuition_total' => '85000',
            'include_transferred' => '1',
            'concessions' => [
                (string) $student->id => '85000',
            ],
        ])->assertRedirect(route('fees.generate.bulk'));

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->where('enrollment_id', $fromEnrollment->id)
            ->where('source', 'semester_installment')
            ->where('meta->bulk_semester_fee', true)
            ->orderBy('id')
            ->get();

        $this->assertCount(3, $charges);
        $this->assertSame(0.0, (float) $charges->sum('amount'));
        $this->assertSame(8_500_000, (int) ($charges->first()->meta['semester_fee_gross_cents'] ?? 0));
        $this->assertSame(8_500_000, (int) ($charges->first()->meta['semester_fee_discount_cents'] ?? 0));
    }

    public function test_individual_generate_posts_tuition_on_transferred_enrollment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        [$student, $fromBatch, $fromEnrollment] = $this->studentTransferredFromSemesterOne();

        $this->post(route('fees.generate.store'), [
            'batch_id' => $fromBatch->id,
            'student_id' => $student->id,
            'tuition_total' => '85000',
            'discount_amount' => '85000',
            'as_semester_installments' => '1',
            'installment_1' => '0',
            'installment_2' => '0',
            'installment_3' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $waiverCharges = FeeCharge::query()
            ->where('enrollment_id', $fromEnrollment->id)
            ->where('source', 'semester_installment')
            ->get()
            ->filter(fn (FeeCharge $charge): bool => (int) ($charge->meta['semester_fee_final_cents'] ?? -1) === 0
                && (int) ($charge->meta['semester_fee_gross_cents'] ?? 0) === 8_500_000);

        $this->assertCount(3, $waiverCharges);
    }

    public function test_fee_record_shows_semester_one_package_after_transferred_bulk_post(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->firstOrFail();
        $this->actingAs($user);

        [$student, $fromBatch] = $this->studentTransferredFromSemesterOne();

        $this->actingAs($user)->post(route('fees.generate.bulk.store'), [
            'batch_id' => $fromBatch->id,
            'tuition_total' => '85000',
            'include_transferred' => '1',
            'concessions' => [
                (string) $student->id => '85000',
            ],
        ])->assertRedirect();

        $this->actingAs($user)
            ->get(route('students.fee-record', $student))
            ->assertOk()
            ->assertSee('Semester-I', false)
            ->assertSee('85,000', false)
            ->assertSee('100%', false);
    }

    /**
     * @return array{0: Student, 1: Batch, 2: StudentBatchEnrollment}
     */
    private function studentTransferredFromSemesterOne(): array
    {
        $fromBatch = LawTestData::batchLlb1SectionA();
        $sem2Template = LawTestData::batchLlb2SectionA();

        $toBatch = Batch::query()->create([
            'institute_id' => $fromBatch->institute_id,
            'academic_level_id' => $sem2Template->academic_level_id,
            'academic_year_id' => $sem2Template->academic_year_id,
            'name' => 'Transfer target '.uniqid(),
            'is_active' => true,
        ]);

        $this->actingAs(User::query()->firstOrFail());

        $this->post(route('students.store'), [
            'batch_id' => $fromBatch->id,
            'roll_no' => 'TR-'.substr(uniqid('', true), -5),
            'enrolled_on' => '2025-09-01',
            'admission_no' => 'ADM-TR-'.uniqid(),
            'full_name' => 'Transferred Tuition Student '.uniqid(),
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '85000',
            'fund_rows' => [],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        $student = Student::query()->orderByDesc('id')->firstOrFail();

        $this->actingAs(User::query()->firstOrFail())
            ->post(route('students.bulk-semester-transfer.store'), [
                'from_batch_id' => $fromBatch->id,
                'to_batch_id' => $toBatch->id,
                'effective_on' => '2026-02-01',
                'preserve_roll_numbers' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $fromEnrollment = StudentBatchEnrollment::query()
            ->where('student_id', $student->id)
            ->where('batch_id', $fromBatch->id)
            ->where('status', 'transferred')
            ->firstOrFail();

        return [$student, $fromBatch, $fromEnrollment];
    }
}
