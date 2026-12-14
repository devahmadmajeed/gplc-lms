<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('important_study_materials', 'source_important_study_material_id')) {
            Schema::table('important_study_materials', function (Blueprint $table) {
                $table->unsignedBigInteger('source_important_study_material_id')->nullable()->after('teacher_user_id');
            });
        }

        Schema::table('important_study_materials', function (Blueprint $table) {
            if (! $this->foreignKeyExists('important_study_materials', 'ism_source_material_fk')) {
                $table->foreign('source_important_study_material_id', 'ism_source_material_fk')
                    ->references('id')
                    ->on('important_study_materials')
                    ->nullOnDelete();
            }
        });
    }

    private function foreignKeyExists(string $table, string $name): bool
    {
        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            return false;
        }

        $database = $connection->getDatabaseName();

        return (bool) $connection->selectOne(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ? LIMIT 1',
            [$database, $table, $name, 'FOREIGN KEY'],
        );
    }

    public function down(): void
    {
        Schema::table('important_study_materials', function (Blueprint $table) {
            $table->dropForeign('ism_source_material_fk');
            $table->dropColumn('source_important_study_material_id');
        });
    }
};
