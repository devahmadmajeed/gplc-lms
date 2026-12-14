<?php

namespace Tests\Unit;

use App\Support\SessionalMarksheetWeights;
use Tests\TestCase;

class SessionalMarksheetWeightsTest extends TestCase
{
    public function test_direct_weighted_percent_clamps_to_max_weight(): void
    {
        $this->assertSame(1.35, SessionalMarksheetWeights::directWeightedPercent(1.35, 1.5));
        $this->assertSame(1.5, SessionalMarksheetWeights::directWeightedPercent(2.0, 1.5));
        $this->assertNull(SessionalMarksheetWeights::directWeightedPercent(null, 1.5));
    }

    public function test_converts_obtained_marks_to_weighted_percent_for_legacy_sheets(): void
    {
        $this->assertSame(1.35, SessionalMarksheetWeights::weightedPercent(9.0, 10.0, 1.5));
        $this->assertSame(1.5, SessionalMarksheetWeights::weightedPercent(10.0, 10.0, 1.5));
        $this->assertNull(SessionalMarksheetWeights::weightedPercent(null, 10.0, 1.5));
    }

    public function test_subtotal_sums_sessional_components_only(): void
    {
        $cells = [
            'assignment_1' => 1.5,
            'assignment_2' => 1.5,
            'quiz_1' => 1.5,
            'quiz_2' => 1.5,
            'presentation' => 2.0,
            'attendance' => 2.0,
            'mid_term' => 16.0,
        ];

        $this->assertSame(10.0, SessionalMarksheetWeights::subtotalFromCells($cells));
    }

    public function test_converts_attendance_percent_to_two_percent_weight(): void
    {
        $this->assertSame(1.6, SessionalMarksheetWeights::attendanceWeightedPercent(80.0));
        $this->assertSame(2.0, SessionalMarksheetWeights::attendanceWeightedPercent(100.0));
        $this->assertNull(SessionalMarksheetWeights::attendanceWeightedPercent(null));
    }

    public function test_format_percent_omits_suffix_by_default(): void
    {
        $this->assertSame('1.35', SessionalMarksheetWeights::formatPercent(1.35));
        $this->assertSame('1.35%', SessionalMarksheetWeights::formatPercent(1.35, true));
        $this->assertSame('—', SessionalMarksheetWeights::formatPercent(null));
    }

    public function test_format_percent_strips_trailing_zero_decimals(): void
    {
        $this->assertSame('16', SessionalMarksheetWeights::formatPercent(16.0));
        $this->assertSame('16%', SessionalMarksheetWeights::formatPercent(16.0, true));
        $this->assertSame('2', SessionalMarksheetWeights::formatPercent(2.0));
        $this->assertSame('2%', SessionalMarksheetWeights::formatPercent(2.0, true));
        $this->assertSame('24.9', SessionalMarksheetWeights::formatPercent(24.90));
        $this->assertSame('24.9%', SessionalMarksheetWeights::formatPercent(24.90, true));
    }
}
