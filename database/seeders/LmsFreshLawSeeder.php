<?php

namespace Database\Seeders;

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\Institute;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use Illuminate\Database\Seeder;

/**
 * Minimal production-style dataset: one institute, one academic year,
 * LLB Semester 1 Section A + B (50 + 50 students), empty LLB Semester 2 Section A for transfers.
 *
 * No teachers, subjects, exam types, enquiries, or fee rows — use migrate:fresh --seed for a clean slate.
 */
class LmsFreshLawSeeder extends Seeder
{
    public const INSTITUTE_NAME = 'Premier Law College, Gujranwala';

    public const YEAR_TITLE = '2025-2029';

    public const LEVEL_LLB1 = 'LLB Semester 1';

    public const LEVEL_LLB2 = 'LLB Semester 2';

    public const STUDENTS_PER_SECTION = 50;

    public function run(): void
    {
        $institute = Institute::query()->create([
            'name' => self::INSTITUTE_NAME,
            'code' => 'PLC',
            'roll_number_prefix' => 'PLC',
        ]);

        $year = AcademicYear::query()->create([
            'institute_id' => $institute->id,
            'title' => self::YEAR_TITLE,
            'starts_on' => '2025-07-01',
            'ends_on' => '2029-06-30',
            'is_current' => true,
        ]);

        $levelLlb1 = AcademicLevel::query()->create([
            'institute_id' => $institute->id,
            'name' => self::LEVEL_LLB1,
            'sort_order' => 10,
        ]);

        $levelLlb2 = AcademicLevel::query()->create([
            'institute_id' => $institute->id,
            'name' => self::LEVEL_LLB2,
            'sort_order' => 20,
        ]);

        $batch1A = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $levelLlb1->id,
            'academic_year_id' => $year->id,
            'semester_term' => 'fall',
            'name' => 'Section A',
            'max_students' => 120,
            'is_active' => true,
        ]);

        $batch1B = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $levelLlb1->id,
            'academic_year_id' => $year->id,
            'semester_term' => 'fall',
            'name' => 'Section B',
            'max_students' => 120,
            'is_active' => true,
        ]);

        Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $levelLlb2->id,
            'academic_year_id' => $year->id,
            'semester_term' => 'fall',
            'name' => 'Section A',
            'max_students' => 120,
            'is_active' => true,
        ]);

        for ($i = 1; $i <= self::STUDENTS_PER_SECTION; $i++) {
            $this->createStudentInBatch($institute->id, $batch1A->id, 'A', $i);
        }

        for ($i = 1; $i <= self::STUDENTS_PER_SECTION; $i++) {
            $this->createStudentInBatch($institute->id, $batch1B->id, 'B', $i);
        }
    }

    private function createStudentInBatch(int $instituteId, int $batchId, string $sectionLetter, int $index): void
    {
        $roll = $sectionLetter.str_pad((string) $index, 3, '0', STR_PAD_LEFT);
        $name = 'LLB Student '.$sectionLetter.' '.str_pad((string) $index, 3, '0', STR_PAD_LEFT);

        $student = Student::query()->create([
            'institute_id' => $instituteId,
            'user_id' => null,
            'admission_no' => 'ADM-'.$roll,
            'full_name' => $name,
            'father_name' => 'Guardian '.$roll,
            'email' => null,
            'gender' => 'unspecified',
            'student_mobile' => null,
            'parent_mobile' => null,
            'is_active' => true,
        ]);

        StudentBatchEnrollment::query()->create([
            'student_id' => $student->id,
            'batch_id' => $batchId,
            'roll_no' => $roll,
            'enrolled_on' => '2025-08-01',
            'left_on' => null,
            'status' => 'active',
        ]);
    }
}
