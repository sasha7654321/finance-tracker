<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AnalyticsService
{
    public function budgetUsage(string $month, int $userId): Collection
    {
        $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $spending = Transaction::query()
            ->join('accounts', 'accounts.id', '=', 'transactions.account_id')
            ->join('categories as transaction_categories', 'transaction_categories.id', '=', 'transactions.category_id')
            ->where('accounts.user_id', $userId)
            ->where('transactions.type', 'expense')
            ->whereBetween('transactions.transaction_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('accounts.user_id, COALESCE(transaction_categories.parent_id, transaction_categories.id) AS category_id, SUM(transactions.amount_in_uah) AS spent_uah')
            ->groupBy('accounts.user_id')
            ->groupByRaw('COALESCE(transaction_categories.parent_id, transaction_categories.id)');

        return Budget::query()
            ->join('categories', 'categories.id', '=', 'budgets.category_id')
            ->leftJoinSub($spending, 'spending', function ($join) {
                $join->on('spending.user_id', '=', 'budgets.user_id')
                    ->on('spending.category_id', '=', 'budgets.category_id');
            })
            ->where('budgets.user_id', $userId)
            ->where('budgets.month_year', $month)
            ->select(['budgets.category_id', 'categories.name as category_name', 'budgets.limit_amount_uah'])
            ->selectRaw('COALESCE(spending.spent_uah, 0) AS spent_uah')
            ->orderBy('categories.name')
            ->get()
            ->map(function ($budget) {
                $limit = BigDecimal::of((string) $budget->limit_amount_uah);
                $spent = BigDecimal::of((string) $budget->spent_uah);
                $budget->limit_amount_uah = (string) $limit->toScale(2);
                $budget->spent_uah = (string) $spent->toScale(2);
                $budget->percent_used = $limit->isZero()
                    ? '0.0'
                    : (string) $spent->multipliedBy(100)->dividedBy($limit, 1, RoundingMode::HALF_UP);
                $budget->is_over_limit = $spent->isGreaterThan($limit);
                $budget->limit_display = $this->formatMoney($budget->limit_amount_uah);
                $budget->spent_display = $this->formatMoney($budget->spent_uah);

                return $budget;
            });
    }

    public function cashFlow(int $userId, int $months = 6): Collection
    {
        $start = now()->startOfMonth()->subMonths($months - 1);
        $end = now()->endOfMonth();
        $totals = Transaction::query()
            ->join('accounts', 'accounts.id', '=', 'transactions.account_id')
            ->where('accounts.user_id', $userId)
            ->whereIn('transactions.type', ['income', 'expense'])
            ->whereBetween('transactions.transaction_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw("TO_CHAR(transactions.transaction_date, 'YYYY-MM') AS month")
            ->selectRaw("SUM(CASE WHEN transactions.type = 'income' THEN transactions.amount_in_uah ELSE 0 END) AS income_uah")
            ->selectRaw("SUM(CASE WHEN transactions.type = 'expense' THEN transactions.amount_in_uah ELSE 0 END) AS expense_uah")
            ->groupByRaw("TO_CHAR(transactions.transaction_date, 'YYYY-MM')")
            ->get()
            ->keyBy('month');

        return collect(range(0, $months - 1))->map(function ($offset) use ($start, $totals) {
            $period = $start->copy()->addMonths($offset);
            $total = $totals->get($period->format('Y-m'));
            $income = BigDecimal::of((string) ($total->income_uah ?? '0'))->toScale(2);
            $expense = BigDecimal::of((string) ($total->expense_uah ?? '0'))->toScale(2);
            $net = $income->minus($expense)->toScale(2);

            return (object) [
                'month' => $period->format('Y-m'),
                'label' => $period->format('m.Y'),
                'income_uah' => (string) $income,
                'expense_uah' => (string) $expense,
                'net_uah' => (string) $net,
                'net_is_negative' => $net->isNegative(),
                'income_display' => $this->formatMoney((string) $income),
                'expense_display' => $this->formatMoney((string) $expense),
                'net_display' => $this->formatMoney((string) $net),
            ];
        });
    }

    public function sumMoney(Collection $rows, string $property): string
    {
        return (string) $rows->reduce(
            fn (BigDecimal $sum, $row) => $sum->plus((string) $row->{$property}),
            BigDecimal::zero(),
        )->toScale(2);
    }

    public function formatMoney(string $amount): string
    {
        $formatted = (string) BigDecimal::of($amount)->toScale(2);
        [$whole, $fraction] = explode('.', $formatted);
        $sign = str_starts_with($whole, '-') ? '-' : '';
        $whole = ltrim($whole, '-');
        $whole = preg_replace('/\\B(?=(\\d{3})+(?!\\d))/', ' ', $whole);

        return $sign.$whole.','.$fraction;
    }
}
