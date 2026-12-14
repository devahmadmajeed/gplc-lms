<?php

namespace Tests\Unit;

use App\Support\AttendanceSheetHeading;
use PHPUnit\Framework\TestCase;

class AttendanceSheetHeadingTest extends TestCase
{
    public function test_hyphenated_roman_two_reads_as_a_numeral_not_bars(): void
    {
        $this->assertSame(
            'Quantitative Reasoning-Ⅱ',
            AttendanceSheetHeading::readableText('Quantitative Reasoning -II'),
        );
        $this->assertSame(
            'Quantitative Reasoning-Ⅱ',
            AttendanceSheetHeading::readableText('Quantitative Reasoning - II'),
        );
        $this->assertSame(
            'Quantitative Reasoning-Ⅱ (Section-A)',
            AttendanceSheetHeading::subjectLine('Quantitative Reasoning-||', 'Section A'),
        );
        $this->assertSame(
            'December-2026',
            AttendanceSheetHeading::monthYear('December 2026'),
        );
    }

    public function test_semester_roman_keeps_program_initials(): void
    {
        $this->assertSame(
            'Attendance Sheet L.L.B Semester-Ⅱ (4 Years)',
            AttendanceSheetHeading::readableText('Attendance Sheet L.L.B Semester-II (4 Years)'),
        );
    }
}
