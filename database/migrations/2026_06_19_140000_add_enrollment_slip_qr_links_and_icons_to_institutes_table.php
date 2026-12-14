<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table): void {
            $table->string('brand_lms_qr_url', 512)->nullable()->after('brand_lms_qr_path');
            $table->string('brand_lms_qr_icon_path')->nullable()->after('brand_lms_qr_url');
            $table->string('brand_whatsapp_channel_qr_url', 512)->nullable()->after('brand_whatsapp_channel_qr_path');
            $table->string('brand_whatsapp_channel_qr_icon_path')->nullable()->after('brand_whatsapp_channel_qr_url');
        });
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table): void {
            $table->dropColumn([
                'brand_lms_qr_url',
                'brand_lms_qr_icon_path',
                'brand_whatsapp_channel_qr_url',
                'brand_whatsapp_channel_qr_icon_path',
            ]);
        });
    }
};
