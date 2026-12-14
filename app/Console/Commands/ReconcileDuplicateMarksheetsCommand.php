<?php

namespace App\Console\Commands;

use App\Services\SessionalMarksheetService;
use Illuminate\Console\Command;

class ReconcileDuplicateMarksheetsCommand extends Command
{
    protected $signature = 'lms:reconcile-duplicate-marksheets
                            {--dry-run : Show how many duplicate finals exist without changing data}';

    protected $description = 'Keep one final sessional marksheet per subject; demote stale duplicate finals that cause double rows.';

    public function handle(SessionalMarksheetService $marksheets): int
    {
        if ($this->option('dry-run')) {
            $dupes = $this->countDuplicateFinalSubjects();
            $this->info("Subjects with more than one is_final sheet: {$dupes}");

            return self::SUCCESS;
        }

        $result = $marksheets->reconcileDuplicateFinalSheets();
        $this->info("Subjects fixed: {$result['subjects_fixed']}");
        $this->info("Sheets demoted: {$result['sheets_demoted']}");

        return self::SUCCESS;
    }

    private function countDuplicateFinalSubjects(): int
    {
        $rows = \App\Models\SessionalMarksheet::query()
            ->selectRaw('batch_id, subject_id, COUNT(*) as c')
            ->where('is_final', true)
            ->groupBy('batch_id', 'subject_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        return $rows->count();
    }
}
