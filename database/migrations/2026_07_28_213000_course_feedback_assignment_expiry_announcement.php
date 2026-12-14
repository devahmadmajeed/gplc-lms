<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_feedback_assignments', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('assigned_at');
            $table->foreignId('announcement_id')
                ->nullable()
                ->after('expires_at')
                ->constrained('announcements')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('course_feedback_assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('announcement_id');
            $table->dropColumn('expires_at');
        });
    }
};
