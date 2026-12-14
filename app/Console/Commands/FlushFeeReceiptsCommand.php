<?php

namespace App\Console\Commands;

use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use App\Models\FeePayment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Hard-deletes all fee receipts ({@see FeePayment}) for one institute (or the whole database),
 * reverses non-voided allocations on {@see FeeCharge}, and removes matching ledger rows.
 * Voided receipts keep charges already rolled back — only rows are removed.
 */
class FlushFeeReceiptsCommand extends Command
{
    protected $signature = 'lms:flush-receipts
                            {--institute= : Only delete receipts for this institute id (omit to delete every receipt in the database)}
                            {--dry-run : Show how many rows would be removed}
                            {--force : Required to delete (ignored when --dry-run)}';

    protected $description = 'Danger: delete all fee receipts (fee_payments), roll back active allocations on charges, and remove payment ledger rows.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        if (! $dryRun && ! $this->option('force')) {
            $this->components->error('Refusing to delete without --force (use --dry-run to preview).');

            return self::FAILURE;
        }

        $instituteOpt = $this->option('institute');
        $instituteId = $instituteOpt !== null && $instituteOpt !== ''
            ? (int) $instituteOpt
            : null;

        $baseQuery = FeePayment::query()->when($instituteId !== null, fn ($q) => $q->where('institute_id', $instituteId));
        $paymentCount = (clone $baseQuery)->count();
        $ledgerCount = $paymentCount > 0
            ? FeeLedgerEntry::query()
                ->where('reference_type', 'fee_payment')
                ->whereIn('reference_id', (clone $baseQuery)->pluck('id'))
                ->count()
            : 0;

        $this->table(
            ['Scope', 'Count'],
            [
                ['fee_payments', $paymentCount],
                ['fee_ledger_entries (reference fee_payment)', $ledgerCount],
            ]
        );

        if ($dryRun) {
            $this->components->info('Dry run — no data changed. Re-run with --force to execute.');

            return self::SUCCESS;
        }

        if ($paymentCount === 0) {
            $this->components->info('Nothing to flush.');

            return self::SUCCESS;
        }

        if ($this->input->isInteractive()) {
            $scope = $instituteId !== null ? 'institute #'.$instituteId : 'ALL institutes';
            if (! $this->confirm('Permanently delete '.$paymentCount.' receipt(s) for '.$scope.'?', false)) {
                $this->components->warn('Aborted.');

                return self::FAILURE;
            }
        }

        DB::transaction(function () use ($instituteId): void {
            $payments = FeePayment::query()
                ->when($instituteId !== null, fn ($q) => $q->where('institute_id', $instituteId))
                ->with('allocations')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($payments as $payment) {
                if ($payment->voided_at !== null) {
                    continue;
                }
                foreach ($payment->allocations as $alloc) {
                    $charge = FeeCharge::query()->lockForUpdate()->find($alloc->charge_id);
                    if ($charge === null) {
                        continue;
                    }
                    $newPaid = max(0, round((float) $charge->paid_amount - (float) $alloc->amount, 2));
                    $charge->update([
                        'paid_amount' => $newPaid,
                        'status' => $newPaid <= 0 ? 'open' : ($newPaid >= (float) $charge->amount ? 'paid' : 'partial'),
                    ]);
                }
            }

            $ids = $payments->pluck('id')->map(fn ($id) => (int) $id)->all();
            FeeLedgerEntry::query()
                ->where('reference_type', 'fee_payment')
                ->whereIn('reference_id', $ids)
                ->delete();

            FeePayment::query()->whereIn('id', $ids)->delete();
        });

        $this->components->info('Flushed '.$paymentCount.' receipt(s).');

        return self::SUCCESS;
    }
}
