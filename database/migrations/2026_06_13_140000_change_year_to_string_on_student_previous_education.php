<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_previous_education')) {
            return;
        }

        Schema::table('student_previous_education', function (Blueprint $table) {
            if (Schema::hasColumn('student_previous_education', 'year')) {
                $table->string('year', 32)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('student_previous_education')) {
            return;
        }

        Schema::table('student_previous_education', function (Blueprint $table) {
            if (Schema::hasColumn('student_previous_education', 'year')) {
                $table->unsignedSmallInteger('year')->nullable()->change();
            }
        });
    }
};
