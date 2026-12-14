<?php

namespace Tests\Unit;

use App\Support\StudentContactPhones;
use Tests\TestCase;

class StudentContactPhonesTest extends TestCase
{
    public function test_store_joins_multiple_numbers(): void
    {
        $this->assertSame(
            '03001112233, 03009998877',
            StudentContactPhones::store([
                ['number' => '03001112233'],
                ['number' => '03009998877'],
            ]),
        );
    }

    public function test_parse_splits_stored_numbers(): void
    {
        $this->assertSame(
            ['03001112233', '03009998877'],
            StudentContactPhones::parse('03001112233, 03009998877'),
        );
    }

    public function test_rows_for_wizard_reads_existing_stored_value(): void
    {
        $rows = StudentContactPhones::rowsForWizard(null, '03001112233, 03005556677');

        $this->assertSame([
            ['number' => '03001112233'],
            ['number' => '03005556677'],
        ], $rows);
    }

    public function test_display_prepends_zero_when_missing(): void
    {
        $this->assertSame('03001234567', StudentContactPhones::display('3001234567'));
        $this->assertSame('03001112233, 03009998877', StudentContactPhones::display('03001112233, 3009998877'));
    }

    public function test_display_leaves_international_and_existing_zero_prefix_unchanged(): void
    {
        $this->assertSame('03001112233', StudentContactPhones::display('03001112233'));
        $this->assertSame('+923001234567', StudentContactPhones::display('+923001234567'));
    }
}
