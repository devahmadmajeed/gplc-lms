<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            if (! Schema::hasColumn('announcements', 'type')) {
                $table->string('type', 32)->default('students')->after('title');
            }
        });

        if (Schema::hasColumn('announcements', 'type')) {
            DB::table('announcements')->whereNull('type')->orWhere('type', '')->update(['type' => 'students']);
        }
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            if (Schema::hasColumn('announcements', 'type')) {
                $table->dropColumn('type');
            }
        });
    }
};
