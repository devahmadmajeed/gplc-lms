<?php

namespace App\Support;

use App\Models\AcademicYear;
use App\Models\Batch;

/** Center lines on the printed monthly attendance sheet, between the two logos. */
final class AttendanceSheetHeading
{

    /**
     * @return array{college: string, title: string, subjectSection: string, monthYear: string}
     */
    public static function lines(Batch $batch, ?string $subjectName, string $monthYear, string $collegeName): array
    {
        return [
            'college' => $collegeName,
            'title' => self::title($batch),
            'subjectSection' => self::subjectSection($batch, $subjectName),
            'monthYear' => self::monthYear($monthYear),
        ];
    }

    public static function title(Batch $batch): string
    {
        $batch->loadMissing(['academicLevel', 'academicYear']);
        $level = trim((string) ($batch->academicLevel?->name ?? ''));

        $program = 'L.L.B';
        if (preg_match('/^(.+?)\s+Semester\b/i', $level, $matches) === 1) {
            $program = self::dottedProgram(trim($matches[1]));
        }

        $semester = 'I';
        if (preg_match('/\bSemester\s+([IVXLCDM]+|\d+)\b/i', $level, $matches) === 1) {
            $token = strtoupper(trim($matches[1]));
            $semester = ctype_digit($token) ? SemesterLabel::toRoman((int) $token) : $token;
        }

        $years = self::yearsLabel($batch->academicYear);
        $yearsPart = $years !== null ? ' ('.$years.' Program)' : '';

        return RomanNumeral::readable('Attendance Sheet '.$program.' Semester-'.$semester.$yearsPart);
    }

    public static function subjectSection(Batch $batch, ?string $subjectName): string
    {
        return self::subjectLine($subjectName, (string) $batch->name);
    }

    public static function subjectLine(?string $subjectName, string $batchName): string
    {
        $section = self::sectionLabel($batchName);
        $subject = RomanNumeral::readable(trim((string) $subjectName));

        if ($subject !== '' && $section !== '') {
            return $subject.' '.$section;
        }

        return $subject !== '' ? $subject : $section;
    }

    public static function monthYear(string $monthYear): string
    {
        $monthYear = trim($monthYear);
        if (preg_match('/^([A-Za-z]+)\s+(\d{4})$/', $monthYear, $matches) === 1) {
            return $matches[1].'-'.$matches[2];
        }

        return $monthYear;
    }

    public static function sectionLabel(string $batchName): string
    {
        $name = trim($batchName);
        if ($name === '') {
            return '';
        }

        if (preg_match('/^Section\s*[-–—]?\s*(.+)$/iu', $name, $matches) === 1) {
            $name = trim($matches[1]);
        }

        return '(Section-'.$name.')';
    }

    public static function readableText(string $text): string
    {
        return RomanNumeral::readable($text);
    }

    private static function dottedProgram(string $program): string
    {
        $letters = strtoupper($program);
        if ($letters === 'LLB') {
            return 'LL.B';
        }

        if ($letters !== '' && preg_match('/^[A-Z]+$/', $letters) === 1) {
            return implode('.', str_split($letters));
        }

        return $program !== '' ? $program : 'LL.B';
    }

    private static function yearsLabel(?AcademicYear $year): ?string
    {
        if ($year === null) {
            return null;
        }

        $title = trim((string) $year->title);
        $years = null;
        if (preg_match('/^(\d{4})-(\d{4})$/', $title, $matches) === 1) {
            $years = max(1, (int) $matches[2] - (int) $matches[1]);
        } elseif ($year->starts_on !== null && $year->ends_on !== null) {
            $years = max(1, (int) $year->starts_on->diffInYears($year->ends_on));
        }

        if ($years === null) {
            return null;
        }

        return $years.' '.($years === 1 ? 'Year' : 'Years');
    }
}
