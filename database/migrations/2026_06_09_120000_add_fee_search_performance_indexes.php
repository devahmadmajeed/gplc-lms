<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->index(['institute_id', 'is_active'], 'students_institute_active_idx');
        });

        Schema::table('student_batch_enrollments', function (Blueprint $table): void {
            $table->index(['student_id', 'status', 'left_on'], 'sbe_student_status_left_idx');
            $table->index(['batch_id', 'status', 'left_on'], 'sbe_batch_status_left_idx');
        });

        Schema::table('fee_charges', function (Blueprint $table): void {
            $table->index(['student_id', 'status', 'due_on'], 'fee_charges_student_status_due_idx');
        });

        Schema::table('fee_payments', function (Blueprint $table): void {
            $table->index(['institute_id', 'voided_at', 'paid_on'], 'fee_payments_institute_void_paid_idx');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->dropIndex('students_institute_active_idx');
        });

        Schema::table('student_batch_enrollments', function (Blueprint $table): void {
            $table->dropIndex('sbe_student_status_left_idx');
            $table->dropIndex('sbe_batch_status_left_idx');
        });

        Schema::table('fee_charges', function (Blueprint $table): void {
            $table->dropIndex('fee_charges_student_status_due_idx');
        });

        Schema::table('fee_payments', function (Blueprint $table): void {
            $table->dropIndex('fee_payments_institute_void_paid_idx');
        });
    }
};
