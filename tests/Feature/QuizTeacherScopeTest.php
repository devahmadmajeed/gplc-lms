<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\LawTestData;
use Tests\TestCase;

class QuizTeacherScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_only_sees_quizzes_for_their_batch_subjects(): void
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

        $ownQuiz = Quiz::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subjectA,
            'title' => 'Own quiz',
            'scheduled_at' => now()->addDay(),
            'submissions_closed' => false,
        ]);

        Quiz::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $subjectB,
            'title' => 'Other teacher quiz',
            'scheduled_at' => now()->addDay(),
            'submissions_closed' => false,
        ]);

        $this->actingAs($teacherA, 'teacher')
            ->get(route('teacher.quizzes.index'))
            ->assertOk()
            ->assertSee('Own quiz')
            ->assertDontSee('Other teacher quiz');

        $this->actingAs($teacherA, 'teacher')
            ->get(route('teacher.quizzes.roster', $ownQuiz))
            ->assertOk();

        $otherQuiz = Quiz::query()->where('title', 'Other teacher quiz')->firstOrFail();

        $this->actingAs($teacherA, 'teacher')
            ->get(route('teacher.quizzes.roster', $otherQuiz))
            ->assertForbidden();
    }
}
