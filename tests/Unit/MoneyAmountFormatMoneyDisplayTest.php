<?php

namespace Tests\Unit;

use App\Support\MoneyAmount;
use PHPUnit\Framework\TestCase;

class MoneyAmountFormatMoneyDisplayTest extends TestCase
{
    public function test_formats_whole_rupees_with_comma_grouping(): void
    {
        $this->assertSame('24,083', MoneyAmount::formatMoneyDisplay(24083.34));
        $this->assertSame('24,084', MoneyAmount::formatMoneyDisplay(24083.778));
        $this->assertSame('0', MoneyAmount::formatMoneyDisplay(0.4));
        $this->assertSame('0', MoneyAmount::formatMoneyDisplay(null));
    }

    public function test_accepts_string_with_commas(): void
    {
        $this->assertSame('24,083', MoneyAmount::formatMoneyDisplay('24,083.34'));
    }

    public function test_concession_percent_and_display_line(): void
    {
        $this->assertSame(25, MoneyAmount::concessionPercent(10000.0, 2500.0));
        $this->assertNull(MoneyAmount::concessionPercent(0.0, 100.0));
        $this->assertSame('2,500 (25%)', MoneyAmount::formatConcessionDisplay(2500.0, 10000.0));
        $this->assertSame(100, MoneyAmount::concessionPercent(10000.0, 12000.0));
        $this->assertSame('—', MoneyAmount::formatConcessionDisplay(null, 10000.0));
    }

    public function test_cents_to_decimal_returns_whole_rupees(): void
    {
        $this->assertSame('24084', MoneyAmount::centsToDecimal(2408378));
        $this->assertSame('10000', MoneyAmount::centsToDecimal(1000000));
    }

    public function test_format_money_input_returns_whole_rupees_without_decimals(): void
    {
        $this->assertSame('24084', MoneyAmount::formatMoneyInput(24083.78));
        $this->assertSame('10001', MoneyAmount::formatMoneyInput('10,000.50'));
        $this->assertSame('', MoneyAmount::formatMoneyInput(null));
    }

    public function test_parse_to_cents_rounds_to_whole_rupees(): void
    {
        $this->assertSame(2408400, MoneyAmount::parseToCents('24083.78'));
        $this->assertSame(1000100, MoneyAmount::parseToCents('10000.50'));
    }

    public function test_format_money_display_preserves_large_whole_rupee_inputs(): void
    {
        $this->assertSame('15,000', MoneyAmount::formatMoneyDisplay('15000'));
        $this->assertSame('15,000', MoneyAmount::formatMoneyDisplay(15000));
    }

    public function test_whole_rupees_rounds_instead_of_truncating(): void
    {
        $this->assertSame(15000, MoneyAmount::wholeRupees('15000'));
        $this->assertSame(15000, MoneyAmount::wholeRupees(15000));
        $this->assertSame(24084, MoneyAmount::wholeRupees('24083.78'));
        $this->assertSame(10001, MoneyAmount::wholeRupees('10000.50'));
    }

    public function test_split_whole_rupees_distributes_remainder_on_last_parts(): void
    {
        $this->assertSame(
            [2_041_600, 2_041_700, 2_041_700],
            MoneyAmount::splitWholeRupees(6_125_000, 3)
        );
        $this->assertSame(6_125_000, array_sum(MoneyAmount::splitWholeRupees(6_125_000, 3)));
        $this->assertSame(
            [2_408_300, 2_408_300, 2_408_400],
            MoneyAmount::splitWholeRupees(7_225_000, 3)
        );
    }
}
