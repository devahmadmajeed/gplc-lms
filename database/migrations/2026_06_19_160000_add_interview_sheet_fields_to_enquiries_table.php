<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->string('inter_marks_total', 32)->nullable()->after('lat_status');
            $table->string('english_i_marks_total', 32)->nullable()->after('inter_marks_total');
            $table->string('english_ii_marks_total', 32)->nullable()->after('english_i_marks_total');
            $table->string('lat_marks_total', 32)->nullable()->after('english_ii_marks_total');
            $table->string('father_occupation', 255)->nullable()->after('lat_marks_total');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->dropColumn([
                'inter_marks_total',
                'english_i_marks_total',
                'english_ii_marks_total',
                'lat_marks_total',
                'father_occupation',
            ]);
        });
    }
};
