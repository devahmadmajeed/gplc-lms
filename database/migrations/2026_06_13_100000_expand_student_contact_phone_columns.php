<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('students')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            return;
        }

        DB::statement('ALTER TABLE students MODIFY student_mobile TEXT NULL');
        DB::statement('ALTER TABLE students MODIFY parent_mobile TEXT NULL');
    }

    public function down(): void
    {
        if (! Schema::hasTable('students')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            return;
        }

        DB::statement('ALTER TABLE students MODIFY student_mobile VARCHAR(32) NULL');
        DB::statement('ALTER TABLE students MODIFY parent_mobile VARCHAR(32) NULL');
    }
};
