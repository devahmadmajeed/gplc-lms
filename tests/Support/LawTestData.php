<?php

namespace Tests\Support;

use App\Models\Batch;
use App\Models\Student;
use Database\Seeders\LmsFreshLawSeeder;

/**
 * Helpers for feature tests after {@see LmsFreshLawSeeder}.
 */
final class LawTestData
{
    public static function batchLlb1SectionA(): Batch
    {
        return Batch::query()
            ->where('name', 'Section A')
            ->whereHas('academicLevel', fn ($q) => $q->where('name', 'LLB Semester 1'))
            ->firstOrFail();
    }

    public static function batchLlb1SectionB(): Batch
    {
        return Batch::query()
            ->where('name', 'Section B')
            ->whereHas('academicLevel', fn ($q) => $q->where('name', 'LLB Semester 1'))
            ->firstOrFail();
    }

    public static function batchLlb2SectionA(): Batch
    {
        return Batch::query()
            ->where('name', 'Section A')
            ->whereHas('academicLevel', fn ($q) => $q->where('name', 'LLB Semester 2'))
            ->firstOrFail();
    }

    public static function studentSectionA(int $indexOneBased): Student
    {
        $roll = 'A'.str_pad((string) $indexOneBased, 3, '0', STR_PAD_LEFT);

        return Student::query()
            ->whereHas('enrollments', fn ($q) => $q->where('roll_no', $roll)->where('status', 'active'))
            ->firstOrFail();
    }

    public static function studentSectionB(int $indexOneBased): Student
    {
        $roll = 'B'.str_pad((string) $indexOneBased, 3, '0', STR_PAD_LEFT);

        return Student::query()
            ->whereHas('enrollments', fn ($q) => $q->where('roll_no', $roll)->where('status', 'active'))
            ->firstOrFail();
    }
}
