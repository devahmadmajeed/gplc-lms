<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_outline_topics', function (Blueprint $table) {
            $table->string('completion_status', 16)->nullable()->after('sort_order');
            $table->text('incomplete_reason')->nullable()->after('completion_status');
        });
    }

    public function down(): void
    {
        Schema::table('course_outline_topics', function (Blueprint $table) {
            $table->dropColumn(['completion_status', 'incomplete_reason']);
        });
    }
};
