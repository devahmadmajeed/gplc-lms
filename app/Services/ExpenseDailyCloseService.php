<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\ExpenseBalanceAddition;
use App\Models\ExpenseDailyClose;
use App\Models\FeePayment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ExpenseDailyCloseService
{
    /** @var list<string> */
    public const PERSON_KEYWORDS = ['saleem', 'adeel'];

    public function openingCf(int $instituteId, Carbon $date): float
    {
        $previousDay = $date->copy()->subDay()->toDateString();

        $prevClose = ExpenseDailyClose::query()
            ->where('institute_id', $instituteId)
            ->whereDate('close_date', $previousDay)
            ->first();

        if ($prevClose !== null) {
            return (float) $prevClose->closing_cf;
        }

        $lastClose = ExpenseDailyClose::query()
            ->where('institute_id', $instituteId)
            ->whereDate('close_date', '<', $date->toDateString())
            ->orderByDesc('close_date')
            ->first();

        return $lastClose !== null ? (float) $lastClose->closing_cf : 0.0;
    }

    public function dailyClose(int $instituteId, Carbon $date): ?ExpenseDailyClose
    {
        return ExpenseDailyClose::query()
            ->where('institute_id', $instituteId)
            ->whereDate('close_date', $date->toDateString())
            ->first();
    }

    public function isDayClosed(int $instituteId, Carbon $date): bool
    {
        return $this->dailyClose($instituteId, $date) !== null;
    }

    /**
     * @return Collection<int, ExpenseBalanceAddition>
     */
    public function balanceAdditionsForDay(int $instituteId, Carbon $date): Collection
    {
        return ExpenseBalanceAddition::query()
            ->where('institute_id', $instituteId)
            ->whereDate('added_on', $date->toDateString())
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, Expense>
     */
    public function expensesForDay(int $instituteId, Carbon $date): Collection
    {
        return Expense::query()
            ->with('category')
            ->where('institute_id', $instituteId)
            ->whereDate('expense_date', $date->toDateString())
            ->orderBy('id')
            ->get();
    }

    public function fundAdditionsTotal(int $instituteId, Carbon $date): float
    {
        return (float) ExpenseBalanceAddition::query()
            ->where('institute_id', $instituteId)
            ->whereDate('added_on', $date->toDateString())
            ->sum('amount');
    }

    public function expensesTotal(int $instituteId, Carbon $date): float
    {
        return (float) Expense::query()
            ->where('institute_id', $instituteId)
            ->whereDate('expense_date', $date->toDateString())
            ->sum('amount');
    }

    public function availableBalance(int $instituteId, Carbon $date): float
    {
        $opening = $this->openingCf($instituteId, $date);
        $additions = $this->fundAdditionsTotal($instituteId, $date);
        $expenses = $this->expensesTotal($instituteId, $date);

        return max(0, $opening + $additions - $expenses);
    }

    public function closingCf(int $instituteId, Carbon $date): float
    {
        $opening = $this->openingCf($instituteId, $date);
        $additions = $this->fundAdditionsTotal($instituteId, $date);
        $expenses = $this->expensesTotal($instituteId, $date);

        return max(0, $opening + $additions - $expenses);
    }

    public function feeCollectionForDay(int $instituteId, Carbon $date): float
    {
        return (float) FeePayment::query()
            ->where('institute_id', $instituteId)
            ->whereNull('voided_at')
            ->whereDate('paid_on', $date->toDateString())
            ->sum('amount');
    }

    public function feeCollectionForMonth(int $instituteId, int $year, int $month): float
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        return (float) FeePayment::query()
            ->where('institute_id', $instituteId)
            ->whereNull('voided_at')
            ->whereDate('paid_on', '>=', $start->toDateString())
            ->whereDate('paid_on', '<=', $end->toDateString())
            ->sum('amount');
    }

    /**
     * @return array{
     *     expenses: Collection<int, Expense>,
     *     expenses_by_date: Collection<string, Collection<int, Expense>>,
     *     grand_total: float,
     *     category_totals: Collection<int, array{category_id: int, category_name: string, total: float}>,
     *     category_sum: float,
     *     categories_match_grand_total: bool,
     *     person_totals: array<string, float>,
     *     collection_total: float,
     *     month_label: string,
     * }
     */
    public function monthlyReport(int $instituteId, int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        $expenses = Expense::query()
            ->with('category')
            ->where('institute_id', $instituteId)
            ->whereDate('expense_date', '>=', $start->toDateString())
            ->whereDate('expense_date', '<=', $end->toDateString())
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        $grandTotal = (float) $expenses->sum('amount');

        $categoryTotals = $expenses
            ->groupBy('category_id')
            ->map(function (Collection $items, $categoryId) {
                $first = $items->first();

                return [
                    'category_id' => (int) $categoryId,
                    'category_name' => $first?->category?->name ?? 'Uncategorized',
                    'total' => (float) $items->sum('amount'),
                ];
            })
            ->sortBy('category_name')
            ->values();

        $categorySum = (float) $categoryTotals->sum('total');
        $categoriesMatch = abs($categorySum - $grandTotal) < 0.01;

        $personTotals = [];
        foreach (self::PERSON_KEYWORDS as $keyword) {
            $personTotals[$keyword] = (float) $expenses
                ->filter(fn (Expense $expense) => $expense->matchesPersonKeyword($keyword))
                ->sum('amount');
        }

        $expensesByDate = $expenses->groupBy(fn (Expense $expense) => $expense->expense_date->toDateString());

        return [
            'expenses' => $expenses,
            'expenses_by_date' => $expensesByDate,
            'grand_total' => $grandTotal,
            'category_totals' => $categoryTotals,
            'category_sum' => $categorySum,
            'categories_match_grand_total' => $categoriesMatch,
            'person_totals' => $personTotals,
            'collection_total' => $this->feeCollectionForMonth($instituteId, $year, $month),
            'month_label' => $start->format('F Y'),
        ];
    }
}
