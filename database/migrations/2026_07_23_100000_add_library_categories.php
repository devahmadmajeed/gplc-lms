<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('name', 128);
            $table->timestamps();

            $table->unique(['institute_id', 'name']);
        });

        Schema::table('library_books', function (Blueprint $table) {
            $table->foreignId('library_category_id')
                ->nullable()
                ->after('institute_id')
                ->constrained('library_categories')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('library_books', function (Blueprint $table) {
            $table->dropConstrainedForeignId('library_category_id');
        });

        Schema::dropIfExists('library_categories');
    }
};
