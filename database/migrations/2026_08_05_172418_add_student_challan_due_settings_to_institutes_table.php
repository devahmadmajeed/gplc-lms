<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->string('student_challan_due_mode', 32)->default('student_choice')->after('mid_term_pass_mark');
            $table->date('student_challan_fixed_due_on')->nullable()->after('student_challan_due_mode');
        });
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->dropColumn(['student_challan_due_mode', 'student_challan_fixed_due_on']);
        });
    }
};
