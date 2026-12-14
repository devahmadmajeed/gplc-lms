<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcement_batch', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['announcement_id', 'batch_id']);
        });

        foreach (DB::table('announcements')->whereNotNull('batch_id')->cursor() as $row) {
            DB::table('announcement_batch')->insert([
                'announcement_id' => $row->id,
                'batch_id' => $row->batch_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
            $table->dropColumn('batch_id');
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->foreignId('batch_id')->nullable()->after('institute_id')->constrained()->nullOnDelete();
        });

        foreach (DB::table('announcement_batch')->orderBy('id')->cursor() as $row) {
            DB::table('announcements')->where('id', $row->announcement_id)->update(['batch_id' => $row->batch_id]);
        }

        Schema::dropIfExists('announcement_batch');
    }
};
