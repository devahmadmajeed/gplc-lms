<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_outlines', function (Blueprint $table) {
            $table->string('book_pdf_path', 255)->nullable()->after('book_title');
        });
    }

    public function down(): void
    {
        Schema::table('course_outlines', function (Blueprint $table) {
            $table->dropColumn('book_pdf_path');
        });
    }
};
