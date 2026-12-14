<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignment_allowed_students', function (Blueprint $table) {
            $table->dateTime('resubmit_until')->nullable()->after('student_id');
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->string('resource_mode', 16)->default('file')->after('instructions');
            $table->string('link_url', 512)->nullable()->after('resource_mode');
            $table->string('grading_scheme', 32)->default('marks')->after('link_url');
            $table->decimal('max_marks', 7, 2)->nullable()->after('grading_scheme');
            $table->boolean('allow_late_submission')->default(false)->after('max_marks');
            $table->dateTime('late_due_at')->nullable()->after('allow_late_submission');
            $table->boolean('submissions_closed')->default(false)->after('late_due_at');
        });

        Schema::table('quiz_submissions', function (Blueprint $table) {
            $table->string('grade_label', 32)->nullable()->after('marks');
        });

        Schema::create('quiz_allowed_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->dateTime('resubmit_until')->nullable();
            $table->timestamps();
            $table->unique(['quiz_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_allowed_students');

        Schema::table('quiz_submissions', function (Blueprint $table) {
            $table->dropColumn('grade_label');
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn([
                'resource_mode',
                'link_url',
                'grading_scheme',
                'max_marks',
                'allow_late_submission',
                'late_due_at',
                'submissions_closed',
            ]);
        });

        Schema::table('assignment_allowed_students', function (Blueprint $table) {
            $table->dropColumn('resubmit_until');
        });
    }
};
