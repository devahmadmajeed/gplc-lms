<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('library_books') || ! Schema::hasColumn('library_books', 'library_brand')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('library_books'));
        $names = $indexes->pluck('name')->all();

        if (in_array('library_books_institute_id_sr_no_unique', $names, true)) {
            Schema::table('library_books', function (Blueprint $table) {
                $table->dropUnique('library_books_institute_id_sr_no_unique');
            });
        }

        if (! in_array('library_books_institute_brand_sr_no_unique', $names, true)) {
            Schema::table('library_books', function (Blueprint $table) {
                $table->unique(
                    ['institute_id', 'library_brand', 'sr_no'],
                    'library_books_institute_brand_sr_no_unique'
                );
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('library_books')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('library_books'));
        $names = $indexes->pluck('name')->all();

        if (in_array('library_books_institute_brand_sr_no_unique', $names, true)) {
            Schema::table('library_books', function (Blueprint $table) {
                $table->dropUnique('library_books_institute_brand_sr_no_unique');
            });
        }

        if (! in_array('library_books_institute_id_sr_no_unique', $names, true)) {
            Schema::table('library_books', function (Blueprint $table) {
                $table->unique(['institute_id', 'sr_no']);
            });
        }
    }
};
