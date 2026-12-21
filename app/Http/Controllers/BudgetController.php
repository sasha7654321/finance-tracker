<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBudgetRequest;
use App\Http\Requests\UpdateBudgetRequest;
use App\Models\Budget;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BudgetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate(['month_year' => ['nullable', 'date_format:Y-m']]);
        $budgets = Budget::query()
            ->where('user_id', $request->user()->id)
            ->with('category')
            ->when($validated['month_year'] ?? null, fn ($query, $month) => $query->where('month_year', $month))
            ->orderByDesc('month_year')
            ->paginate(20)
            ->withQueryString();

        return response()->json($budgets);
    }

    public function store(StoreBudgetRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $category = Category::query()
            ->whereKey($data['category_id'])
            ->where('type', 'expense')
            ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', $request->user()->id))
            ->exists();

        if (!$category) {
            return back()->withErrors(['category_id' => 'Оберіть доступну категорію витрат'])->withInput();
        }

        $budget = Budget::updateOrCreate(
            ['user_id' => $request->user()->id, 'category_id' => $data['category_id'], 'month_year' => $data['month_year']],
            ['limit_amount_uah' => $data['limit_amount_uah']]
        );

        if (!$request->expectsJson()) {
            return redirect()->route('dashboard')->with('status', 'Ліміт бюджету збережено');
        }

        return response()->json($budget->load('category'), 201);
    }

    public function show(Request $request, Budget $budget): JsonResponse
    {
        Gate::authorize('view', $budget);

        return response()->json($budget->load('category'));
    }

    public function update(UpdateBudgetRequest $request, Budget $budget): JsonResponse
    {
        Gate::authorize('update', $budget);
        $data = $request->validated();
        $categoryId = $data['category_id'] ?? $budget->category_id;
        $category = Category::query()
            ->whereKey($categoryId)
            ->where('type', 'expense')
            ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', $request->user()->id))
            ->exists();

        if (!$category) {
            return response()->json(['message' => 'Оберіть доступну категорію витрат'], 422);
        }

        $budget->update($data);

        return response()->json($budget->refresh()->load('category'));
    }

    public function destroy(Request $request, Budget $budget): JsonResponse
    {
        Gate::authorize('delete', $budget);
        $budget->delete();

        return response()->json(null, 204);
    }
}
