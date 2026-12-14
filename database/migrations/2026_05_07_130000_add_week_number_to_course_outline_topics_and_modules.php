<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_outline_topics', function (Blueprint $table) {
            $table->unsignedTinyInteger('week_number')->nullable()->after('title');
        });

        Schema::table('course_outline_modules', function (Blueprint $table) {
            $table->unsignedTinyInteger('week_number')->nullable()->after('title');
        });

        DB::table('course_outline_topics')
            ->whereNull('week_number')
            ->update(['week_number' => 1]);

        $topicWeeks = DB::table('course_outline_topics')
            ->pluck('week_number', 'id')
            ->all();

        DB::table('course_outline_modules')
            ->whereNull('week_number')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($topicWeeks): void {
                foreach ($rows as $row) {
                    $tid = (int) $row->course_outline_topic_id;
                    $wk = isset($topicWeeks[$tid]) ? (int) $topicWeeks[$tid] : 1;

                    DB::table('course_outline_modules')
                        ->where('id', $row->id)
                        ->update(['week_number' => $wk ?: 1]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('course_outline_modules', function (Blueprint $table) {
            $table->dropColumn('week_number');
        });

        Schema::table('course_outline_topics', function (Blueprint $table) {
            $table->dropColumn('week_number');
        });
    }
};
