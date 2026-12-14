<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->index(['institute_id', 'is_active', 'full_name'], 'students_institute_active_name_idx');
            $table->index(['institute_id', 'admission_no'], 'students_institute_admission_no_idx');
        });

        Schema::table('student_batch_enrollments', function (Blueprint $table): void {
            $table->index('roll_no', 'sbe_roll_no_idx');
            $table->index(['student_id', 'roll_no'], 'sbe_student_roll_idx');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->dropIndex('students_institute_active_name_idx');
            $table->dropIndex('students_institute_admission_no_idx');
        });

        Schema::table('student_batch_enrollments', function (Blueprint $table): void {
            $table->dropIndex('sbe_roll_no_idx');
            $table->dropIndex('sbe_student_roll_idx');
        });
    }
};
