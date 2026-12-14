<?php

namespace App\Console\Commands;

use App\Models\Batch;
use App\Services\RepairTransferSeededTuitionService;
use Illuminate\Console\Command;

/**
 * Align current-batch tuition (after semester promotion) with the previous semester's posted discount.
 */
class RepairTransferSeededTuitionCommand extends Command
{
    protected $signature = 'lms:repair-transfer-tuition
                            {batch : Target batch id (the semester students were promoted INTO)}
                            {--dry-run : Show how many students would be repaired without changing data}';

    protected $description = 'Repair semester-transfer tuition so discount matches the previous semester (not 1st-semester / admission snapshot).';

    public function handle(RepairTransferSeededTuitionService $repair): int
    {
        $batchId = (int) $this->argument('batch');
        $batch = Batch::query()->with(['academicLevel', 'academicYear'])->find($batchId);
        if ($batch === null) {
            $this->components->error('Batch #'.$batchId.' not found.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $this->components->info(
            ($dryRun ? '[dry-run] ' : '').
            'Repairing transfer-seeded tuition for '.$batch->displayLabel().' (id '.$batch->id.').'
        );

        $result = $repair->repairBatch($batch, $dryRun);

        $this->table(
            ['Checked', 'Would repair / Repaired', 'Skipped', 'Failed'],
            [[
                $result['checked'],
                $result['repaired'],
                $result['skipped'],
                count($result['failed']),
            ]]
        );

        if ($result['failed'] !== []) {
            $this->components->warn('Failures:');
            foreach ($result['failed'] as $row) {
                $this->line('  #'.$row['student_id'].' '.$row['name'].': '.$row['error']);
            }
        }

        if ($dryRun) {
            $this->components->info('Dry run only — re-run without --dry-run to apply.');
        } else {
            $this->components->info('Done. Review students with payments on Revise discount if any failure above.');
        }

        return $result['failed'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
