<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->after('subject_id')->constrained()->nullOnDelete();
            $table->dateTime('due_at')->nullable()->after('due_on');
            $table->string('pdf_path', 255)->nullable()->after('instructions');
        });

        foreach (DB::table('assignments')->whereNotNull('due_on')->whereNull('due_at')->cursor() as $row) {
            $datePart = substr((string) $row->due_on, 0, 10);
            DB::table('assignments')
                ->where('id', $row->id)
                ->update(['due_at' => $datePart.' 11:59:00']);
        }

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 255);
            $table->dateTime('scheduled_at');
            $table->text('instructions')->nullable();
            $table->string('pdf_path', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quizzes');

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('student_id');
            $table->dropColumn(['due_at', 'pdf_path']);
        });
    }
};
