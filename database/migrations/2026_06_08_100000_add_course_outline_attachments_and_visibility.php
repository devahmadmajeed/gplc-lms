<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_outlines', function (Blueprint $table) {
            $table->boolean('visible_to_students')->default(false)->after('notes');
        });

        Schema::create('course_outline_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_outline_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 32);
            $table->string('title', 255)->nullable();
            $table->string('file_path', 255);
            $table->string('original_name', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_outline_attachments');

        Schema::table('course_outlines', function (Blueprint $table) {
            $table->dropColumn('visible_to_students');
        });
    }
};
