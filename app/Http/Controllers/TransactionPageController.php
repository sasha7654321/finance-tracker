<?php

namespace App\Http\Controllers;

use App\Exceptions\RateNotFoundException;
use App\Exceptions\TransactionException;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class TransactionPageController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'account_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $accounts = $user->accounts()->with('currency')->where('is_archived', false)->orderBy('name')->get();
        $categories = Category::query()
            ->where(fn ($query) => $query->whereNull('user_id')->orWhere('user_id', $user->id))
            ->orderBy('name')
            ->get();

        $query = Transaction::query()
            ->whereHas('account', fn ($builder) => $builder->where('user_id', $user->id))
            ->with(['account.currency', 'destinationAccount.currency', 'category'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');

        if (!empty($validated['from'])) {
            $query->whereDate('transaction_date', '>=', $validated['from']);
        }
        if (!empty($validated['to'])) {
            $query->whereDate('transaction_date', '<=', $validated['to']);
        }
        if (!empty($validated['account_id'])) {
            $query->where('account_id', $validated['account_id']);
        }
        if (!empty($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        return view('transactions.index', [
            'accounts' => $accounts,
            'categories' => $categories,
            'transactions' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function store(Request $request, TransactionService $service): RedirectResponse
    {
        $data = $request->validate([
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $request->user()->id)],
            'type' => ['required', Rule::in(['income', 'expense', 'transfer'])],
            'amount' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
            'transaction_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'category_id' => ['nullable', 'integer', 'required_if:type,income,expense'],
            'destination_account_id' => ['nullable', 'integer', 'required_if:type,transfer', 'different:account_id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $service->create($request->user(), $data);
        } catch (TransactionException|RateNotFoundException $exception) {
            return back()->withErrors(['transaction' => $exception->getMessage()])->withInput();
        }

        return redirect()->route('dashboard')->with('status', 'Операцію збережено, баланс рахунку оновлено');
    }
}
