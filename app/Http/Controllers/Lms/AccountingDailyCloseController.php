<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Expense;
use App\Models\ExpenseBalanceAddition;
use App\Models\ExpenseCategory;
use App\Models\ExpenseDailyClose;
use App\Models\Institute;
use App\Services\ExpenseDailyCloseService;
use App\Support\MoneyAmount;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AccountingDailyCloseController extends Controller
{
    use ResolvesDefaultInstitute;

    public function __construct(
        private readonly ExpenseDailyCloseService $expenseService,
    ) {}

    public function index(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $instituteId = (int) $institute->id;
        $workDate = $this->resolveWorkDate($request);

        return view('lms.accounting.day-close', $this->dayContext($institute, $instituteId, $workDate));
    }

    public function balance(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $instituteId = (int) $institute->id;
        $workDate = $this->resolveWorkDate($request);
        $context = $this->dayContext($institute, $instituteId, $workDate);

        return view('lms.accounting.balance', $context);
    }

    public function categories(): View
    {
        $instituteId = (int) $this->defaultInstitute()->id;

        $allCategories = ExpenseCategory::query()
            ->where('institute_id', $instituteId)
            ->orderBy('name')
            ->get();

        return view('lms.accounting.categories', [
            'allCategories' => $allCategories,
        ]);
    }

    public function storeBalanceAddition(Request $request): RedirectResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'amount' => ['required', 'string', 'max:32'],
            'source' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $workDate = Carbon::parse($validated['date'])->startOfDay();

        if ($this->expenseService->isDayClosed($instituteId, $workDate)) {
            return back()->withErrors(['date' => 'This day is already closed. Reopen is not allowed.']);
        }

        $amountCents = MoneyAmount::parseToCents($validated['amount']);
        if ($amountCents === null || $amountCents <= 0) {
            return back()->withErrors(['amount' => 'Enter a valid amount greater than zero.']);
        }

        ExpenseBalanceAddition::query()->create([
            'institute_id' => $instituteId,
            'added_on' => $workDate->toDateString(),
            'amount' => MoneyAmount::centsToDecimal($amountCents),
            'source' => $validated['source'],
            'notes' => $validated['notes'] ?? null,
            'created_by_user_id' => Auth::id(),
        ]);

        return redirect()
            ->route('accounting.balance', ['date' => $workDate->toDateString()])
            ->with('status', 'Balance added successfully.');
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $workDate = Carbon::parse($validated['date'])->startOfDay();

        if ($this->expenseService->isDayClosed($instituteId, $workDate)) {
            return back()->withErrors(['date' => 'This day is already closed.']);
        }

        $category = ExpenseCategory::query()->findOrFail($validated['category_id']);
        abort_unless((int) $category->institute_id === $instituteId, 404);

        $amountCents = MoneyAmount::parseToCents($validated['amount']);
        if ($amountCents === null || $amountCents <= 0) {
            return back()->withErrors(['amount' => 'Enter a valid amount greater than zero.']);
        }

        $amount = (float) MoneyAmount::centsToDecimal($amountCents);
        $available = $this->expenseService->availableBalance($instituteId, $workDate);

        if ($amount > $available + 0.001) {
            return back()->withErrors([
                'amount' => 'Insufficient balance. Available: Rs. '.MoneyAmount::formatMoneyDisplay($available),
            ]);
        }

        Expense::query()->create([
            'institute_id' => $instituteId,
            'category_id' => $category->id,
            'expense_date' => $workDate->toDateString(),
            'name' => $validated['name'],
            'amount' => $amount,
            'notes' => $validated['notes'] ?? null,
            'created_by_user_id' => Auth::id(),
        ]);

        return redirect()
            ->route('accounting.day-close', ['date' => $workDate->toDateString()])
            ->with('status', 'Expense recorded.');
    }

    public function destroyExpense(Expense $expense): RedirectResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        abort_unless((int) $expense->institute_id === $instituteId, 404);

        $workDate = $expense->expense_date->copy()->startOfDay();

        if ($this->expenseService->isDayClosed($instituteId, $workDate)) {
            return back()->withErrors(['delete' => 'Cannot delete expenses from a closed day.']);
        }

        $dateString = $workDate->toDateString();
        $expense->delete();

        return redirect()
            ->route('accounting.day-close', ['date' => $dateString])
            ->with('status', 'Expense removed.');
    }

    public function destroyBalanceAddition(ExpenseBalanceAddition $balanceAddition): RedirectResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        abort_unless((int) $balanceAddition->institute_id === $instituteId, 404);

        $workDate = $balanceAddition->added_on->copy()->startOfDay();

        if ($this->expenseService->isDayClosed($instituteId, $workDate)) {
            return back()->withErrors(['delete' => 'Cannot remove balance from a closed day.']);
        }

        $dateString = $workDate->toDateString();
        $balanceAddition->delete();

        return redirect()
            ->route('accounting.balance', ['date' => $dateString])
            ->with('status', 'Balance entry removed.');
    }

    public function closeDay(Request $request): RedirectResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $workDate = Carbon::parse($validated['date'])->startOfDay();

        if ($this->expenseService->isDayClosed($instituteId, $workDate)) {
            return back()->withErrors(['date' => 'This day is already closed.']);
        }

        $openingCf = $this->expenseService->openingCf($instituteId, $workDate);
        $fundAdditionsTotal = $this->expenseService->fundAdditionsTotal($instituteId, $workDate);
        $expensesTotal = $this->expenseService->expensesTotal($instituteId, $workDate);
        $closingCf = $this->expenseService->closingCf($instituteId, $workDate);

        ExpenseDailyClose::query()->create([
            'institute_id' => $instituteId,
            'close_date' => $workDate->toDateString(),
            'opening_cf' => $openingCf,
            'fund_additions_total' => $fundAdditionsTotal,
            'expenses_total' => $expensesTotal,
            'closing_cf' => $closingCf,
            'notes' => $validated['notes'] ?? null,
            'closed_by_user_id' => Auth::id(),
            'closed_at' => now(),
        ]);

        return redirect()
            ->route('accounting.day-close', ['date' => $workDate->toDateString()])
            ->with('status', 'Day closed. Rs. '.MoneyAmount::formatMoneyDisplay($closingCf).' carried forward (CF).');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:128'],
        ]);

        $nextSort = (int) ExpenseCategory::query()
            ->where('institute_id', $instituteId)
            ->max('sort_order');

        ExpenseCategory::query()->create([
            'institute_id' => $instituteId,
            'name' => $validated['name'],
            'sort_order' => $nextSort + 1,
            'is_active' => true,
        ]);

        return redirect()
            ->route('accounting.categories')
            ->with('status', 'Category added.');
    }

    public function updateCategory(Request $request, ExpenseCategory $category): RedirectResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        abort_unless((int) $category->institute_id === $instituteId, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:128'],
        ]);

        $category->update([
            'name' => $validated['name'],
        ]);

        return redirect()
            ->route('accounting.categories')
            ->with('status', 'Category updated.');
    }

    public function destroyCategory(ExpenseCategory $category): RedirectResponse
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        abort_unless((int) $category->institute_id === $instituteId, 404);

        if ($category->expenses()->exists()) {
            return back()->withErrors(['delete' => 'Cannot delete a category that has expenses.']);
        }

        $category->delete();

        return redirect()
            ->route('accounting.categories')
            ->with('status', 'Category deleted.');
    }

    private function resolveWorkDate(Request $request): Carbon
    {
        $dateInput = $request->string('date')->toString();

        return filled($dateInput)
            ? Carbon::parse($dateInput)->startOfDay()
            : now()->startOfDay();
    }

    /**
     * @return array<string, mixed>
     */
    private function dayContext(Institute $institute, int $instituteId, Carbon $workDate): array
    {
        $dailyClose = $this->expenseService->dailyClose($instituteId, $workDate);
        $isClosed = $dailyClose !== null;

        $openingCf = $isClosed ? (float) $dailyClose->opening_cf : $this->expenseService->openingCf($instituteId, $workDate);
        $fundAdditions = $this->expenseService->balanceAdditionsForDay($instituteId, $workDate);
        $expenses = $this->expenseService->expensesForDay($instituteId, $workDate);
        $fundAdditionsTotal = $isClosed ? (float) $dailyClose->fund_additions_total : $this->expenseService->fundAdditionsTotal($instituteId, $workDate);
        $expensesTotal = $isClosed ? (float) $dailyClose->expenses_total : $this->expenseService->expensesTotal($instituteId, $workDate);
        $closingCf = $isClosed ? (float) $dailyClose->closing_cf : $this->expenseService->closingCf($instituteId, $workDate);

        $categories = ExpenseCategory::query()
            ->where('institute_id', $instituteId)
            ->orderBy('name')
            ->get();

        return [
            'institute' => $institute,
            'workDate' => $workDate,
            'dateInput' => $workDate->toDateString(),
            'isClosed' => $isClosed,
            'dailyClose' => $dailyClose,
            'openingCf' => $openingCf,
            'fundAdditions' => $fundAdditions,
            'expenses' => $expenses,
            'fundAdditionsTotal' => $fundAdditionsTotal,
            'expensesTotal' => $expensesTotal,
            'closingCf' => $closingCf,
            'availableBalance' => $closingCf,
            'feeCollection' => $this->expenseService->feeCollectionForDay($instituteId, $workDate),
            'categories' => $categories,
        ];
    }
}
