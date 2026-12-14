<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interview_session_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('interview_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->string('inter_marks', 32)->nullable();
            $table->string('english_i_marks', 32)->nullable();
            $table->string('english_ii_marks', 32)->nullable();
            $table->string('lat_marks', 32)->nullable();
            $table->string('father_occupation', 255)->nullable();
            $table->string('comment_status', 32)->nullable();
            $table->text('comment_other')->nullable();
            $table->timestamps();

            $table->unique(['interview_session_id', 'enquiry_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interview_session_entries');
    }
};
