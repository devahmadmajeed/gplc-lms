<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('attendance_sessions')) {
            return;
        }

        if (! Schema::hasColumn('attendance_sessions', 'session_number')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->unsignedTinyInteger('session_number')->default(1)->after('session_on');
            });
        }

        DB::table('attendance_sessions')->whereNull('session_number')->update(['session_number' => 1]);

        // MySQL may be using the composite unique as the only index supporting
        // the batch_id foreign key. Add a dedicated index before dropping it.
        $this->ensureBatchIdIndex();
        $this->dropUniqueIfExists('attendance_sessions_batch_subject_date_unique');

        if (! $this->indexExists('attendance_sessions', 'attendance_sessions_batch_subject_date_number_unique')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->unique(
                    ['batch_id', 'session_on', 'subject_scope_id', 'session_number'],
                    'attendance_sessions_batch_subject_date_number_unique',
                );
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('attendance_sessions')) {
            return;
        }

        $this->ensureBatchIdIndex();
        $this->dropUniqueIfExists('attendance_sessions_batch_subject_date_number_unique');

        if (! $this->indexExists('attendance_sessions', 'attendance_sessions_batch_subject_date_unique')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->unique(
                    ['batch_id', 'session_on', 'subject_scope_id'],
                    'attendance_sessions_batch_subject_date_unique',
                );
            });
        }

        if (Schema::hasColumn('attendance_sessions', 'session_number')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->dropColumn('session_number');
            });
        }
    }

    private function ensureBatchIdIndex(): void
    {
        // MySQL/MariaDB often drops the single-column batch_id index as "redundant"
        // once a composite unique starting with batch_id exists. The FK still needs
        // some index on batch_id, so recreate one before dropping that unique.
        if ($this->indexExists('attendance_sessions', 'attendance_sessions_batch_id_index')) {
            return;
        }

        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->index('batch_id', 'attendance_sessions_batch_id_index');
        });
    }

    private function dropUniqueIfExists(string $indexName): void
    {
        if (! $this->indexExists('attendance_sessions', $indexName)) {
            return;
        }

        Schema::table('attendance_sessions', function (Blueprint $table) use ($indexName) {
            $table->dropUnique($indexName);
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            $rows = DB::select("PRAGMA index_list('{$table}')");

            return collect($rows)->contains(fn ($row) => ($row->name ?? '') === $indexName);
        }

        if ($driver === 'mysql') {
            $rows = DB::select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$indexName]);

            return count($rows) > 0;
        }

        return false;
    }
};
