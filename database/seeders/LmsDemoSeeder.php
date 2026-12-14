<?php

namespace Database\Seeders;

use App\Models\AcademicLevel;
use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\Enquiry;
use App\Models\ExamType;
use App\Models\Institute;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\Subject;
use Illuminate\Database\Seeder;

/**
 * Sample dataset so list / profile / transfer screens work after migrate.
 */
class LmsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $institute = Institute::query()->create([
            'name' => 'Premier Law College, Gujranwala',
            'code' => 'PLC',
            'roll_number_prefix' => 'PLC',
        ]);

        $year = AcademicYear::query()->create([
            'institute_id' => $institute->id,
            'title' => '2025-2026',
            'starts_on' => '2025-07-01',
            'ends_on' => '2026-06-30',
            'is_current' => true,
        ]);

        $level10 = AcademicLevel::query()->create([
            'institute_id' => $institute->id,
            'name' => 'Grade 10',
            'sort_order' => 10,
        ]);

        $level11 = AcademicLevel::query()->create([
            'institute_id' => $institute->id,
            'name' => 'Grade 11',
            'sort_order' => 11,
        ]);

        $batch10a = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $level10->id,
            'academic_year_id' => $year->id,
            'semester_term' => 'fall',
            'name' => 'Section A',
            'max_students' => 40,
            'is_active' => true,
        ]);

        $batch10b = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $level10->id,
            'academic_year_id' => $year->id,
            'semester_term' => 'fall',
            'name' => 'Section B',
            'max_students' => 40,
            'is_active' => true,
        ]);

        $batch11a = Batch::query()->create([
            'institute_id' => $institute->id,
            'academic_level_id' => $level11->id,
            'academic_year_id' => $year->id,
            'semester_term' => 'fall',
            'name' => 'Section A',
            'max_students' => 35,
            'is_active' => true,
        ]);

        $subMath = Subject::query()->create([
            'institute_id' => $institute->id,
            'name' => 'Mathematics',
            'code' => 'MATH',
            'sort_order' => 1,
        ]);
        $subEng = Subject::query()->create([
            'institute_id' => $institute->id,
            'name' => 'English',
            'code' => 'ENG',
            'sort_order' => 2,
        ]);
        $subSci = Subject::query()->create([
            'institute_id' => $institute->id,
            'name' => 'Science',
            'code' => 'SCI',
            'sort_order' => 3,
        ]);

        foreach ([$batch10a, $batch10b] as $batch) {
            $batch->subjects()->syncWithoutDetaching([
                $subMath->id => ['teacher_name' => 'Demo Teacher'],
                $subEng->id => ['teacher_name' => null],
                $subSci->id => ['teacher_name' => null],
            ]);
        }

        ExamType::query()->create(['institute_id' => $institute->id, 'name' => 'Mid-term']);
        ExamType::query()->create(['institute_id' => $institute->id, 'name' => 'Final']);

        $students = [
            [
                'full_name' => 'Sara Khan',
                'father_name' => 'Imran Khan',
                'email' => 'sara@example.test',
                'student_mobile' => '03001234567',
                'roll' => '101',
                'batch_id' => $batch10a->id,
            ],
            [
                'full_name' => 'Omar Malik',
                'father_name' => 'Tariq Malik',
                'email' => null,
                'student_mobile' => null,
                'roll' => '102',
                'batch_id' => $batch10a->id,
            ],
            [
                'full_name' => 'Ayesha Noor',
                'father_name' => 'Farhan Noor',
                'email' => 'ayesha@example.test',
                'student_mobile' => '03007654321',
                'roll' => '201',
                'batch_id' => $batch10b->id,
            ],
        ];

        foreach ($students as $row) {
            $student = Student::query()->create([
                'institute_id' => $institute->id,
                'user_id' => null,
                'admission_no' => 'ADM-'.$row['roll'],
                'full_name' => $row['full_name'],
                'father_name' => $row['father_name'],
                'email' => $row['email'],
                'gender' => 'unspecified',
                'student_mobile' => $row['student_mobile'],
                'parent_mobile' => null,
                'is_active' => true,
            ]);

            StudentBatchEnrollment::query()->create([
                'student_id' => $student->id,
                'batch_id' => $row['batch_id'],
                'roll_no' => $row['roll'],
                'enrolled_on' => '2025-08-01',
                'left_on' => null,
                'status' => 'active',
            ]);
        }

        // $batch11a is left empty on purpose — use it as a transfer target in the UI.

        Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Hassan Ali',
            'father_name' => 'Ali Raza',
            'mobile' => '03009998877',
            'email' => 'hassan.parent@example.test',
            'status' => Enquiry::STATUS_NEW,
            'notes' => 'Walk-in; interested in Grade 10.',
        ]);

        Enquiry::query()->create([
            'institute_id' => $institute->id,
            'child_name' => 'Fatima Zahra',
            'father_name' => 'Zahid Hussain',
            'mobile' => null,
            'email' => null,
            'status' => Enquiry::STATUS_CONTACTED,
            'notes' => 'Called back — brochure sent.',
        ]);
    }
}
