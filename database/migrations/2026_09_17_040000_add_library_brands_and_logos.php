<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('institutes')) {
            Schema::table('institutes', function (Blueprint $table) {
                if (! Schema::hasColumn('institutes', 'brand_library_premier_logo_path')) {
                    $table->string('brand_library_premier_logo_path', 512)->nullable()->after('brand_header_logo_path');
                }
                if (! Schema::hasColumn('institutes', 'brand_library_global_logo_path')) {
                    $table->string('brand_library_global_logo_path', 512)->nullable()->after('brand_library_premier_logo_path');
                }
            });
        }

        if (Schema::hasTable('library_categories')) {
            Schema::table('library_categories', function (Blueprint $table) {
                if (! Schema::hasColumn('library_categories', 'library_brand')) {
                    $table->string('library_brand', 32)->default('premier')->after('institute_id');
                }
            });

            DB::table('library_categories')
                ->where(function ($q): void {
                    $q->whereNull('library_brand')->orWhere('library_brand', '');
                })
                ->update(['library_brand' => 'premier']);

            // MySQL may use the composite unique as the only index supporting
            // the institute_id FK — add a dedicated index before dropping it.
            $this->ensureLeadingColumnIndex('library_categories', 'institute_id', 'library_categories_institute_id_index');

            $categoryIndexes = collect(Schema::getIndexes('library_categories'))->pluck('name')->all();

            if (in_array('library_categories_institute_id_name_unique', $categoryIndexes, true)) {
                Schema::table('library_categories', function (Blueprint $table) {
                    $table->dropUnique('library_categories_institute_id_name_unique');
                });
            }

            $categoryIndexes = collect(Schema::getIndexes('library_categories'))->pluck('name')->all();

            if (! in_array('library_categories_institute_brand_name_unique', $categoryIndexes, true)) {
                Schema::table('library_categories', function (Blueprint $table) {
                    $table->unique(['institute_id', 'library_brand', 'name'], 'library_categories_institute_brand_name_unique');
                });
            }

            if (! in_array('library_categories_institute_brand_index', $categoryIndexes, true)) {
                Schema::table('library_categories', function (Blueprint $table) {
                    $table->index(['institute_id', 'library_brand'], 'library_categories_institute_brand_index');
                });
            }
        }

        if (Schema::hasTable('library_books')) {
            Schema::table('library_books', function (Blueprint $table) {
                if (! Schema::hasColumn('library_books', 'library_brand')) {
                    $table->string('library_brand', 32)->default('premier')->after('institute_id');
                }
            });

            DB::table('library_books')
                ->where(function ($q): void {
                    $q->whereNull('library_brand')->orWhere('library_brand', '');
                })
                ->update(['library_brand' => 'premier']);

            $this->ensureLeadingColumnIndex('library_books', 'institute_id', 'library_books_institute_id_index');

            $bookIndexes = collect(Schema::getIndexes('library_books'))->pluck('name')->all();

            if (! in_array('library_books_institute_brand_index', $bookIndexes, true)) {
                Schema::table('library_books', function (Blueprint $table) {
                    $table->index(['institute_id', 'library_brand'], 'library_books_institute_brand_index');
                });
            }

            if (in_array('library_books_institute_id_sr_no_unique', $bookIndexes, true)) {
                Schema::table('library_books', function (Blueprint $table) {
                    $table->dropUnique('library_books_institute_id_sr_no_unique');
                });
            }

            $bookIndexes = collect(Schema::getIndexes('library_books'))->pluck('name')->all();

            if (! in_array('library_books_institute_brand_sr_no_unique', $bookIndexes, true)) {
                Schema::table('library_books', function (Blueprint $table) {
                    $table->unique(
                        ['institute_id', 'library_brand', 'sr_no'],
                        'library_books_institute_brand_sr_no_unique'
                    );
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('library_books') && Schema::hasColumn('library_books', 'library_brand')) {
            $this->ensureLeadingColumnIndex('library_books', 'institute_id', 'library_books_institute_id_index');

            Schema::table('library_books', function (Blueprint $table) {
                $indexes = collect(Schema::getIndexes('library_books'))->pluck('name')->all();
                if (in_array('library_books_institute_brand_sr_no_unique', $indexes, true)) {
                    $table->dropUnique('library_books_institute_brand_sr_no_unique');
                }
                if (in_array('library_books_institute_brand_index', $indexes, true)) {
                    $table->dropIndex('library_books_institute_brand_index');
                }
            });

            Schema::table('library_books', function (Blueprint $table) {
                $table->unique(['institute_id', 'sr_no']);
                $table->dropColumn('library_brand');
            });
        }

        if (Schema::hasTable('library_categories') && Schema::hasColumn('library_categories', 'library_brand')) {
            $this->ensureLeadingColumnIndex('library_categories', 'institute_id', 'library_categories_institute_id_index');

            Schema::table('library_categories', function (Blueprint $table) {
                $indexes = collect(Schema::getIndexes('library_categories'))->pluck('name')->all();
                if (in_array('library_categories_institute_brand_name_unique', $indexes, true)) {
                    $table->dropUnique('library_categories_institute_brand_name_unique');
                }
                if (in_array('library_categories_institute_brand_index', $indexes, true)) {
                    $table->dropIndex('library_categories_institute_brand_index');
                }
            });

            Schema::table('library_categories', function (Blueprint $table) {
                $table->unique(['institute_id', 'name']);
                $table->dropColumn('library_brand');
            });
        }

        if (Schema::hasTable('institutes')) {
            Schema::table('institutes', function (Blueprint $table) {
                if (Schema::hasColumn('institutes', 'brand_library_global_logo_path')) {
                    $table->dropColumn('brand_library_global_logo_path');
                }
                if (Schema::hasColumn('institutes', 'brand_library_premier_logo_path')) {
                    $table->dropColumn('brand_library_premier_logo_path');
                }
            });
        }
    }

    /**
     * Ensure MySQL has a non-composite index starting with $column so a
     * composite unique that also starts with that column can be dropped
     * without breaking an FK that depends on an index prefix.
     */
    private function ensureLeadingColumnIndex(string $table, string $column, string $indexName): void
    {
        $indexes = collect(Schema::getIndexes($table));

        $hasDedicated = $indexes->contains(function (array $index) use ($column): bool {
            $columns = $index['columns'] ?? [];

            return count($columns) === 1 && ($columns[0] ?? null) === $column;
        });

        if ($hasDedicated) {
            return;
        }

        if ($indexes->pluck('name')->contains($indexName)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column, $indexName): void {
            $blueprint->index($column, $indexName);
        });
    }
};
