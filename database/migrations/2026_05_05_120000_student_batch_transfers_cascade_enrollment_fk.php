<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Allow batches (and enrollments) to be deleted: transfer history rows that reference
 * deleted enrollments are removed with them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_batch_transfers', function (Blueprint $table) {
            $table->dropForeign(['from_enrollment_id']);
            $table->dropForeign(['to_enrollment_id']);
        });

        Schema::table('student_batch_transfers', function (Blueprint $table) {
            $table->foreign('from_enrollment_id')
                ->references('id')
                ->on('student_batch_enrollments')
                ->cascadeOnDelete();

            $table->foreign('to_enrollment_id')
                ->references('id')
                ->on('student_batch_enrollments')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_batch_transfers', function (Blueprint $table) {
            $table->dropForeign(['from_enrollment_id']);
            $table->dropForeign(['to_enrollment_id']);
        });

        Schema::table('student_batch_transfers', function (Blueprint $table) {
            $table->foreign('from_enrollment_id')->constrained('student_batch_enrollments');
            $table->foreign('to_enrollment_id')->constrained('student_batch_enrollments');
        });
    }
};
