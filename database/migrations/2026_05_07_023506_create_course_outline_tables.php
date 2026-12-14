<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_outlines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('book_title', 255)->nullable();
            $table->text('book_reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['batch_id', 'subject_id']);
        });

        Schema::create('course_outline_topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_outline_id')->constrained()->cascadeOnDelete();
            $table->string('title', 255);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('course_outline_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_outline_topic_id')->constrained()->cascadeOnDelete();
            $table->string('title', 255);
            $table->string('pdf_path', 255)->nullable();
            $table->string('pptx_path', 255)->nullable();
            $table->string('video_url', 512)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_outline_modules');
        Schema::dropIfExists('course_outline_topics');
        Schema::dropIfExists('course_outlines');
    }
};
