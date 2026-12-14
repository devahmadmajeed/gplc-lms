<?php

namespace Tests\Unit;

use App\Support\SemesterLabel;
use PHPUnit\Framework\TestCase;

class SemesterLabelTest extends TestCase
{
    public function test_romanize_semester_in_text(): void
    {
        $this->assertSame('LLB Semester II', SemesterLabel::romanizeSemesterInText('LLB Semester 2'));
        $this->assertSame('LLB Semester X', SemesterLabel::romanizeSemesterInText('LLB Semester 10'));
    }

    public function test_enrollment_sequence_label(): void
    {
        $this->assertSame('Semester-II', SemesterLabel::enrollmentSequenceLabel(2));
    }
}
