<?php

namespace App\Console\Commands;

use App\Models\Batch;
use App\Models\FeeChallan;
use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\FeePackage;
use App\Models\FeePayment;
use App\Models\FeePaymentAllocation;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Permanently removes one batch (section/semester placement) and optionally students
 * who have no other enrollments. Cleans fee rows that do not cascade on batch delete.
 *
 * Does not touch other batches (e.g. LLB Semester 1 Section A/B) when you pass the test batch id only.
 */
class PurgeBatchCommand extends Command
{
    protected $signature = 'lms:purge-batch
                            {batch_id? : Numeric batches.id (preferred)}
                            {--year= : Match academic_years.title (e.g. 2025-2029)}
                            {--level= : Match academic_levels.name (e.g. LLB Semester 2)}
                            {--section= : Match batches.name (e.g. Section A)}
                            {--dry-run : Show counts only; no deletes}
                            {--delete-orphan-students : Delete students who have no enrollment in any other batch after purge}
                            {--delete-student-portal-users : With --delete-orphan-students, also delete linked users where role is student}
                            {--force : Required to delete (ignored when --dry-run)}';

    protected $description = 'Danger: delete one batch, fee/challan/ledger rows for its enrollments, then the batch. Optional: remove students only in that batch.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        if (! $dryRun && ! $this->option('force')) {
            $this->components->error('Refusing to delete without --force (use --dry-run to preview).');

            return self::FAILURE;
        }

        $batch = $this->resolveBatch();
        if ($batch === null) {
            return self::FAILURE;
        }

        $batch->load(['academicYear', 'academicLevel', 'institute']);
        $label = $batch->displayLabel();
        $this->newLine();
        $this->components->warn('Target batch #'.$batch->id.' — '.$label);
        $this->line('Institute: '.($batch->institute?->name ?? '—'));

        $enrollmentIds = StudentBatchEnrollment::query()->where('batch_id', $batch->id)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $studentIds = StudentBatchEnrollment::query()->where('batch_id', $batch->id)->pluck('student_id')->unique()->map(fn ($id) => (int) $id)->all();

        $this->line('Enrollments: '.count($enrollmentIds).' · Distinct students: '.count($studentIds));

        $chargeIds = FeeCharge::query()
            ->where(function ($q) use ($batch, $enrollmentIds) {
                $q->where('batch_id', $batch->id);
                if ($enrollmentIds !== []) {
                    $q->orWhereIn('enrollment_id', $enrollmentIds);
                }
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $challanCount = $enrollmentIds !== [] ? FeeChallan::query()->whereIn('enrollment_id', $enrollmentIds)->count() : 0;
        $ledgerEnrollment = $enrollmentIds !== [] ? FeeLedgerEntry::query()->whereIn('enrollment_id', $enrollmentIds)->count() : 0;
        $ledgerChargeRef = $chargeIds !== []
            ? FeeLedgerEntry::query()->where('reference_type', 'fee_charge')->whereIn('reference_id', $chargeIds)->count()
            : 0;
        $paymentIds = $this->paymentIdsForPurge($enrollmentIds, $chargeIds);
        $ledgerPaymentRef = $paymentIds !== []
            ? FeeLedgerEntry::query()->where('reference_type', 'fee_payment')->whereIn('reference_id', $paymentIds)->count()
            : 0;
        $allocCount = $chargeIds !== [] ? FeePaymentAllocation::query()->whereIn('charge_id', $chargeIds)->count() : 0;

        $this->table(
            ['Scope', 'Count'],
            [
                ['fee_charges (this batch or these enrollments)', count($chargeIds)],
                ['fee_payment_allocations (those charges)', $allocCount],
                ['fee_payments (enrollment in batch + receipts only on purged charges)', count($paymentIds)],
                ['fee_challans (enrollment in this batch)', $challanCount],
                ['fee_ledger_entries (enrollment_id)', $ledgerEnrollment],
                ['fee_ledger_entries (ref fee_charge)', $ledgerChargeRef],
                ['fee_ledger_entries (ref fee_payment)', $ledgerPaymentRef],
            ]
        );

        $orphans = [];
        if ($this->option('delete-orphan-students')) {
            foreach ($studentIds as $sid) {
                $other = StudentBatchEnrollment::query()
                    ->where('student_id', $sid)
                    ->where('batch_id', '!=', $batch->id)
                    ->exists();
                if (! $other) {
                    $orphans[] = $sid;
                }
            }
            $this->line('Students to delete (no other batch enrollment): '.count($orphans));
        }

        if ($dryRun) {
            $this->components->info('Dry run — no data changed. Re-run with --force to execute.');

            return self::SUCCESS;
        }

        if ($this->input->isInteractive()) {
            if (! $this->confirm('Type yes to permanently delete batch #'.$batch->id.' and the rows above', false)) {
                $this->components->warn('Aborted.');

                return self::FAILURE;
            }
        }

        DB::transaction(function () use ($batch, $enrollmentIds, $chargeIds, $paymentIds, $orphans): void {
            if ($enrollmentIds !== []) {
                FeeChallan::query()->whereIn('enrollment_id', $enrollmentIds)->delete();
            }

            if ($paymentIds !== []) {
                FeeLedgerEntry::query()->where('reference_type', 'fee_payment')->whereIn('reference_id', $paymentIds)->delete();
            }
            if ($chargeIds !== []) {
                FeeLedgerEntry::query()->where('reference_type', 'fee_charge')->whereIn('reference_id', $chargeIds)->delete();
            }
            if ($enrollmentIds !== []) {
                FeeLedgerEntry::query()->whereIn('enrollment_id', $enrollmentIds)->delete();
            }

            if ($chargeIds !== []) {
                FeeCharge::query()->whereIn('id', $chargeIds)->delete();
            }

            if ($paymentIds !== []) {
                FeePayment::query()->whereIn('id', $paymentIds)->delete();
            }

            FeePackage::query()->where('batch_id', $batch->id)->delete();

            if ($this->option('delete-orphan-students') && $orphans !== []) {
                $deleteUsers = (bool) $this->option('delete-student-portal-users');
                foreach ($orphans as $studentId) {
                    $student = Student::query()->find($studentId);
                    if ($student === null) {
                        continue;
                    }
                    $userId = $deleteUsers ? $student->user_id : null;
                    $student->delete();
                    if ($deleteUsers && $userId) {
                        User::query()->where('id', $userId)->where('role', 'student')->delete();
                    }
                }
            }

            $batch->delete();
        });

        $this->components->info('Batch #'.$batch->id.' purged.');

        return self::SUCCESS;
    }

    private function resolveBatch(): ?Batch
    {
        $batchId = $this->argument('batch_id');
        if ($batchId !== null && $batchId !== '') {
            $batch = Batch::query()->find((int) $batchId);
            if ($batch === null) {
                $this->components->error('No batch with id '.$batchId.'.');

                return null;
            }

            return $batch;
        }

        $year = trim((string) $this->option('year'));
        $level = trim((string) $this->option('level'));
        $section = trim((string) $this->option('section'));
        if ($year === '' || $level === '' || $section === '') {
            $this->components->error('Provide batch_id, or all of --year, --level, and --section to match exactly one batch.');

            return null;
        }

        $matches = Batch::query()
            ->where('name', $section)
            ->whereHas('academicYear', fn ($q) => $q->where('title', $year))
            ->whereHas('academicLevel', fn ($q) => $q->where('name', $level))
            ->get();

        if ($matches->isEmpty()) {
            $this->components->error('No batch matched year="'.$year.'" level="'.$level.'" section="'.$section.'".');

            return null;
        }
        if ($matches->count() > 1) {
            $this->components->error('Multiple batches matched; use batch_id instead. IDs: '.$matches->pluck('id')->implode(', '));

            return null;
        }

        return $matches->first();
    }

    /**
     * Receipts tied only by {@see FeePayment::$enrollment_id} miss rows where enrollment is null
     * or mis-pointed while allocations still reference charges on this batch. Deleting those charges
     * cascades away allocations but leaves orphan {@see FeePayment} rows unless we remove them here.
     *
     * @param  list<int>  $enrollmentIds
     * @param  list<int>  $chargeIds
     * @return list<int>
     */
    private function paymentIdsForPurge(array $enrollmentIds, array $chargeIds): array
    {
        $byEnrollment = $enrollmentIds !== []
            ? FeePayment::query()->whereIn('enrollment_id', $enrollmentIds)->pluck('id')->map(fn ($id) => (int) $id)->all()
            : [];

        $byChargesOnly = [];
        if ($chargeIds !== []) {
            $candidateIds = FeePaymentAllocation::query()
                ->whereIn('charge_id', $chargeIds)
                ->distinct()
                ->pluck('payment_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if ($candidateIds !== []) {
                $tainted = FeePaymentAllocation::query()
                    ->whereIn('payment_id', $candidateIds)
                    ->whereNotIn('charge_id', $chargeIds)
                    ->distinct()
                    ->pluck('payment_id')
                    ->map(fn ($id) => (int) $id)
                    ->flip()
                    ->all();

                foreach ($candidateIds as $pid) {
                    if (! isset($tainted[$pid])) {
                        $byChargesOnly[] = $pid;
                    }
                }
            }
        }

        return array_values(array_unique(array_merge($byEnrollment, $byChargesOnly)));
    }
}
