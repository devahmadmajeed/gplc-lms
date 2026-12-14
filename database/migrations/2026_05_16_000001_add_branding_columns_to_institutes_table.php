<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->string('brand_display_name', 255)->nullable()->after('code');
            $table->string('brand_header_logo_path', 512)->nullable()->after('brand_display_name');
            $table->string('brand_receipt_logo_path', 512)->nullable()->after('brand_header_logo_path');
            $table->string('brand_receipt_stamp_path', 512)->nullable()->after('brand_receipt_logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->dropColumn([
                'brand_display_name',
                'brand_header_logo_path',
                'brand_receipt_logo_path',
                'brand_receipt_stamp_path',
            ]);
        });
    }
};
