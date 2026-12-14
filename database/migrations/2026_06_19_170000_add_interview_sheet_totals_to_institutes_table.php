<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->string('interview_sheet_inter_total', 16)->nullable()->after('brand_contact_email');
            $table->string('interview_sheet_english_i_total', 16)->nullable()->after('interview_sheet_inter_total');
            $table->string('interview_sheet_english_ii_total', 16)->nullable()->after('interview_sheet_english_i_total');
            $table->string('interview_sheet_lat_total', 16)->nullable()->after('interview_sheet_english_ii_total');
        });
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->dropColumn([
                'interview_sheet_inter_total',
                'interview_sheet_english_i_total',
                'interview_sheet_english_ii_total',
                'interview_sheet_lat_total',
            ]);
        });
    }
};
