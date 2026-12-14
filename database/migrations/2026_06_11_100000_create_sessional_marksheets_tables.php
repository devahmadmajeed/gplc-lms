<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sessional_marksheets') && Schema::hasTable('sessional_marksheet_entries')) {
            return;
        }

        if (! Schema::hasTable('sessional_marksheets')) {
        Schema::create('sessional_marksheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date_from');
            $table->date('date_to');
            $table->decimal('total_assignment_1', 8, 2);
            $table->decimal('total_assignment_2', 8, 2);
            $table->decimal('total_quiz_1', 8, 2);
            $table->decimal('total_quiz_2', 8, 2);
            $table->decimal('total_presentation', 8, 2);
            $table->decimal('total_mid_term', 8, 2);
            $table->timestamps();

            $table->unique(['batch_id', 'subject_id'], 'sessional_ms_batch_subject_unique');
        });
        }

        if (! Schema::hasTable('sessional_marksheet_entries')) {
        Schema::create('sessional_marksheet_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sessional_marksheet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->decimal('obtained_assignment_1', 8, 2)->nullable();
            $table->decimal('obtained_assignment_2', 8, 2)->nullable();
            $table->decimal('obtained_quiz_1', 8, 2)->nullable();
            $table->decimal('obtained_quiz_2', 8, 2)->nullable();
            $table->decimal('obtained_presentation', 8, 2)->nullable();
            $table->decimal('obtained_mid_term', 8, 2)->nullable();
            $table->decimal('attendance_pct', 5, 1)->nullable();
            $table->json('cells')->nullable();
            $table->decimal('total_weighted', 6, 2)->nullable();
            $table->timestamps();

            $table->unique(['sessional_marksheet_id', 'student_id'], 'sessional_ms_entry_student_unique');
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sessional_marksheet_entries');
        Schema::dropIfExists('sessional_marksheets');
    }
};
