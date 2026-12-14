<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Core tables for students + batch enrollments + transfers.
 * Matches the project SQL spec closely; uses strings instead of MySQL ENUM for portability.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institutes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 32)->nullable();
            $table->timestamps();
        });

        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('title', 128);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_current')->default(false);
            $table->timestamps();
        });

        Schema::create('academic_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('name', 128);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_level_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name', 128);
            $table->unsignedInteger('max_students')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('admission_no', 64)->nullable();
            $table->string('full_name');
            $table->string('father_name');
            $table->string('email')->nullable();
            $table->string('gender', 32)->default('unspecified');
            $table->date('date_of_birth')->nullable();
            $table->string('student_mobile', 32)->nullable();
            $table->string('parent_mobile', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('student_batch_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->string('roll_no', 32);
            $table->date('enrolled_on');
            $table->date('left_on')->nullable();
            $table->string('status', 32)->default('active');
            $table->timestamps();

            $table->unique(['batch_id', 'roll_no']);
        });

        Schema::create('student_batch_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_enrollment_id')->constrained('student_batch_enrollments')->cascadeOnDelete();
            $table->foreignId('to_enrollment_id')->constrained('student_batch_enrollments')->cascadeOnDelete();
            $table->timestamp('transferred_at')->useCurrent();
            $table->text('reason')->nullable();
            $table->foreignId('performed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_batch_transfers');
        Schema::dropIfExists('student_batch_enrollments');
        Schema::dropIfExists('students');
        Schema::dropIfExists('batches');
        Schema::dropIfExists('academic_levels');
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('institutes');
    }
};
