<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->string('brand_challan_logo_path', 512)->nullable()->after('brand_receipt_stamp_path');
            $table->string('brand_challan_stamp_path', 512)->nullable()->after('brand_challan_logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->dropColumn(['brand_challan_logo_path', 'brand_challan_stamp_path']);
        });
    }
};
