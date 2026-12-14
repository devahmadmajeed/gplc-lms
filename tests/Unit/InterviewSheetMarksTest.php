<?php

namespace Tests\Unit;

use App\Support\InterviewSheetMarks;
use PHPUnit\Framework\TestCase;

class InterviewSheetMarksTest extends TestCase
{
    public function test_accepts_plain_and_fraction_marks(): void
    {
        $this->assertTrue(InterviewSheetMarks::isValid('980'));
        $this->assertTrue(InterviewSheetMarks::isValid('70/2000'));
        $this->assertTrue(InterviewSheetMarks::isValid('70 / 2000'));
        $this->assertTrue(InterviewSheetMarks::isValid(null));
        $this->assertTrue(InterviewSheetMarks::isValid(''));
    }

    public function test_rejects_invalid_marks(): void
    {
        $this->assertFalse(InterviewSheetMarks::isValid('abc'));
        $this->assertFalse(InterviewSheetMarks::isValid('70-2000'));
        $this->assertFalse(InterviewSheetMarks::isValid('/2000'));
    }

    public function test_normalizes_fraction_spacing(): void
    {
        $this->assertSame('70/2000', InterviewSheetMarks::normalize('70 / 2000'));
        $this->assertSame('980', InterviewSheetMarks::normalize('980'));
        $this->assertNull(InterviewSheetMarks::normalize(''));
    }

    public function test_exceeds_total_when_score_above_configured_total(): void
    {
        $this->assertTrue(InterviewSheetMarks::exceedsTotal('1200', '1100'));
        $this->assertFalse(InterviewSheetMarks::exceedsTotal('980', '1100'));
        $this->assertFalse(InterviewSheetMarks::exceedsTotal('150', '150'));
        $this->assertFalse(InterviewSheetMarks::exceedsTotal('150/150', '150'));
        $this->assertFalse(InterviewSheetMarks::exceedsTotal('70/2000', '1100'));
        $this->assertTrue(InterviewSheetMarks::exceedsTotal('151', '150'));
    }

    public function test_exceeds_total_when_score_above_fraction_denominator(): void
    {
        $this->assertTrue(InterviewSheetMarks::exceedsTotal('980/800', null));
        $this->assertFalse(InterviewSheetMarks::exceedsTotal('980/1100', '1100'));
    }
}
