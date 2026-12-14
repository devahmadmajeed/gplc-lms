<?php

namespace Tests\Unit;

use App\Support\StudentRoll;
use Tests\TestCase;

class StudentRollSortTest extends TestCase
{
    public function test_sort_key_orders_numeric_rolls_by_value_not_lexicographically(): void
    {
        $rolls = ['251000', '25901', '25999', '25928'];
        usort($rolls, fn (string $a, string $b): int => StudentRoll::sortKey($a) <=> StudentRoll::sortKey($b));

        $this->assertSame(['25901', '25928', '25999', '251000'], $rolls);
    }

    public function test_sort_key_puts_empty_roll_last(): void
    {
        $rolls = ['', '25901', '251000'];
        usort($rolls, fn (string $a, string $b): int => StudentRoll::sortKey($a) <=> StudentRoll::sortKey($b));

        $this->assertSame(['25901', '251000', ''], $rolls);
    }
}
