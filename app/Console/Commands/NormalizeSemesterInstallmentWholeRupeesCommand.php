<?php

namespace App\Console\Commands;

use App\Models\FeeCharge;
use App\Services\FeeLedgerService;
use App\Support\MoneyAmount;
use App\Support\StudentAdmissionFeeSnapshot;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NormalizeSemesterInstallmentWholeRupeesCommand extends Command
{
    protected $signature = 'fees:normalize-installment-whole-rupees {--dry-run : List triples that would change, without saving}';

    protected $description = 'Rewrite unpaid 3-part semester tuition installments to whole-rupee amounts (same total) and refresh ledger debits';

    public function handle(FeeLedgerService $ledger): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $charges = FeeCharge::query()
            ->where('source', 'semester_installment')
            ->whereIn('status', ['open', 'partial'])
            ->whereRaw('COALESCE(paid_amount, 0) <= 0')
            ->whereDoesntHave('allocations')
            ->orderBy('enrollment_id')
            ->orderBy('id')
            ->get();

        $byKey = [];
        foreach ($charges as $c) {
            $final = isset($c->meta['semester_fee_final_cents']) ? (int) $c->meta['semester_fee_final_cents'] : null;
            $key = ($c->enrollment_id ?? 'null').'|'.($final ?? 'na');
            $byKey[$key][] = $c;
        }

        $wouldUpdateCharges = 0;
        $skippedCharges = 0;

        foreach ($byKey as $rows) {
            usort($rows, function (FeeCharge $a, FeeCharge $b): int {
                $ia = (int) ($a->meta['installment_index'] ?? 0);
                $ib = (int) ($b->meta['installment_index'] ?? 0);

                return $ia <=> $ib ?: $a->id <=> $b->id;
            });
            foreach (array_chunk($rows, 3) as $triple) {
                if (count($triple) !== 3) {
                    $skippedCharges += count($triple);

                    continue;
                }
                $r = $this->processTriple($triple, $ledger, $dryRun);
                $wouldUpdateCharges += $r['would'];
                $skippedCharges += $r['skipped'];
            }
        }

        if ($dryRun) {
            $this->info('Dry run: '.$wouldUpdateCharges.' charge row(s) would be updated; '.$skippedCharges.' charge row(s) skipped.');
        } else {
            $this->info('Updated '.$wouldUpdateCharges.' charge row(s); '.$skippedCharges.' charge row(s) skipped.');
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<int, FeeCharge>  $triple
     * @return array{would: int, skipped: int}
     */
    private function processTriple(array $triple, FeeLedgerService $ledger, bool $dryRun): array
    {
        foreach ($triple as $c) {
            if ((float) $c->paid_amount > 0.009 || $c->allocations()->exists()) {
                return ['would' => 0, 'skipped' => 3];
            }
        }

        $sumCents = 0;
        foreach ($triple as $c) {
            $sumCents += MoneyAmount::parseToCents((string) $c->amount) ?? 0;
        }

        if ($sumCents <= 0 || $sumCents % 100 !== 0) {
            return ['would' => 0, 'skipped' => 3];
        }

        $rows = StudentAdmissionFeeSnapshot::splitInstallmentsThreeWayWholeRupeesFromCents($sumCents);
        if ($rows === null) {
            return ['would' => 0, 'skipped' => 3];
        }

        $newCents = [];
        foreach ($rows as $r) {
            $newCents[] = MoneyAmount::parseToCents((string) $r['amount']) ?? 0;
        }

        $changed = false;
        foreach ($triple as $idx => $c) {
            $oldCents = MoneyAmount::parseToCents((string) $c->amount) ?? 0;
            if ($oldCents !== $newCents[$idx]) {
                $changed = true;
                break;
            }
        }

        if (! $changed) {
            return ['would' => 0, 'skipped' => 3];
        }

        if ($dryRun) {
            $ids = implode(',', array_map(fn (FeeCharge $c): string => (string) $c->id, $triple));
            $this->line("Would normalize charges [{$ids}] (sum ".MoneyAmount::centsToDecimal($sumCents).' PKR)');

            return ['would' => 3, 'skipped' => 0];
        }

        DB::transaction(function () use ($triple, $newCents, $ledger): void {
            foreach ($triple as $idx => $charge) {
                $newAmountStr = MoneyAmount::centsToDecimal($newCents[$idx]);
                $ledger->postChargeVoid($charge, 'Normalize installment to whole-rupee split (fees:normalize-installment-whole-rupees).');
                $charge->update(['amount' => $newAmountStr]);
                $charge->refresh();
                $ledger->postCharge($charge);
            }
        });

        return ['would' => 3, 'skipped' => 0];
    }
}
