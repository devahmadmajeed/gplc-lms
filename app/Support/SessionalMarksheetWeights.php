<?php

namespace App\Support;

final class SessionalMarksheetWeights
{
    /** @var list<array{key: string, label: string, short_label: string, weight: float}> */
    public const COMPONENTS = [
        ['key' => 'assignment_1', 'label' => 'Assignment 1', 'short_label' => 'A1', 'weight' => 1.5],
        ['key' => 'assignment_2', 'label' => 'Assignment 2', 'short_label' => 'A2', 'weight' => 1.5],
        ['key' => 'quiz_1', 'label' => 'Quiz 1', 'short_label' => 'Q1', 'weight' => 1.5],
        ['key' => 'quiz_2', 'label' => 'Quiz 2', 'short_label' => 'Q2', 'weight' => 1.5],
        ['key' => 'presentation', 'label' => 'Presentation', 'short_label' => 'PRES', 'weight' => 2.0],
        ['key' => 'attendance', 'label' => 'Attendance', 'short_label' => 'ATT', 'weight' => 2.0],
        ['key' => 'mid_term', 'label' => 'Mid term', 'short_label' => 'Mid Term', 'weight' => 20.0],
    ];

    public const SESSIONAL_TOTAL_WEIGHT = 30.0;

    public const SESSIONAL_SUBTOTAL_WEIGHT = 10.0;

    public static function directWeightedPercent(?float $entered, float $maxWeight): ?float
    {
        if ($entered === null) {
            return null;
        }

        return round(max(0.0, min($maxWeight, $entered)), 2);
    }

    public static function weightedPercent(?float $obtained, ?float $totalMarks, float $weight): ?float
    {
        if ($obtained === null || $totalMarks === null || $totalMarks <= 0) {
            return null;
        }

        $ratio = max(0.0, min(1.0, $obtained / $totalMarks));

        return round($ratio * $weight, 2);
    }

    public static function attendanceWeightedPercent(?float $attendancePercent): ?float
    {
        if ($attendancePercent === null) {
            return null;
        }

        $ratio = max(0.0, min(1.0, $attendancePercent / 100));

        return round($ratio * 2.0, 2);
    }

    public static function formatPercent(?float $value, bool $withSuffix = false): string
    {
        if ($value === null) {
            return '—';
        }

        $formatted = MarkDisplay::format($value);

        return $withSuffix ? $formatted.'%' : $formatted;
    }

    /** @return list<array{key: string, label: string, short_label: string, weight: float}> */
    public static function sessionalComponents(): array
    {
        return array_values(array_filter(
            self::COMPONENTS,
            static fn (array $component): bool => $component['key'] !== 'mid_term',
        ));
    }

    /** @return array{key: string, label: string, short_label: string, weight: float} */
    public static function midTermComponent(): array
    {
        foreach (self::COMPONENTS as $component) {
            if ($component['key'] === 'mid_term') {
                return $component;
            }
        }

        throw new \RuntimeException('Mid term component is not configured.');
    }

    public static function subtotalFromCells(array $cells): ?float
    {
        $sum = 0.0;
        $hasValue = false;

        foreach (self::sessionalComponents() as $component) {
            $value = $cells[$component['key']] ?? null;
            if ($value === null) {
                continue;
            }

            $sum += (float) $value;
            $hasValue = true;
        }

        return $hasValue ? round($sum, 2) : null;
    }
}
