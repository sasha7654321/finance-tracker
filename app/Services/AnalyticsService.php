<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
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
            ->where('accounts.user_id', $userId)
            ->where('transactions.type', 'expense')
            ->whereBetween('transactions.transaction_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('accounts.user_id, transactions.category_id, SUM(transactions.amount_in_uah) AS spent_uah')
            ->groupBy('accounts.user_id', 'transactions.category_id');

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
                $limit = (float) $budget->limit_amount_uah;
                $spent = (float) $budget->spent_uah;
                $budget->percent_used = $limit > 0 ? round($spent / $limit * 100, 1) : 0;
                $budget->is_over_limit = $spent > $limit;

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
            $income = (float) ($total->income_uah ?? 0);
            $expense = (float) ($total->expense_uah ?? 0);

            return (object) [
                'month' => $period->format('Y-m'),
                'label' => $period->format('m.Y'),
                'income_uah' => $income,
                'expense_uah' => $expense,
                'net_uah' => $income - $expense,
            ];
        });
    }
}
