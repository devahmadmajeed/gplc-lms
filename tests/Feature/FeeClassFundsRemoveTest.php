<?php

namespace Tests\Feature;

use App\Models\FeeCharge;
use App\Models\FeeFund;
use App\Models\FeeLedgerEntry;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class FeeClassFundsRemoveTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_funds_remove_deletes_unpaid_fund_charges(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());

        $batch = LawTestData::batchLlb1SectionA();
        $batch->load(['academicYear', 'academicLevel']);

        $fund = FeeFund::query()->create([
            'institute_id' => $batch->institute_id,
            'name' => 'Remove-test fund '.uniqid(),
            'default_amount' => 25,
            'is_active' => true,
        ]);

        $this->post(route('fees.class-funds.store'), [
            'target_type' => 'batch',
            'academic_year_id' => $batch->academic_year_id,
            'academic_level_id' => $batch->academic_level_id,
            'batch_id' => $batch->id,
            'fund_rows' => [
                ['fee_fund_id' => $fund->id, 'amount' => '40.00'],
            ],
            'due_on' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $before = FeeCharge::query()
            ->where('batch_id', $batch->id)
            ->where('fee_fund_id', $fund->id)
            ->where('source', 'fund')
            ->count();
        $this->assertGreaterThan(0, $before);

        $voidBefore = FeeLedgerEntry::query()->where('entry_type', 'charge_void')->count();

        $this->post(route('fees.class-funds.remove'), [
            'target_type' => 'batch',
            'academic_year_id' => $batch->academic_year_id,
            'academic_level_id' => $batch->academic_level_id,
            'batch_id' => $batch->id,
            'removal_fund_rows' => [
                ['fee_fund_id' => $fund->id],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(0, FeeCharge::query()
            ->where('batch_id', $batch->id)
            ->where('fee_fund_id', $fund->id)
            ->where('source', 'fund')
            ->count());

        $voidAfter = FeeLedgerEntry::query()->where('entry_type', 'charge_void')->count();
        $this->assertSame($voidBefore + $before, $voidAfter);
    }
}
