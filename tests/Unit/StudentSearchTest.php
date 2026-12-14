<?php

namespace Tests\Unit;

use App\Models\Student;
use App\Support\StudentSearch;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LawTestData;
use Tests\TestCase;

class StudentSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_apply_to_student_query_matches_roll_without_where_has(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);

        $found = Student::query()
            ->where('institute_id', $student->institute_id)
            ->tap(fn ($query) => StudentSearch::applyToStudentQuery($query, 'A001', [
                'institute_id' => (int) $student->institute_id,
            ]))
            ->pluck('id')
            ->all();

        $this->assertContains($student->id, $found);
    }

    public function test_apply_to_student_query_matches_full_name(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = LawTestData::studentSectionA(1);

        $found = Student::query()
            ->where('institute_id', $student->institute_id)
            ->tap(fn ($query) => StudentSearch::applyToStudentQuery($query, $student->full_name, [
                'institute_id' => (int) $student->institute_id,
            ]))
            ->pluck('id')
            ->all();

        $this->assertContains($student->id, $found);
    }
}
