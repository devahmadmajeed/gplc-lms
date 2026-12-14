<?php

namespace App\Console\Commands;

use App\Models\FeeCharge;
use App\Models\FeeLedgerEntry;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Removes fee_charges that were left behind when saved challans were deleted
 * (fee_challan_items rows cascaded; charges stay). Also removes rows clearly tagged as challan.
 *
 * Safe rules: only unpaid charges with no payment allocations. Deletes matching fee_ledger_entries.
 */
class CleanupMistakenFeeChargesCommand extends Command
{
    protected $signature = 'lms:cleanup-mistaken-charges
                            {--list : List removable unpaid charges (no allocations), optionally scoped}
                            {--student= : Limit to this student id}
                            {--auto : Select charges that reference challan in source or meta}
                            {--ids= : Comma-separated fee_charges.id to delete}
                            {--dry-run : Show what would be deleted without deleting}
                            {--force : Actually delete (required with --auto or --ids)}';

    protected $description = 'Remove mistaken ledger charges from legacy saved challans (unpaid, no receipt allocations).';

    public function handle(): int
    {
        if ($this->option('list')) {
            return $this->runList();
        }

        $idsFromOption = $this->parseIdsString((string) $this->option('ids'));
        if ($idsFromOption !== []) {
            return $this->deleteByIds($idsFromOption);
        }

        if ($this->option('auto')) {
            return $this->runAuto();
        }

        $this->components->error('Choose one: --list, --ids=1,2,3, or --auto (see php artisan help lms:cleanup-mistaken-charges)');

        return self::FAILURE;
    }

    private function runList(): int
    {
        $q = $this->scopedUnpaidWithoutAllocations(FeeCharge::query());
        $charges = $q->orderBy('student_id')->orderBy('id')->get(['id', 'student_id', 'title', 'source', 'amount', 'paid_amount', 'fee_fund_id', 'created_at']);

        if ($charges->isEmpty()) {
            $this->components->info('No matching unpaid charges without allocations.');

            return self::SUCCESS;
        }

        $this->table(
            ['id', 'student_id', 'title', 'source', 'amount', 'paid', 'fund_id', 'created'],
            $charges->map(fn (FeeCharge $c) => [
                $c->id,
                $c->student_id,
                Str::limit($c->title, 40),
                $c->source ?? '—',
                $c->amount,
                $c->paid_amount,
                $c->fee_fund_id ?? '—',
                $c->created_at?->format('Y-m-d H:i') ?? '—',
            ])->all()
        );
        $this->newLine();
        $this->components->info('To delete specific rows: php artisan lms:cleanup-mistaken-charges --ids='.implode(',', $charges->pluck('id')->take(5)->all()).',... --force');

        return self::SUCCESS;
    }

    private function runAuto(): int
    {
        $q = $this->challanArtifactQuery();
        $ids = $q->pluck('id')->all();

        if ($ids === []) {
            $this->components->info('No charges matched the challan-artifact rules (source/meta). Try --list --student=ID and delete with --ids=.');

            return self::SUCCESS;
        }

        $this->components->info('Matched '.count($ids).' charge(s).');
        if ($this->option('dry-run') || ! $this->option('force')) {
            $sample = FeeCharge::query()->whereIn('id', array_slice($ids, 0, 15))->get(['id', 'student_id', 'title', 'source']);
            $this->table(['id', 'student_id', 'title', 'source'], $sample->map(fn ($c) => [$c->id, $c->student_id, Str::limit($c->title, 50), $c->source ?? '—'])->all());
            $this->components->warn('Re-run with --force to delete (omit --dry-run).');

            return self::SUCCESS;
        }

        $this->deleteChargeIds($ids);
        $this->components->info('Deleted '.count($ids).' charge(s) and related ledger rows.');

        return self::SUCCESS;
    }

    private function deleteByIds(array $ids): int
    {
        if ($ids === []) {
            $this->components->error('No ids given.');

            return self::FAILURE;
        }

        if (! $this->option('force')) {
            $this->components->error('Refusing to delete without --force.');

            return self::FAILURE;
        }

        $charges = FeeCharge::query()->whereIn('id', $ids)->get();
        $blocked = $charges->filter(fn (FeeCharge $c) => (float) $c->paid_amount > 0 || $c->allocations()->exists());

        if ($blocked->isNotEmpty()) {
            $this->components->error('Some ids have payments or allocations; remove those first: '.$blocked->pluck('id')->implode(', '));

            return self::FAILURE;
        }

        $validIds = $charges->pluck('id')->all();
        if (count($validIds) !== count($ids)) {
            $this->components->warn('Some ids do not exist; deleting valid ones only.');
        }

        $this->deleteChargeIds($validIds);
        $this->components->info('Deleted '.count($validIds).' charge(s).');

        return self::SUCCESS;
    }

    /**
     * @param  list<int>  $ids
     */
    private function deleteChargeIds(array $ids): void
    {
        DB::transaction(function () use ($ids): void {
            FeeLedgerEntry::query()
                ->where('reference_type', 'fee_charge')
                ->whereIn('reference_id', $ids)
                ->delete();

            FeeCharge::query()->whereIn('id', $ids)->delete();
        });
    }

    private function scopedUnpaidWithoutAllocations(Builder $query): Builder
    {
        $query->where('paid_amount', '<=', 0)
            ->whereDoesntHave('allocations');

        $studentId = $this->option('student');
        if ($studentId !== null && $studentId !== '') {
            $query->where('student_id', (int) $studentId);
        }

        return $query;
    }

    private function challanArtifactQuery(): Builder
    {
        $q = $this->scopedUnpaidWithoutAllocations(FeeCharge::query());

        $q->where(function ($w): void {
            $w->whereRaw('LOWER(COALESCE(source, "")) LIKE ?', ['%challan%'])
                ->orWhere(function ($m): void {
                    // JSON meta containing challan reference (MySQL / SQLite friendly loose match)
                    $m->whereNotNull('meta')
                        ->whereRaw('LOWER(CAST(meta AS CHAR)) LIKE ?', ['%challan%']);
                });
        });

        return $q;
    }

    /**
     * @return list<int>
     */
    private function parseIdsString(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        return collect(explode(',', $raw))
            ->map(fn (string $s) => (int) trim($s))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }
}
