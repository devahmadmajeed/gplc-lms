<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->string('roll_number_prefix', 32)->nullable()->after('code');
        });

        if (Schema::hasColumn('institutes', 'code')) {
            DB::table('institutes')
                ->whereNull('roll_number_prefix')
                ->whereNotNull('code')
                ->where('code', '!=', '')
                ->update(['roll_number_prefix' => DB::raw('code')]);
        }
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->dropColumn('roll_number_prefix');
        });
    }
};
