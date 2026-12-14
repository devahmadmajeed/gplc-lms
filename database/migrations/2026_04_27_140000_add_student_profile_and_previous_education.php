<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('cnic', 32)->nullable()->after('date_of_birth');
            $table->text('address')->nullable()->after('parent_mobile');
            $table->string('reference_note', 512)->nullable()->after('address');
            $table->string('picture_path', 512)->nullable()->after('reference_note');
        });

        Schema::create('student_previous_education', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('degree', 255)->nullable();
            $table->string('institute_name', 255);
            $table->string('completion_status', 64)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('grade_or_marks', 64)->nullable();
            $table->string('roll_no', 64)->nullable();
            $table->string('reg_no', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_previous_education');

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['cnic', 'address', 'reference_note', 'picture_path']);
        });
    }
};
