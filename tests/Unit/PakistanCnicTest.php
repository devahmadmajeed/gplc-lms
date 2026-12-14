<?php

namespace Tests\Unit;

use App\Support\PakistanCnic;
use Tests\TestCase;

class PakistanCnicTest extends TestCase
{
    public function test_formats_thirteen_digit_cnic(): void
    {
        $this->assertSame('34101-5032580-5', PakistanCnic::format('3410150325805'));
        $this->assertSame('34101-5032580-5', PakistanCnic::format('34101-5032580-5'));
    }

    public function test_normalize_for_storage_formats_complete_cnic(): void
    {
        $this->assertSame('34101-5032580-5', PakistanCnic::normalizeForStorage('3410150325805'));
    }

    public function test_display_formats_stored_value(): void
    {
        $this->assertSame('34101-5032580-5', PakistanCnic::display('3410150325805'));
    }
}
