<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sessional_marksheets') && ! $this->hasIndex('sessional_marksheets', 'sessional_ms_batch_subject_unique')) {
            Schema::table('sessional_marksheets', function (Blueprint $table) {
                $table->unique(['batch_id', 'subject_id'], 'sessional_ms_batch_subject_unique');
            });
        }

        if (Schema::hasTable('sessional_marksheet_entries') && ! $this->hasIndex('sessional_marksheet_entries', 'sessional_ms_entry_student_unique')) {
            Schema::table('sessional_marksheet_entries', function (Blueprint $table) {
                $table->unique(['sessional_marksheet_id', 'student_id'], 'sessional_ms_entry_student_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sessional_marksheet_entries')) {
            Schema::table('sessional_marksheet_entries', function (Blueprint $table) {
                $table->dropUnique('sessional_ms_entry_student_unique');
            });
        }

        if (Schema::hasTable('sessional_marksheets')) {
            Schema::table('sessional_marksheets', function (Blueprint $table) {
                $table->dropUnique('sessional_ms_batch_subject_unique');
            });
        }
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            $rows = DB::select("PRAGMA index_list('{$table}')");

            return collect($rows)->contains(fn ($row) => ($row->name ?? '') === $indexName);
        }

        $rows = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);

        return $rows !== [];
    }
};
