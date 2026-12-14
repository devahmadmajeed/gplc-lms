<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->string('brand_landing_logo_path', 512)->nullable()->after('brand_header_logo_path');
            $table->unsignedSmallInteger('brand_landing_logo_width_px')->default(180)->after('brand_landing_logo_path');
            $table->string('brand_landing_background_path', 512)->nullable()->after('brand_landing_logo_width_px');
            $table->unsignedTinyInteger('brand_landing_background_blur_percent')->default(12)->after('brand_landing_background_path');
            $table->unsignedTinyInteger('brand_landing_background_overlay_opacity_percent')->default(50)->after('brand_landing_background_blur_percent');
        });
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->dropColumn([
                'brand_landing_logo_path',
                'brand_landing_logo_width_px',
                'brand_landing_background_path',
                'brand_landing_background_blur_percent',
                'brand_landing_background_overlay_opacity_percent',
            ]);
        });
    }
};
