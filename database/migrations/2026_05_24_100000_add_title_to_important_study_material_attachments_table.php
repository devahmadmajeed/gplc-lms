<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('important_study_material_attachments', function (Blueprint $table) {
            $table->string('title', 255)->nullable()->after('kind');
        });

        foreach (DB::table('important_study_material_attachments')->orderBy('id')->get() as $row) {
            $title = $row->kind === 'video'
                ? 'Video lecture'
                : ($row->original_name ?: null);
            if ($title !== null) {
                DB::table('important_study_material_attachments')->where('id', $row->id)->update(['title' => $title]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('important_study_material_attachments', function (Blueprint $table) {
            $table->dropColumn('title');
        });
    }
};
