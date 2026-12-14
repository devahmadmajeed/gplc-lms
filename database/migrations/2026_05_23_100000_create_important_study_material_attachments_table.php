<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('important_study_material_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('important_study_material_id');
            $table->foreign('important_study_material_id', 'ism_attach_material_fk')
                ->references('id')
                ->on('important_study_materials')
                ->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('file_path', 512)->nullable();
            $table->string('original_name', 255)->nullable();
            $table->string('video_url', 512)->nullable();
            $table->string('youtube_video_id', 16)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['important_study_material_id', 'sort_order'], 'ism_attach_material_sort_idx');
        });

        $this->migrateLegacyRows();

        Schema::table('important_study_materials', function (Blueprint $table) {
            $table->dropColumn(['title', 'pptx_path', 'video_url', 'document_path']);
        });

        Schema::table('important_study_materials', function (Blueprint $table) {
            $table->unique(['batch_id', 'subject_id'], 'ism_batch_subject_unique');
        });
    }

    public function down(): void
    {
        Schema::table('important_study_materials', function (Blueprint $table) {
            $table->dropUnique(['batch_id', 'subject_id']);
            $table->string('title', 255)->default('Material');
            $table->string('pptx_path', 512)->nullable();
            $table->string('video_url', 512)->nullable();
            $table->string('document_path', 512)->nullable();
        });

        Schema::dropIfExists('important_study_material_attachments');
    }

    private function migrateLegacyRows(): void
    {
        if (! Schema::hasTable('important_study_materials')) {
            return;
        }

        $rows = DB::table('important_study_materials')->orderBy('id')->get();
        $grouped = $rows->groupBy(fn ($row) => $row->batch_id.'-'.$row->subject_id);

        foreach ($grouped as $group) {
            $keeper = $group->first();
            $hubId = (int) $keeper->id;

            foreach ($group as $row) {
                $this->insertLegacyAttachmentsForRow($hubId, $row);
                if ((int) $row->id !== $hubId) {
                    DB::table('important_study_materials')->where('id', $row->id)->delete();
                }
            }
        }
    }

    private function insertLegacyAttachmentsForRow(int $hubId, object $row): void
    {
        $sort = (int) DB::table('important_study_material_attachments')
            ->where('important_study_material_id', $hubId)
            ->max('sort_order');

        if (filled($row->document_path ?? null)) {
            $sort++;
            DB::table('important_study_material_attachments')->insert([
                'important_study_material_id' => $hubId,
                'kind' => $this->kindFromPath((string) $row->document_path),
                'file_path' => $row->document_path,
                'original_name' => basename((string) $row->document_path),
                'sort_order' => $sort,
                'created_at' => $row->updated_at ?? now(),
                'updated_at' => $row->updated_at ?? now(),
            ]);
        }

        if (filled($row->pptx_path ?? null)) {
            $sort++;
            DB::table('important_study_material_attachments')->insert([
                'important_study_material_id' => $hubId,
                'kind' => 'pptx',
                'file_path' => $row->pptx_path,
                'original_name' => basename((string) $row->pptx_path),
                'sort_order' => $sort,
                'created_at' => $row->updated_at ?? now(),
                'updated_at' => $row->updated_at ?? now(),
            ]);
        }

        if (filled($row->video_url ?? null)) {
            $sort++;
            $videoId = \App\Support\YoutubeVideo::parseId((string) $row->video_url);
            DB::table('important_study_material_attachments')->insert([
                'important_study_material_id' => $hubId,
                'kind' => 'video',
                'video_url' => $row->video_url,
                'youtube_video_id' => $videoId,
                'sort_order' => $sort,
                'created_at' => $row->updated_at ?? now(),
                'updated_at' => $row->updated_at ?? now(),
            ]);
        }
    }

    private function kindFromPath(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'pdf' => 'pdf',
            'doc', 'docx' => 'document',
            'jpg', 'jpeg' => 'jpg',
            'png' => 'png',
            'ppt', 'pptx' => 'pptx',
            default => 'document',
        };
    }
};
