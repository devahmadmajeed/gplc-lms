<?php

namespace App\Console\Commands;

use App\Models\Student;
use App\Services\AdmissionFeeChargeService;
use Illuminate\Console\Command;

class SeedAdmissionFeeChargesCommand extends Command
{
    protected $signature = 'lms:seed-admission-charges
                            {--student= : Only this student id}
                            {--dry-run : List students that would be synced}';

    protected $description = 'Create missing fee_charges from admission fund/installment snapshot (idempotent).';

    public function handle(AdmissionFeeChargeService $service): int
    {
        $q = Student::query()->with('currentEnrollment.batch');
        if ($this->option('student')) {
            $q->where('id', (int) $this->option('student'));
        }

        $count = 0;
        foreach ($q->cursor() as $student) {
            $enrollment = $student->currentEnrollment;
            if ($enrollment === null) {
                continue;
            }
            $hasSnapshot = (is_array($student->admission_fund_rows) && count($student->admission_fund_rows) > 0)
                || (is_array($student->admission_installments) && count($student->admission_installments) > 0);
            if (! $hasSnapshot) {
                continue;
            }
            if ($this->option('dry-run')) {
                $this->line("Would sync: #{$student->id} {$student->full_name} (enrollment {$enrollment->id})");
                $count++;

                continue;
            }
            $service->syncAdmissionCharges($student, $enrollment);
            $count++;
        }

        $this->info($this->option('dry-run') ? "Dry run: {$count} student(s)." : "Synced {$count} student(s).");

        return self::SUCCESS;
    }
}
