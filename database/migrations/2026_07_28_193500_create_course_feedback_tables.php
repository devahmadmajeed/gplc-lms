<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_feedback_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('body', 1000);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['institute_id', 'is_active', 'sort_order'], 'cf_questions_active_idx');
        });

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
        Schema::dropIfExists('course_feedback_questions');
    }
};
