<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('announcements', 'is_feedback')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->dropColumn('is_feedback');
            });
        }

        if (! Schema::hasTable('course_feedback_assignments')) {
            Schema::create('course_feedback_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
                $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
                $table->foreignId('academic_level_id')->constrained()->cascadeOnDelete();
                $table->string('title')->nullable();
                $table->boolean('is_open')->default(true);
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('assigned_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['institute_id', 'academic_year_id', 'academic_level_id'],
                    'cf_assignments_semester_unique'
                );
            });
        }

        // Rebuild submissions with assignment_id (no production data expected in v1).
        Schema::dropIfExists('course_feedback_answers');
        Schema::dropIfExists('course_feedback_submissions');

        Schema::create('course_feedback_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_id')->constrained('course_feedback_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('teacher_2_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->unique(['assignment_id', 'student_id', 'subject_id'], 'cf_submissions_unique');
            $table->index(['institute_id', 'subject_id'], 'cf_submissions_subject_idx');
            $table->index(['institute_id', 'teacher_user_id'], 'cf_submissions_teacher_idx');
            $table->index(['institute_id', 'teacher_2_user_id'], 'cf_submissions_teacher2_idx');
        });

        Schema::create('course_feedback_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('course_feedback_submissions')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('course_feedback_questions')->cascadeOnDelete();
            $table->char('choice', 1);
            $table->timestamps();

            $table->unique(['submission_id', 'question_id'], 'cf_answers_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_feedback_answers');
        Schema::dropIfExists('course_feedback_submissions');
        Schema::dropIfExists('course_feedback_assignments');

        Schema::create('course_feedback_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('teacher_2_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->unique(['student_id', 'batch_id', 'subject_id'], 'cf_submissions_unique');
        });

        Schema::create('course_feedback_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('course_feedback_submissions')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('course_feedback_questions')->cascadeOnDelete();
            $table->char('choice', 1);
            $table->timestamps();
            $table->unique(['submission_id', 'question_id'], 'cf_answers_unique');
        });

        if (! Schema::hasColumn('announcements', 'is_feedback')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->boolean('is_feedback')->default(false)->after('type');
            });
        }
    }
};
