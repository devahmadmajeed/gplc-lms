<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One submission per teacher on a course (dual-teacher subjects need two).
        DB::table('course_feedback_answers')->delete();
        DB::table('course_feedback_submissions')->delete();

        Schema::table('course_feedback_submissions', function (Blueprint $table) {
            // MySQL uses cf_submissions_unique as the supporting index for this FK.
            $table->dropForeign(['assignment_id']);
        });

        Schema::table('course_feedback_submissions', function (Blueprint $table) {
            $table->dropUnique('cf_submissions_unique');
        });

        Schema::table('course_feedback_submissions', function (Blueprint $table) {
            $table->unique(
                ['assignment_id', 'student_id', 'subject_id', 'teacher_user_id'],
                'cf_submissions_unique'
            );
            $table->foreign('assignment_id')
                ->references('id')
                ->on('course_feedback_assignments')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('course_feedback_submissions', function (Blueprint $table) {
            $table->dropForeign(['assignment_id']);
        });

        Schema::table('course_feedback_submissions', function (Blueprint $table) {
            $table->dropUnique('cf_submissions_unique');
        });

        Schema::table('course_feedback_submissions', function (Blueprint $table) {
            $table->unique(['assignment_id', 'student_id', 'subject_id'], 'cf_submissions_unique');
            $table->foreign('assignment_id')
                ->references('id')
                ->on('course_feedback_assignments')
                ->cascadeOnDelete();
        });
    }
};
