<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batch_subjects', function (Blueprint $table) {
            if (! Schema::hasColumn('batch_subjects', 'teacher_2_user_id')) {
                $table->foreignId('teacher_2_user_id')
                    ->nullable()
                    ->after('teacher_user_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });

        if (! Schema::hasColumn('assignments', 'created_by_user_id')) {
            Schema::table('assignments', function (Blueprint $table) {
                $table->foreignId('created_by_user_id')
                    ->nullable()
                    ->after('batch_id')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('quizzes', 'created_by_user_id')) {
            Schema::table('quizzes', function (Blueprint $table) {
                $table->foreignId('created_by_user_id')
                    ->nullable()
                    ->after('batch_id')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        // Backfill assignment/quiz ownership to the primary subject teacher when possible.
        if (Schema::hasColumn('assignments', 'created_by_user_id')) {
            DB::table('assignments')
                ->whereNull('created_by_user_id')
                ->whereNotNull('subject_id')
                ->orderBy('id')
                ->chunkById(100, function ($rows): void {
                    foreach ($rows as $row) {
                        $teacherId = DB::table('batch_subjects')
                            ->where('batch_id', $row->batch_id)
                            ->where('subject_id', $row->subject_id)
                            ->value('teacher_user_id');
                        if ($teacherId) {
                            DB::table('assignments')->where('id', $row->id)->update([
                                'created_by_user_id' => $teacherId,
                            ]);
                        }
                    }
                });
        }

        if (Schema::hasColumn('quizzes', 'created_by_user_id')) {
            DB::table('quizzes')
                ->whereNull('created_by_user_id')
                ->whereNotNull('subject_id')
                ->orderBy('id')
                ->chunkById(100, function ($rows): void {
                    foreach ($rows as $row) {
                        $teacherId = DB::table('batch_subjects')
                            ->where('batch_id', $row->batch_id)
                            ->where('subject_id', $row->subject_id)
                            ->value('teacher_user_id');
                        if ($teacherId) {
                            DB::table('quizzes')->where('id', $row->id)->update([
                                'created_by_user_id' => $teacherId,
                            ]);
                        }
                    }
                });
        }

        Schema::table('sessional_marksheets', function (Blueprint $table) {
            if (! Schema::hasColumn('sessional_marksheets', 'owner_teacher_user_id')) {
                $table->unsignedBigInteger('owner_teacher_user_id')->default(0)->after('subject_id');
            }
            if (! Schema::hasColumn('sessional_marksheets', 'is_final')) {
                $table->boolean('is_final')->default(false)->after('owner_teacher_user_id');
            }
            if (! Schema::hasColumn('sessional_marksheets', 'finalized_at')) {
                $table->timestamp('finalized_at')->nullable()->after('is_final');
            }
            if (! Schema::hasColumn('sessional_marksheets', 'finalized_by_user_id')) {
                $table->foreignId('finalized_by_user_id')
                    ->nullable()
                    ->after('finalized_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });

        // Existing sheets become the admin final sheet for that batch+subject.
        if (Schema::hasColumn('sessional_marksheets', 'is_final')) {
            DB::table('sessional_marksheets')
                ->where('is_final', false)
                ->where('owner_teacher_user_id', 0)
                ->update([
                    'is_final' => true,
                ]);
        }

        // Ensure FK columns have their own indexes before dropping the composite unique.
        if ($this->hasIndex('sessional_marksheets', 'sessional_ms_batch_subject_unique')) {
            if (! $this->hasIndex('sessional_marksheets', 'sessional_marksheets_batch_id_index')) {
                Schema::table('sessional_marksheets', function (Blueprint $table) {
                    $table->index('batch_id', 'sessional_marksheets_batch_id_index');
                });
            }
            if (! $this->hasIndex('sessional_marksheets', 'sessional_marksheets_subject_id_index')
                && ! $this->hasIndex('sessional_marksheets', 'sessional_marksheets_subject_id_foreign')) {
                Schema::table('sessional_marksheets', function (Blueprint $table) {
                    $table->index('subject_id', 'sessional_marksheets_subject_id_index');
                });
            }

            Schema::table('sessional_marksheets', function (Blueprint $table) {
                $table->dropUnique('sessional_ms_batch_subject_unique');
            });
        }

        if (! $this->hasIndex('sessional_marksheets', 'sessional_ms_batch_subject_owner_unique')) {
            Schema::table('sessional_marksheets', function (Blueprint $table) {
                $table->unique(
                    ['batch_id', 'subject_id', 'owner_teacher_user_id'],
                    'sessional_ms_batch_subject_owner_unique'
                );
            });
        }
    }

    public function down(): void
    {
        if ($this->hasIndex('sessional_marksheets', 'sessional_ms_batch_subject_owner_unique')) {
            Schema::table('sessional_marksheets', function (Blueprint $table) {
                $table->dropUnique('sessional_ms_batch_subject_owner_unique');
            });
        }

        $keepIds = DB::table('sessional_marksheets')
            ->select(DB::raw('MIN(id) as id'))
            ->groupBy('batch_id', 'subject_id')
            ->pluck('id');
        DB::table('sessional_marksheets')->whereNotIn('id', $keepIds)->delete();

        if (! $this->hasIndex('sessional_marksheets', 'sessional_ms_batch_subject_unique')) {
            Schema::table('sessional_marksheets', function (Blueprint $table) {
                $table->unique(['batch_id', 'subject_id'], 'sessional_ms_batch_subject_unique');
            });
        }

        Schema::table('sessional_marksheets', function (Blueprint $table) {
            if (Schema::hasColumn('sessional_marksheets', 'finalized_by_user_id')) {
                $table->dropConstrainedForeignId('finalized_by_user_id');
            }
            foreach (['owner_teacher_user_id', 'is_final', 'finalized_at'] as $column) {
                if (Schema::hasColumn('sessional_marksheets', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        if (Schema::hasColumn('quizzes', 'created_by_user_id')) {
            Schema::table('quizzes', function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by_user_id');
            });
        }

        if (Schema::hasColumn('assignments', 'created_by_user_id')) {
            Schema::table('assignments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by_user_id');
            });
        }

        if (Schema::hasColumn('batch_subjects', 'teacher_2_user_id')) {
            Schema::table('batch_subjects', function (Blueprint $table) {
                $table->dropConstrainedForeignId('teacher_2_user_id');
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
