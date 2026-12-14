<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dual teachers: separate course outlines, important study materials, and attendance
 * per teacher (same pattern as assignments / sessional marksheets).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->isolateCourseOutlines();
        $this->isolateImportantStudyMaterials();
        $this->isolateAttendanceSessions();
    }

    public function down(): void
    {
        // Intentionally irreversible: collapsing per-teacher rows would lose data.
    }

    private function isolateCourseOutlines(): void
    {
        if (! Schema::hasTable('course_outlines')) {
            return;
        }

        // MySQL may use the composite unique as the supporting index for batch_id / subject_id FKs.
        Schema::table('course_outlines', function (Blueprint $table): void {
            if (! $this->indexExists('course_outlines', 'course_outlines_batch_id_index')) {
                $table->index('batch_id', 'course_outlines_batch_id_index');
            }
            if (! $this->indexExists('course_outlines', 'course_outlines_subject_id_index')) {
                $table->index('subject_id', 'course_outlines_subject_id_index');
            }
            if (! $this->indexExists('course_outlines', 'course_outlines_teacher_user_id_index')) {
                $table->index('teacher_user_id', 'course_outlines_teacher_user_id_index');
            }
        });

        $this->dropUniqueIfExists('course_outlines', 'course_outlines_batch_id_subject_id_unique');

        // Stamp missing owners from primary batch_subjects teacher.
        if (Schema::hasColumn('course_outlines', 'teacher_user_id')) {
            $rows = DB::table('course_outlines')->whereNull('teacher_user_id')->get(['id', 'batch_id', 'subject_id']);
            foreach ($rows as $row) {
                $teacherId = DB::table('batch_subjects')
                    ->where('batch_id', $row->batch_id)
                    ->where('subject_id', $row->subject_id)
                    ->value('teacher_user_id');
                if ($teacherId) {
                    DB::table('course_outlines')->where('id', $row->id)->update(['teacher_user_id' => $teacherId]);
                }
            }
        }

        if (! $this->indexExists('course_outlines', 'course_outlines_batch_subject_teacher_unique')) {
            Schema::table('course_outlines', function (Blueprint $table) {
                $table->unique(
                    ['batch_id', 'subject_id', 'teacher_user_id'],
                    'course_outlines_batch_subject_teacher_unique',
                );
            });
        }
    }

    private function isolateImportantStudyMaterials(): void
    {
        if (! Schema::hasTable('important_study_materials')) {
            return;
        }

        Schema::table('important_study_materials', function (Blueprint $table): void {
            if (! $this->indexExists('important_study_materials', 'ism_batch_id_index')) {
                $table->index('batch_id', 'ism_batch_id_index');
            }
            if (! $this->indexExists('important_study_materials', 'ism_subject_id_index')) {
                $table->index('subject_id', 'ism_subject_id_index');
            }
            if (! $this->indexExists('important_study_materials', 'ism_teacher_user_id_index')) {
                $table->index('teacher_user_id', 'ism_teacher_user_id_index');
            }
        });

        $this->dropUniqueIfExists('important_study_materials', 'ism_batch_subject_unique');
        $this->dropUniqueIfExists('important_study_materials', 'important_study_materials_batch_id_subject_id_unique');

        if (Schema::hasColumn('important_study_materials', 'teacher_user_id')) {
            $rows = DB::table('important_study_materials')->whereNull('teacher_user_id')->get(['id', 'batch_id', 'subject_id']);
            foreach ($rows as $row) {
                $teacherId = DB::table('batch_subjects')
                    ->where('batch_id', $row->batch_id)
                    ->where('subject_id', $row->subject_id)
                    ->value('teacher_user_id');
                if ($teacherId) {
                    DB::table('important_study_materials')->where('id', $row->id)->update(['teacher_user_id' => $teacherId]);
                }
            }
        }

        if (! $this->indexExists('important_study_materials', 'ism_batch_subject_teacher_unique')) {
            Schema::table('important_study_materials', function (Blueprint $table) {
                $table->unique(
                    ['batch_id', 'subject_id', 'teacher_user_id'],
                    'ism_batch_subject_teacher_unique',
                );
            });
        }
    }

    private function isolateAttendanceSessions(): void
    {
        if (! Schema::hasTable('attendance_sessions')) {
            return;
        }

        if (! Schema::hasColumn('attendance_sessions', 'created_by_user_id')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->unsignedBigInteger('created_by_user_id')->default(0)->after('session_number');
            });
        }

        Schema::table('attendance_sessions', function (Blueprint $table): void {
            if (! $this->indexExists('attendance_sessions', 'attendance_sessions_batch_id_index')) {
                $table->index('batch_id', 'attendance_sessions_batch_id_index');
            }
        });

        // Backfill from primary subject teacher when possible.
        $sessions = DB::table('attendance_sessions')
            ->where(function ($q): void {
                $q->whereNull('created_by_user_id')->orWhere('created_by_user_id', 0);
            })
            ->get(['id', 'batch_id', 'subject_id']);

        foreach ($sessions as $session) {
            $teacherId = 0;
            if ($session->subject_id) {
                $teacherId = (int) (DB::table('batch_subjects')
                    ->where('batch_id', $session->batch_id)
                    ->where('subject_id', $session->subject_id)
                    ->value('teacher_user_id') ?? 0);
            }
            DB::table('attendance_sessions')->where('id', $session->id)->update([
                'created_by_user_id' => $teacherId,
            ]);
        }

        $this->dropUniqueIfExists('attendance_sessions', 'attendance_sessions_batch_subject_date_number_unique');

        if (! $this->indexExists('attendance_sessions', 'attendance_sessions_batch_subject_date_number_teacher_unique')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->unique(
                    ['batch_id', 'session_on', 'subject_scope_id', 'session_number', 'created_by_user_id'],
                    'attendance_sessions_batch_subject_date_number_teacher_unique',
                );
            });
        }
    }

    private function dropUniqueIfExists(string $table, string $indexName): void
    {
        if (! $this->indexExists($table, $indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($indexName): void {
            $blueprint->dropUnique($indexName);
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
