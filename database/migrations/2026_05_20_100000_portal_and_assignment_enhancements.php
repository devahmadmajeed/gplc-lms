<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->string('dashboard_video_path', 512)->nullable()->after('brand_challan_stamp_path');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->string('image_path', 512)->nullable()->after('body');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->decimal('max_marks', 7, 2)->nullable()->after('instructions');
            $table->boolean('allow_late_submission')->default(false)->after('max_marks');
            $table->dateTime('late_due_at')->nullable()->after('allow_late_submission');
            $table->boolean('submissions_closed')->default(false)->after('late_due_at');
        });

        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->boolean('is_late')->default(false)->after('submitted_at');
        });

        Schema::create('assignment_allowed_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['assignment_id', 'student_id']);
        });

        Schema::create('assignment_feedback_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::table('batch_subjects', function (Blueprint $table) {
            $table->unsignedSmallInteger('grading_total_assignments')->nullable()->after('teacher_user_id');
            $table->unsignedSmallInteger('grading_total_quizzes')->nullable()->after('grading_total_assignments');
        });

        Schema::create('online_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('zoom_url', 512);
            $table->dateTime('scheduled_at');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_classes');
        Schema::table('batch_subjects', function (Blueprint $table) {
            $table->dropColumn(['grading_total_assignments', 'grading_total_quizzes']);
        });
        Schema::dropIfExists('assignment_feedback_messages');
        Schema::dropIfExists('assignment_allowed_students');
        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->dropColumn('is_late');
        });
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn(['max_marks', 'allow_late_submission', 'late_due_at', 'submissions_closed']);
        });
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
        Schema::table('institutes', function (Blueprint $table) {
            $table->dropColumn('dashboard_video_path');
        });
    }
};
