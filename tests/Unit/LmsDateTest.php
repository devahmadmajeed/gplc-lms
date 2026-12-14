<?php

namespace Tests\Unit;

use App\Support\LmsDate;
use App\Support\LmsDueDate;
use Carbon\Carbon;
use Tests\TestCase;

class LmsDateTest extends TestCase
{
    public function test_formats_date_as_day_month_year_words(): void
    {
        $this->assertSame('15 March 2026', LmsDate::format(Carbon::parse('2026-03-15')));
        $this->assertSame('02 July 2026', LmsDate::format(Carbon::parse('2026-07-02')));
    }

    public function test_formats_datetime_on_one_line(): void
    {
        $value = Carbon::parse('2026-07-02 17:05:00', LmsDueDate::timezone());

        $this->assertSame('02 July 2026, 05:05 PM', LmsDate::formatDateTime($value));
        $this->assertStringContainsString('July 2026', LmsDate::formatDateTime($value));
    }

    public function test_null_returns_em_dash(): void
    {
        $this->assertSame('—', LmsDate::format(null));
    }

    public function test_to_input_display_from_storage(): void
    {
        $this->assertSame('15 March 2026', LmsDate::toInputDisplay('2026-03-15'));
    }

    public function test_display_to_storage_parses_written_date(): void
    {
        $this->assertSame('2026-07-02', LmsDate::displayToStorage('02 July 2026'));
        $this->assertSame('2026-03-15', LmsDate::displayToStorage('15 March 2026'));
    }

    public function test_display_to_storage_still_parses_legacy_slash_format(): void
    {
        $this->assertSame('2026-03-15', LmsDate::displayToStorage('15/03/2026'));
        $this->assertSame('2026-12-01', LmsDate::displayToStorage('01/12/2026'));
        $this->assertNull(LmsDate::displayToStorage('32/01/2026'));
        $this->assertNull(LmsDate::displayToStorage(''));
    }

    public function test_display_to_storage_parses_hyphen_format(): void
    {
        $this->assertSame('2026-08-12', LmsDate::displayToStorage('12-08-2026'));
        $this->assertSame('2026-08-12', LmsDate::displayToStorage('12-8-2026'));
        $this->assertSame('2026-08-12', LmsDate::displayToStorage('12082026'));
        $this->assertSame('12 August 2026', LmsDate::format('2026-08-12'));
    }
}
