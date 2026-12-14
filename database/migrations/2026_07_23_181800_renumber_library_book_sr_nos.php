<?php

use App\Models\LibraryBook;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('library_books')) {
            return;
        }

        $instituteIds = DB::table('library_books')
            ->distinct()
            ->orderBy('institute_id')
            ->pluck('institute_id');

        foreach ($instituteIds as $instituteId) {
            DB::transaction(function () use ($instituteId): void {
                LibraryBook::query()
                    ->forInstitute((int) $instituteId)
                    ->lockForUpdate()
                    ->get();

                LibraryBook::renumberForInstitute((int) $instituteId);
            });
        }
    }

    public function down(): void
    {
        // Irreversible data renumber — no-op.
    }
};
