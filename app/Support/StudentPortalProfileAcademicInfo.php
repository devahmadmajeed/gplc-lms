<?php

namespace App\Support;

use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use Carbon\CarbonInterface;

/** Academic summary fields for the student portal profile page. */
final class StudentPortalProfileAcademicInfo
{
    /**
     * @return array{
     *     session: string,
     *     program: string,
     *     date_of_joining: string,
     *     timing: string,
     *     current_semester: string,
     *     years_of_education: string
     * }
     */
    public static function forStudent(Student $student): array
    {
        $student->loadMissing([
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
            'enrollments' => fn ($q) => $q->orderBy('enrolled_on')->orderBy('id')->with([
                'batch.academicLevel',
                'batch.academicYear',
            ]),
        ]);

        $firstEnrollment = $student->enrollments->first();
        $currentEnrollment = $student->currentEnrollment;
        $firstBatch = $firstEnrollment?->batch;
        $currentBatch = $currentEnrollment?->batch;

        $referenceBatch = $firstBatch ?? $currentBatch;
        $referenceBatch?->loadMissing('academicLevel', 'academicYear');
        $programName = self::programNameFromLevel($referenceBatch?->academicLevel?->name);
        $durationYears = self::durationYearsFromAcademicYear($referenceBatch?->academicYear);

        return [
            'session' => self::firstSessionLabel($firstBatch),
            'program' => $programName,
            'date_of_joining' => self::dateOfJoiningFromFirstSemesterReceipt($student, $firstEnrollment),
            'timing' => self::timingLabel($currentBatch ?? $firstBatch),
            'current_semester' => self::semesterNumberOnly($currentBatch),
            'years_of_education' => self::yearsOfEducationLabel($durationYears),
        ];
    }

    private static function firstSessionLabel(?Batch $firstBatch): string
    {
        if ($firstBatch === null) {
            return '—';
        }

        $term = $firstBatch->semesterTermLabel();
        $year = self::programStartYear($firstBatch);

        if ($term === null && $year === null) {
            return '—';
        }

        if ($term === null) {
            return (string) $year;
        }

        if ($year === null) {
            return $term;
        }

        return $term.' '.$year;
    }

    /** Date of the earliest non-voided receipt applied to 1st-semester installment 1. */
    private static function dateOfJoiningFromFirstSemesterReceipt(Student $student, ?StudentBatchEnrollment $firstEnrollment): string
    {
        if ($firstEnrollment === null) {
            return '—';
        }

        $payment = FeePayment::query()
            ->where('student_id', $student->id)
            ->whereNull('voided_at')
            ->whereHas('allocations', function ($query) use ($firstEnrollment): void {
                $query->where('amount', '>', 0)
                    ->whereHas('charge', function ($chargeQuery) use ($firstEnrollment): void {
                        $chargeQuery
                            ->where('enrollment_id', $firstEnrollment->id)
                            ->whereIn('source', ['semester_installment', 'admission_installment'])
                            ->where('meta->installment_index', 0);
                    });
            })
            ->orderBy('paid_on')
            ->orderBy('id')
            ->first();

        return self::formatDate($payment?->paid_on);
    }

    /**
     * Programme length from academic year title, e.g. 2025-2029 → 4 years.
     */
    private static function durationYearsFromAcademicYear(?AcademicYear $year): ?int
    {
        if ($year === null) {
            return null;
        }

        $title = trim((string) $year->title);
        if (preg_match('/^(\d{4})-(\d{4})$/', $title, $matches)) {
            return max(1, (int) $matches[2] - (int) $matches[1]);
        }

        if ($year->starts_on !== null && $year->ends_on !== null) {
            return max(1, (int) $year->starts_on->diffInYears($year->ends_on));
        }

        return null;
    }

    private static function programNameFromLevel(?string $levelName): string
    {
        $levelName = trim((string) $levelName);
        if ($levelName === '') {
            return '—';
        }

        if (preg_match('/^(.+?)\s+Semester\b/i', $levelName, $matches)) {
            return trim($matches[1]);
        }

        return $levelName;
    }

    private static function semesterNumberOnly(?Batch $batch): string
    {
        if ($batch === null) {
            return '—';
        }

        $batch->loadMissing('academicLevel');
        $levelName = trim((string) ($batch->academicLevel?->name ?? ''));

        if ($levelName === '') {
            return '—';
        }

        if (preg_match('/\bSemester\s+([IVXLCDM]+|\d+)\b/i', $levelName, $matches)) {
            $token = strtoupper(trim($matches[1]));
            if (ctype_digit($token)) {
                return SemesterLabel::toRoman((int) $token);
            }

            return $token;
        }

        return '—';
    }

    private static function yearsOfEducationLabel(?int $durationYears): string
    {
        if ($durationYears === null) {
            return '—';
        }

        return $durationYears.' '.($durationYears === 1 ? 'Year' : 'Years');
    }

    private static function timingLabel(?Batch $batch): string
    {
        if ($batch === null) {
            return '—';
        }

        $haystack = strtolower(trim($batch->name.' '.($batch->displayLabel() ?? '')));

        if (str_contains($haystack, 'evening')) {
            return 'Evening';
        }

        if (str_contains($haystack, 'morning')) {
            return 'Morning';
        }

        return 'Morning';
    }

    private static function programStartYear(?Batch $batch): ?int
    {
        if ($batch === null) {
            return null;
        }

        $batch->loadMissing('academicYear');
        $year = $batch->academicYear;
        if ($year === null) {
            return null;
        }

        if ($year->starts_on !== null) {
            return (int) $year->starts_on->format('Y');
        }

        $title = trim((string) $year->title);
        if (preg_match('/^(\d{4})/', $title, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    private static function formatDate(CarbonInterface|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return LmsDate::format($value);
    }
}
