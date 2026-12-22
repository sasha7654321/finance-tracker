<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsServiceTest extends TestCase
{
    use RefreshDatabase;

    private Currency $currency;

    protected function setUp(): void
    {
        parent::setUp();

        $this->currency = Currency::create([
            'code' => 'UAH',
            'name' => 'Українська гривня',
            'symbol' => '₴',
            'is_active' => true,
        ]);
    }

    public function test_expense_in_child_category_counts_toward_parent_budget(): void
    {
        $user = User::factory()->create();
        $account = $this->account($user);
        $parent = $this->category('Їжа');
        $child = $this->category('Супермаркети', $parent->id);
        $this->budget($user, $parent, '100.00');
        $this->expense($account, $child, '25.40', now()->format('Y-m-d'));

        $budget = app(AnalyticsService::class)->budgetUsage(now()->format('Y-m'), $user->id)->sole();

        $this->assertSame('25.40', $budget->spent_uah);
        $this->assertSame('25.4', $budget->percent_used);
        $this->assertFalse($budget->is_over_limit);
    }

    public function test_budget_usage_marks_limit_overrun(): void
    {
        $user = User::factory()->create();
        $account = $this->account($user);
        $category = $this->category('Їжа');
        $this->budget($user, $category, '100.00');
        $this->expense($account, $category, '120.00', now()->format('Y-m-d'));

        $budget = app(AnalyticsService::class)->budgetUsage(now()->format('Y-m'), $user->id)->sole();

        $this->assertSame('120.00', $budget->spent_uah);
        $this->assertSame('120.0', $budget->percent_used);
        $this->assertTrue($budget->is_over_limit);
    }

    public function test_cash_flow_returns_exact_uah_totals_for_multiple_months(): void
    {
        $user = User::factory()->create();
        $account = $this->account($user);
        $category = $this->category('Різне');
        $previousMonth = now()->subMonthNoOverflow()->startOfMonth()->format('Y-m-d');
        $currentMonth = now()->startOfMonth()->format('Y-m-d');
        $this->transaction($account, $category, 'income', '1234.56', $previousMonth);
        $this->transaction($account, $category, 'expense', '34.56', $previousMonth);
        $this->transaction($account, $category, 'income', '20.10', $currentMonth);

        $rows = app(AnalyticsService::class)->cashFlow($user->id, 2);

        $this->assertCount(2, $rows);
        $this->assertSame('1234.56', $rows[0]->income_uah);
        $this->assertSame('34.56', $rows[0]->expense_uah);
        $this->assertSame('1200.00', $rows[0]->net_uah);
        $this->assertSame('20.10', $rows[1]->income_uah);
        $this->assertSame('0.00', $rows[1]->expense_uah);
    }

    public function test_budget_usage_is_isolated_between_users(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = $this->category('Їжа');
        $this->budget($owner, $category, '300.00');
        $this->budget($otherUser, $category, '500.00');
        $this->expense($this->account($owner), $category, '45.20', now()->format('Y-m-d'));
        $this->expense($this->account($otherUser), $category, '410.80', now()->format('Y-m-d'));

        $budget = app(AnalyticsService::class)->budgetUsage(now()->format('Y-m'), $owner->id)->sole();

        $this->assertSame('45.20', $budget->spent_uah);
        $this->assertSame('15.1', $budget->percent_used);
    }

    private function account(User $user): Account
    {
        return Account::create([
            'user_id' => $user->id,
            'currency_id' => $this->currency->id,
            'name' => 'Готівка',
            'initial_balance' => '0.00',
            'current_balance' => '0.00',
            'is_archived' => false,
        ]);
    }

    private function category(string $name, ?int $parentId = null): Category
    {
        return Category::create([
            'name' => $name,
            'type' => 'expense',
            'parent_id' => $parentId,
        ]);
    }

    private function budget(User $user, Category $category, string $limit): Budget
    {
        return Budget::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'month_year' => now()->format('Y-m'),
            'limit_amount_uah' => $limit,
        ]);
    }

    private function expense(Account $account, Category $category, string $amount, string $date): Transaction
    {
        return $this->transaction($account, $category, 'expense', $amount, $date);
    }

    private function transaction(Account $account, Category $category, string $type, string $amount, string $date): Transaction
    {
        return Transaction::create([
            'account_id' => $account->id,
            'category_id' => $category->id,
            'type' => $type,
            'amount' => $amount,
            'currency_id' => $this->currency->id,
            'amount_in_uah' => $amount,
            'rate_used' => '1.0000',
            'transaction_date' => $date,
        ]);
    }
}
