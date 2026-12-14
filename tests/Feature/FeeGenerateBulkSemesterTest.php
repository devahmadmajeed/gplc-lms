<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\User;
use App\Support\MoneyAmount;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeGenerateBulkSemesterTest extends TestCase
{
    use RefreshDatabase;

    private static function scopeBulkSemesterInstallments($query)
    {
        return $query->where('meta->bulk_semester_fee', true);
    }

    /**
     * Empty-by-default batch so bulk semester tests only touch a known pair of students.
     */
    private function batchForBulkFees(): Batch
    {
        return LawTestData::batchLlb2SectionA();
    }

    private function admitStudent(Batch $batch, string $rollNo, string $fullName, string $admissionNo): Student
    {
        $this->post(route('students.store'), [
            'batch_id' => $batch->id,
            'roll_no' => $rollNo,
            'enrolled_on' => '2025-09-01',
            'admission_no' => $admissionNo,
            'full_name' => $fullName,
            'father_name' => 'Father',
            'gender' => 'male',
            'date_of_birth' => null,
            'cnic' => null,
            'email' => null,
            'student_mobile' => null,
            'parent_mobile' => null,
            'address' => null,
            'reference_note' => null,
            'final_fee_preview' => '30000',
            'fund_rows' => [
                ['label' => 'Library fund', 'amount' => '500'],
            ],
            'prev_education' => [],
            'admission_confirm' => '1',
        ])->assertRedirect();

        return Student::query()->where('full_name', $fullName)->firstOrFail();
    }

    public function test_bulk_generate_page_loads(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $this->get(route('fees.generate.bulk'))->assertOk()->assertSee('Bulk semester tuition', false);
    }

    public function test_bulk_store_posts_three_installments_per_student(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = $this->batchForBulkFees();
        $sara = $this->admitStudent($batch, 'BLK-01', 'Bulk Semester Student A', 'ADM-BLK-A1');
        $omar = $this->admitStudent($batch, 'BLK-02', 'Bulk Semester Student B', 'ADM-BLK-A2');

        $this->post(route('fees.generate.bulk.store'), [
            'batch_id' => $batch->id,
            'tuition_total' => '9000',
            'concessions' => [
                (string) $sara->id => '0',
                (string) $omar->id => '1000',
            ],
        ])->assertRedirect(route('fees.generate.bulk'));

        $bulk = FeeCharge::query()
            ->where('batch_id', $batch->id)
            ->where('source', 'semester_installment')
            ->where('meta->bulk_semester_fee', true)
            ->orderBy('student_id')
            ->orderBy('id')
            ->get();

        $this->assertCount(6, $bulk);

        $saraSum = (int) FeeCharge::query()
            ->where('student_id', $sara->id)
            ->where('source', 'semester_installment')
            ->tap(fn ($q) => self::scopeBulkSemesterInstallments($q))
            ->get()
            ->sum(fn (FeeCharge $c) => MoneyAmount::parseToCents((string) $c->amount) ?? 0);
        $this->assertSame(900_000, $saraSum);

        $omarSum = (int) FeeCharge::query()
            ->where('student_id', $omar->id)
            ->where('source', 'semester_installment')
            ->tap(fn ($q) => self::scopeBulkSemesterInstallments($q))
            ->get()
            ->sum(fn (FeeCharge $c) => MoneyAmount::parseToCents((string) $c->amount) ?? 0);
        $this->assertSame(800_000, $omarSum);

        $saraCharges = FeeCharge::query()
            ->where('student_id', $sara->id)
            ->where('source', 'semester_installment')
            ->tap(fn ($q) => self::scopeBulkSemesterInstallments($q))
            ->orderBy('id')
            ->get();
        $this->assertCount(3, $saraCharges);
        $this->assertSame('3000.00', (string) $saraCharges[0]->amount);
        $this->assertSame('3000.00', (string) $saraCharges[1]->amount);
        $this->assertSame('3000.00', (string) $saraCharges[2]->amount);
    }

    public function test_bulk_rerun_replaces_prior_unpaid_bulk_lines_not_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = $this->batchForBulkFees();
        $sara = $this->admitStudent($batch, 'BLK-01', 'Bulk Semester Student A', 'ADM-BLK-A1');
        $omar = $this->admitStudent($batch, 'BLK-02', 'Bulk Semester Student B', 'ADM-BLK-A2');

        $this->post(route('fees.generate.bulk.store'), [
            'batch_id' => $batch->id,
            'tuition_total' => '6000',
            'concessions' => [
                (string) $sara->id => '0',
                (string) $omar->id => '0',
            ],
        ])->assertRedirect();

        $this->assertSame(
            6,
            FeeCharge::query()->where('batch_id', $batch->id)->where('meta->bulk_semester_fee', true)->count()
        );

        $this->post(route('fees.generate.bulk.store'), [
            'batch_id' => $batch->id,
            'tuition_total' => '7500',
            'concessions' => [
                (string) $sara->id => '500',
                (string) $omar->id => '500',
            ],
        ])->assertRedirect();

        $this->assertSame(
            6,
            FeeCharge::query()->where('batch_id', $batch->id)->where('meta->bulk_semester_fee', true)->count()
        );

        $saraSum = (int) FeeCharge::query()
            ->where('student_id', $sara->id)
            ->where('source', 'semester_installment')
            ->tap(fn ($q) => self::scopeBulkSemesterInstallments($q))
            ->get()
            ->sum(fn (FeeCharge $c) => MoneyAmount::parseToCents((string) $c->amount) ?? 0);
        $this->assertSame(700_000, $saraSum);
    }

    public function test_bulk_accepts_full_concession_and_posts_zero_tuition_installments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = $this->batchForBulkFees();
        $sara = $this->admitStudent($batch, 'BLK-01', 'Bulk Semester Student A', 'ADM-BLK-A1');
        $omar = $this->admitStudent($batch, 'BLK-02', 'Bulk Semester Student B', 'ADM-BLK-A2');

        $this->post(route('fees.generate.bulk.store'), [
            'batch_id' => $batch->id,
            'tuition_total' => '5000',
            'concessions' => [
                (string) $sara->id => '5000',
                (string) $omar->id => '0',
            ],
        ])->assertRedirect(route('fees.generate.bulk'));

        $saraCharges = FeeCharge::query()
            ->where('student_id', $sara->id)
            ->where('source', 'semester_installment')
            ->tap(fn ($q) => self::scopeBulkSemesterInstallments($q))
            ->orderBy('id')
            ->get();
        $this->assertCount(3, $saraCharges);
        $this->assertSame(0.0, (float) $saraCharges->sum('amount'));
        $this->assertSame(500_000, (int) ($saraCharges->first()->meta['semester_fee_gross_cents'] ?? 0));
        $this->assertSame(500_000, (int) ($saraCharges->first()->meta['semester_fee_discount_cents'] ?? 0));

        $omarCharges = FeeCharge::query()
            ->where('student_id', $omar->id)
            ->where('source', 'semester_installment')
            ->tap(fn ($q) => self::scopeBulkSemesterInstallments($q))
            ->orderBy('id')
            ->get();
        $this->assertCount(3, $omarCharges);
    }

    public function test_full_waiver_hides_zero_installment_lines_from_fee_ledger(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = $this->batchForBulkFees();
        $sara = $this->admitStudent($batch, 'BLK-WV-1', 'Bulk Waiver Student', 'ADM-BLK-WV1');

        $this->post(route('fees.generate.bulk.store'), [
            'batch_id' => $batch->id,
            'tuition_total' => '5000',
            'concessions' => [(string) $sara->id => '5000'],
        ])->assertRedirect(route('fees.generate.bulk'));

        $this->get(route('students.fee-record', $sara))
            ->assertOk()
            ->assertSee('5,000 (100%)', false)
            ->assertDontSee('Semester tuition – Semester installment 1', false);
    }

    public function test_admin_student_profile_shows_posted_semester_tuition_block(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = $this->batchForBulkFees();
        $sara = $this->admitStudent($batch, 'BLK-PR-1', 'Bulk Profile Semester Student', 'ADM-BLK-PR1');

        $this->post(route('fees.generate.bulk.store'), [
            'batch_id' => $batch->id,
            'tuition_total' => '12000',
            'concessions' => [(string) $sara->id => '2000'],
        ])->assertRedirect(route('fees.generate.bulk'));

        $this->get(route('students.show', $sara))
            ->assertOk()
            ->assertSee('Current semester tuition', false)
            ->assertSee('12,000', false)
            ->assertSee('2,000', false)
            ->assertSee('Semester installment 1', false);
    }

    public function test_bulk_students_endpoint_prefills_existing_total_and_concession(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = $this->batchForBulkFees();
        $sara = $this->admitStudent($batch, 'BLK-PF-1', 'Bulk Prefill Student', 'ADM-BLK-PF1');

        $this->post(route('fees.generate.bulk.store'), [
            'batch_id' => $batch->id,
            'tuition_total' => '12000',
            'concessions' => [
                (string) $sara->id => '2000',
            ],
        ])->assertRedirect(route('fees.generate.bulk'));

        $this->getJson(route('fees.generate.bulk.students', ['batch_id' => $batch->id]))
            ->assertOk()
            ->assertJsonFragment([
                'student_id' => $sara->id,
                'prefill_total' => '12,000.00',
                'prefill_concession' => '2,000.00',
            ]);
    }
}
