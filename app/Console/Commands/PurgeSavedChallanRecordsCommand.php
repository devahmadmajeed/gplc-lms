<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeSavedChallanRecordsCommand extends Command
{
    protected $signature = 'lms:purge-saved-challans {--force : Run without confirmation}';

    protected $description = 'Delete all rows in fee_challans (cascades fee_challan_items). Use after legacy challan saves; print flow does not use these.';

    public function handle(): int
    {
        if (! DB::getSchemaBuilder()->hasTable('fee_challans')) {
            $this->components->warn('Table fee_challans does not exist. Skipping.');

            return self::SUCCESS;
        }

        $challanCount = (int) DB::table('fee_challans')->count();
        $itemCount = DB::getSchemaBuilder()->hasTable('fee_challan_items')
            ? (int) DB::table('fee_challan_items')->count()
            : 0;

        if ($challanCount === 0) {
            $this->components->info('No saved challan records to remove.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Delete {$challanCount} challan(s) and {$itemCount} line item(s)?", true)) {
            $this->components->info('Aborted.');

            return self::FAILURE;
        }

        DB::table('fee_challans')->delete();
        $this->components->info("Removed {$challanCount} challan(s) (and related line items).");

        return self::SUCCESS;
    }
}
