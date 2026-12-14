<?php

namespace Tests\Unit;

use App\Support\MarkDisplay;
use Tests\TestCase;

class MarkDisplayTest extends TestCase
{
    public function test_formats_decimal_and_whole_marks(): void
    {
        $this->assertSame('1.2', MarkDisplay::format(1.2));
        $this->assertSame('1.5', MarkDisplay::format(1.5));
        $this->assertSame('100.5', MarkDisplay::format(100.5));
        $this->assertSame('100', MarkDisplay::format(100));
    }
}
