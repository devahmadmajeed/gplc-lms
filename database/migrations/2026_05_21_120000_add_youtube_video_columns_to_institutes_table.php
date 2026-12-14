<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->string('dashboard_youtube_video_id', 32)->nullable()->after('dashboard_video_path');
            $table->json('tutorial_videos_json')->nullable()->after('dashboard_youtube_video_id');
        });
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->dropColumn(['dashboard_youtube_video_id', 'tutorial_videos_json']);
        });
    }
};
