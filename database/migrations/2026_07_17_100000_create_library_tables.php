<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('sr_no', 64);
            $table->string('title');
            $table->string('title_remainder')->nullable();
            $table->unsignedSmallInteger('publish_year')->nullable();
            $table->string('publisher')->nullable();
            $table->string('artist_name')->nullable();
            $table->string('location_type', 16);
            $table->string('location_value', 2048);
            $table->string('availability_status', 16)->default('available');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['institute_id', 'sr_no']);
            $table->index(['institute_id', 'is_active']);
            $table->index(['institute_id', 'title']);
            $table->index(['institute_id', 'artist_name']);
            $table->index(['institute_id', 'publisher']);
            $table->index(['institute_id', 'publish_year']);
        });

        Schema::create('library_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('library_book_id')->constrained('library_books')->cascadeOnDelete();
            $table->foreignId('requester_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('requester_role', 16);
            $table->string('status', 16);
            $table->timestamp('requested_at');
            $table->timestamp('allocated_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->foreignId('allocated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['institute_id', 'status', 'requested_at']);
            $table->index(['library_book_id', 'status']);
            $table->index(['requester_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_holds');
        Schema::dropIfExists('library_books');
    }
};
