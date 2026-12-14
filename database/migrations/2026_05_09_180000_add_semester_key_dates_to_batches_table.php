<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->date('semester_starts_on')->nullable()->after('is_active');
            $table->date('semester_mid_term_on')->nullable()->after('semester_starts_on');
            $table->date('semester_ends_on')->nullable()->after('semester_mid_term_on');
        });
    }

    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn(['semester_starts_on', 'semester_mid_term_on', 'semester_ends_on']);
        });
    }
};
