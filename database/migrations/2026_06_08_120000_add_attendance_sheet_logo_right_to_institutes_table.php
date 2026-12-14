<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table): void {
            $table->string('brand_attendance_sheet_logo_right_path', 512)->nullable()->after('brand_attendance_sheet_logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table): void {
            $table->dropColumn('brand_attendance_sheet_logo_right_path');
        });
    }
};
