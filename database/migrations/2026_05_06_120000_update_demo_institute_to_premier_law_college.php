<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('institutes')
            ->where('name', 'Demo Institute')
            ->update([
                'name' => 'Premier Law College, Gujranwala',
                'code' => 'PLC',
            ]);
    }

    public function down(): void
    {
        DB::table('institutes')
            ->where('name', 'Premier Law College, Gujranwala')
            ->where('code', 'PLC')
            ->update([
                'name' => 'Demo Institute',
                'code' => 'DEMO',
            ]);
    }
};
