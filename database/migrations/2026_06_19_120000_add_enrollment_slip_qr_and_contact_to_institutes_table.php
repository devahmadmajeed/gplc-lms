<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table): void {
            $table->string('brand_lms_qr_path')->nullable()->after('brand_challan_stamp_path');
            $table->string('brand_whatsapp_channel_qr_path')->nullable()->after('brand_lms_qr_path');
            $table->string('brand_contact_phone', 64)->nullable()->after('brand_whatsapp_channel_qr_path');
            $table->string('brand_contact_website', 255)->nullable()->after('brand_contact_phone');
            $table->string('brand_contact_email', 255)->nullable()->after('brand_contact_website');
        });
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table): void {
            $table->dropColumn([
                'brand_lms_qr_path',
                'brand_whatsapp_channel_qr_path',
                'brand_contact_phone',
                'brand_contact_website',
                'brand_contact_email',
            ]);
        });
    }
};
