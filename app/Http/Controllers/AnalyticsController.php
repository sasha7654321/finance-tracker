<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\AnalyticsService;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function index(Request $request, AnalyticsService $analytics)
    {
        $validated = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = $validated['month'] ?? now()->format('Y-m');
        $userId = (int) $request->user()->id;
        $budgets = $analytics->budgetUsage($month, $userId);
        $categories = Category::query()
            ->where('type', 'expense')
            ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', $userId))
            ->orderBy('name')
            ->get();
        $accounts = $request->user()->accounts()
            ->with('currency')
            ->where('is_archived', false)
            ->orderBy('name')
            ->get();
        $budgetLimitTotal = $analytics->sumMoney($budgets, 'limit_amount_uah');
        $budgetSpentTotal = $analytics->sumMoney($budgets, 'spent_uah');
        $budgetRemaining = BigDecimal::of($budgetLimitTotal)->minus($budgetSpentTotal)->toScale(2);

        return view('analytics.index', [
            'month' => $month,
            'budgets' => $budgets,
            'categories' => $categories,
            'accounts' => $accounts,
            'budgetLimitTotalDisplay' => $analytics->formatMoney($budgetLimitTotal),
            'budgetSpentTotalDisplay' => $analytics->formatMoney($budgetSpentTotal),
            'budgetRemainingDisplay' => $analytics->formatMoney((string) $budgetRemaining),
            'budgetRemainingNegative' => $budgetRemaining->isNegative(),
            'cashFlowRows' => $analytics->cashFlow($userId),
        ]);
    }
}
