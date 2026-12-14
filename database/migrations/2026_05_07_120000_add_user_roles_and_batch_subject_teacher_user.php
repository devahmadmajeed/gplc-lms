<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 32)->default('admin')->after('password');
        });

        DB::table('users')->update(['role' => 'admin']);

        Schema::table('batch_subjects', function (Blueprint $table) {
            $table->foreignId('teacher_user_id')->nullable()->after('teacher_name')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('batch_subjects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('teacher_user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
