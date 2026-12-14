<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseBalanceAddition;
use App\Models\ExpenseCategory;
use App\Models\ExpenseDailyClose;
use App\Models\FeePayment;
use App\Models\Institute;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingExpenseModuleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::query()->where('role', 'admin')->firstOrFail();
    }

    private function instituteId(): int
    {
        return (int) Institute::query()->value('id');
    }

    public function test_day_close_and_monthly_report_flow(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->admin();
        $instituteId = $this->instituteId();
        $student = Student::query()->where('institute_id', $instituteId)->firstOrFail();

        $category = ExpenseCategory::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Refreshment',
            'sort_order' => 1,
        ]);

        $workDate = '2026-06-15';

        $this->actingAs($admin)
            ->post(route('accounting.day-close.balance.store'), [
                'date' => $workDate,
                'amount' => '100000',
                'source' => 'Cash from bank',
            ])
            ->assertRedirect(route('accounting.balance', ['date' => $workDate]));

        $this->actingAs($admin)
            ->post(route('accounting.day-close.expenses.store'), [
                'date' => $workDate,
                'category_id' => $category->id,
                'name' => 'Tea for Sir Saleem Shaheen meeting',
                'amount' => '2500',
            ])
            ->assertRedirect(route('accounting.day-close', ['date' => $workDate]));

        $this->actingAs($admin)
            ->post(route('accounting.day-close.expenses.store'), [
                'date' => $workDate,
                'category_id' => $category->id,
                'name' => 'Adeel travel allowance',
                'amount' => '1500',
            ])
            ->assertRedirect(route('accounting.day-close', ['date' => $workDate]));

        $this->actingAs($admin)
            ->post(route('accounting.day-close.close'), [
                'date' => $workDate,
                'notes' => 'Verified',
            ])
            ->assertRedirect(route('accounting.day-close', ['date' => $workDate]));

        $close = ExpenseDailyClose::query()->where('institute_id', $instituteId)->whereDate('close_date', $workDate)->first();
        $this->assertNotNull($close);
        $this->assertSame('96000.00', (string) $close->closing_cf);

        $nextDate = '2026-06-16';
        $response = $this->actingAs($admin)->get(route('accounting.day-close', ['date' => $nextDate]));
        $response->assertOk()->assertSee('96,000', false);

        FeePayment::query()->create([
            'institute_id' => $instituteId,
            'student_id' => $student->id,
            'receipt_no' => 'EXP-TEST-1',
            'amount' => 50000,
            'paid_on' => '2026-06-15',
            'method' => 'cash',
        ]);

        $report = $this->actingAs($admin)->get(route('accounting.expenses', ['month' => '2026-06']));
        $report->assertOk()
            ->assertSee('Refreshment', false)
            ->assertSee('Sir Saleem Shaheen', false)
            ->assertSee('Muhammad Adeel', false)
            ->assertSee('Category total matches grand total', false)
            ->assertSee('50,000', false);

        $this->actingAs($admin)
            ->get(route('accounting.expenses.print', ['month' => '2026-06']))
            ->assertOk()
            ->assertSee('Monthly Expense Report', false)
            ->assertSee('Print report', false);

        $this->actingAs($admin)
            ->get(route('accounting.balance', ['date' => $workDate]))
            ->assertOk()
            ->assertSee('Add balance entry', false);

        $this->actingAs($admin)
            ->get(route('accounting.categories'))
            ->assertOk()
            ->assertSee('Add category', false);
    }

    public function test_expense_rejected_when_balance_insufficient(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->admin();
        $instituteId = $this->instituteId();

        $category = ExpenseCategory::query()->create([
            'institute_id' => $instituteId,
            'name' => 'Stationery',
        ]);

        $workDate = now()->toDateString();

        $this->actingAs($admin)
            ->post(route('accounting.day-close.expenses.store'), [
                'date' => $workDate,
                'category_id' => $category->id,
                'name' => 'Paper',
                'amount' => '500',
            ])
            ->assertSessionHasErrors('amount');

        ExpenseBalanceAddition::query()->create([
            'institute_id' => $instituteId,
            'added_on' => $workDate,
            'amount' => 1000,
            'source' => 'Petty cash',
        ]);

        $this->actingAs($admin)
            ->post(route('accounting.day-close.expenses.store'), [
                'date' => $workDate,
                'category_id' => $category->id,
                'name' => 'Paper',
                'amount' => '500',
            ])
            ->assertRedirect(route('accounting.day-close', ['date' => $workDate]));

        $this->assertSame(1, Expense::query()->where('institute_id', $instituteId)->count());
    }

    public function test_accounting_routes_require_authentication(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('accounting.day-close'))->assertRedirect();
        $this->get(route('accounting.expenses'))->assertRedirect();
    }
}
