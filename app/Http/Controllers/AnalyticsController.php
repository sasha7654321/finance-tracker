<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Currency;
use App\Services\AnalyticsService;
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

        return view('analytics.index', [
            'month' => $month,
            'budgets' => $budgets,
            'categories' => $categories,
            'accounts' => $accounts,
            'currencies' => Currency::where('is_active', true)->orderBy('code')->get(),
            'budgetLimitTotal' => $budgets->sum(fn ($budget) => (float) $budget->limit_amount_uah),
            'budgetSpentTotal' => $budgets->sum(fn ($budget) => (float) $budget->spent_uah),
            'cashFlowRows' => $analytics->cashFlow($userId),
        ]);
    }
}
