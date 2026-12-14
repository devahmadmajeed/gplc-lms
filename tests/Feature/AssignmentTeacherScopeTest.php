<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\LawTestData;
use Tests\TestCase;

class AssignmentTeacherScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_only_sees_assignments_for_their_batch_subjects(): void
    {
        $this->seed(DatabaseSeeder::class);
        $batch = LawTestData::batchLlb1SectionA();
        $instituteId = (int) $batch->institute_id;

        $subjectA = (int) DB::table('subjects')->insertGetId([
            'institute_id' => $instituteId,
            'name' => 'Teacher A Subject',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $subjectB = (int) DB::table('subjects')->insertGetId([
            'institute_id' => $instituteId,
            'name' => 'Teacher B Subject',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacherA = User::factory()->teacher()->create(['name' => 'Teacher A']);
        $teacherB = User::factory()->teacher()->create(['name' => 'Teacher B']);

        DB::table('batch_subjects')->insert([
            [
                'batch_id' => $batch->id,
                'subject_id' => $subjectA,
                'teacher_name' => 'Teacher A',
                'teacher_user_id' => $teacherA->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'batch_id' => $batch->id,
                'subject_id' => $subjectB,
                'teacher_name' => 'Teacher B',
                'teacher_user_id' => $teacherB->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $ownAssignment = Assignment::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subjectA,
            'title' => 'Own assignment',
            'due_at' => now()->addDay(),
            'submissions_closed' => false,
        ]);

        Assignment::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subjectB,
            'title' => 'Other teacher assignment',
            'due_at' => now()->addDay(),
            'submissions_closed' => false,
        ]);

        $this->actingAs($teacherA, 'teacher')
            ->get(route('teacher.assignments.index'))
            ->assertOk()
            ->assertSee('Own assignment')
            ->assertDontSee('Other teacher assignment');

        $this->actingAs($teacherA, 'teacher')
            ->get(route('teacher.assignments.roster', $ownAssignment))
            ->assertOk();

        $otherAssignment = Assignment::query()->where('title', 'Other teacher assignment')->firstOrFail();

        $this->actingAs($teacherA, 'teacher')
            ->get(route('teacher.assignments.roster', $otherAssignment))
            ->assertForbidden();
    }
}
