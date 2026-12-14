<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->string('grading_scheme', 32)->default('marks')->after('max_marks');
        });

        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->string('grade_label', 32)->nullable()->after('marks');
        });

        Schema::table('assignment_feedback_messages', function (Blueprint $table) {
            $table->string('attachment_path', 512)->nullable()->after('body');
            $table->string('attachment_name', 255)->nullable()->after('attachment_path');
        });
    }

    public function down(): void
    {
        Schema::table('assignment_feedback_messages', function (Blueprint $table) {
            $table->dropColumn(['attachment_path', 'attachment_name']);
        });

        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->dropColumn('grade_label');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn('grading_scheme');
        });
    }
};
