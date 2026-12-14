<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('matric_status', 32)->nullable()->after('notes');
            $table->string('inter_status', 32)->nullable()->after('matric_status');
            $table->string('lat_status', 32)->nullable()->after('inter_status');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropColumn(['matric_status', 'inter_status', 'lat_status']);
        });
    }
};
