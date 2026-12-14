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

        if (! Schema::hasColumn('attendance_sessions', 'subject_scope_id')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->unsignedBigInteger('subject_scope_id')->default(0)->after('subject_id');
            });
        }

        DB::statement('UPDATE attendance_sessions SET subject_scope_id = COALESCE(subject_id, 0)');

        $this->removeDuplicateSessions();

        if (! $this->indexExists('attendance_sessions', 'attendance_sessions_batch_subject_date_unique')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->unique(
                    ['batch_id', 'session_on', 'subject_scope_id'],
                    'attendance_sessions_batch_subject_date_unique',
                );
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('attendance_sessions')) {
            return;
        }

        Schema::table('attendance_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('attendance_sessions', 'subject_scope_id')) {
                if ($this->indexExists('attendance_sessions', 'attendance_sessions_batch_subject_date_unique')) {
                    $table->dropUnique('attendance_sessions_batch_subject_date_unique');
                }
                $table->dropColumn('subject_scope_id');
            }
        });
    }

    private function removeDuplicateSessions(): void
    {
        $duplicateGroups = DB::table('attendance_sessions')
            ->select(
                'batch_id',
                'session_on',
                'subject_scope_id',
                DB::raw('COUNT(*) as session_count'),
                DB::raw('MAX(id) as keep_id'),
            )
            ->groupBy('batch_id', 'session_on', 'subject_scope_id')
            ->having('session_count', '>', 1)
            ->get();

        foreach ($duplicateGroups as $group) {
            $idsToDelete = DB::table('attendance_sessions')
                ->where('batch_id', $group->batch_id)
                ->where('session_on', $group->session_on)
                ->where('subject_scope_id', $group->subject_scope_id)
                ->where('id', '!=', $group->keep_id)
                ->pluck('id');

            if ($idsToDelete->isEmpty()) {
                continue;
            }

            DB::table('attendance_entries')
                ->whereIn('attendance_session_id', $idsToDelete)
                ->delete();

            DB::table('attendance_sessions')
                ->whereIn('id', $idsToDelete)
                ->delete();
        }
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
