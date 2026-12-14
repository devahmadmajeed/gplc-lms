<?php

namespace Tests\Unit;

use App\Support\MoneyAmount;
use App\Support\StudentAdmissionFeeSnapshot;
use PHPUnit\Framework\TestCase;

class StudentAdmissionFeeSnapshotInstallmentsTest extends TestCase
{
    public function test_full_waiver_installment_parts_are_three_zero_lines(): void
    {
        $rows = StudentAdmissionFeeSnapshot::fullWaiverInstallmentParts();
        $this->assertCount(3, $rows);
        $this->assertSame('0', $rows[0]['amount']);
        $this->assertSame('0', $rows[1]['amount']);
        $this->assertSame('0', $rows[2]['amount']);
    }

    public function test_whole_rupee_total_splits_to_whole_rupee_installments(): void
    {
        $rows = StudentAdmissionFeeSnapshot::splitInstallmentsThreeWayFromCents(1_000_000);
        $this->assertNotNull($rows);
        $this->assertCount(3, $rows);
        $this->assertSame('3333', $rows[0]['amount']);
        $this->assertSame('3333', $rows[1]['amount']);
        $this->assertSame('3334', $rows[2]['amount']);
        $sum = 0;
        foreach ($rows as $r) {
            $sum += (float) $r['amount'];
        }
        $this->assertEqualsWithDelta(10000.0, $sum, 0.01);
    }

    public function test_non_multiple_of_one_hundred_uses_cent_level_split(): void
    {
        $rows = StudentAdmissionFeeSnapshot::splitInstallmentsThreeWayFromCents(10_001);
        $this->assertNotNull($rows);
        $sum = 0.0;
        foreach ($rows as $r) {
            $sum += (float) $r['amount'];
        }
        $this->assertEqualsWithDelta(100.01, $sum, 0.01);
    }

    public function test_normalize_installment_preview_accepts_decimal_amounts_when_sum_matches(): void
    {
        $rows = StudentAdmissionFeeSnapshot::normalizeInstallmentPreview([
            ['amount' => '3166.75'],
            ['amount' => '3166.75'],
            ['amount' => '3166.75'],
        ], 9500.25);

        $this->assertNotNull($rows);
        $this->assertCount(3, $rows);
        $sum = 0.0;
        foreach ($rows as $r) {
            $sum += (float) $r['amount'];
        }
        $this->assertEqualsWithDelta(9500.25, $sum, 0.02);
    }

    public function test_normalize_installment_preview_rejects_mismatched_sum(): void
    {
        $rows = StudentAdmissionFeeSnapshot::normalizeInstallmentPreview([
            ['amount' => '3000'],
            ['amount' => '3000'],
            ['amount' => '3000'],
        ], 9500.25);

        $this->assertNull($rows);
    }
}
