<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Remove legacy rows created when challan generation persisted to the database.
 * Current product behavior is print-only; these tables should stay empty for new data.
 * Deleting fee_challans cascades to fee_challan_items (FK on challan_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('fee_challans')) {
            return;
        }

        DB::table('fee_challans')->delete();
    }

    public function down(): void
    {
        // Data not restored.
    }
};
