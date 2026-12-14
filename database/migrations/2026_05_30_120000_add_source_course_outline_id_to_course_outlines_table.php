<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_outlines', function (Blueprint $table) {
            $table->foreignId('source_course_outline_id')
                ->nullable()
                ->after('teacher_user_id')
                ->constrained('course_outlines')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('course_outlines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_course_outline_id');
        });
    }
};
