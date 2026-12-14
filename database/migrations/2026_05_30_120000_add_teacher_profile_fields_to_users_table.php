<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->date('date_of_joining')->nullable()->after('picture_path');
            $table->string('gender', 32)->nullable()->after('date_of_joining');
            $table->string('phone', 32)->nullable()->after('gender');
            $table->string('father_name')->nullable()->after('phone');
            $table->string('cnic', 32)->nullable()->after('father_name');
            $table->date('date_of_birth')->nullable()->after('cnic');
            $table->json('teacher_academic_info')->nullable()->after('date_of_birth');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'date_of_joining',
                'gender',
                'phone',
                'father_name',
                'cnic',
                'date_of_birth',
                'teacher_academic_info',
            ]);
        });
    }
};
