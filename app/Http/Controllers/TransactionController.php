<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// CRUD операцій (JSON). Уся логіка балансів і курсів - у TransactionService.
class TransactionController extends Controller
{
    public function __construct(private TransactionService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'account_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = $this->ownedTransactions($request)
            ->with(['account.currency', 'destinationAccount.currency', 'category'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');

        if ($request->filled('account_id')) {
            $query->where('account_id', $request->account_id);
        }
        if ($request->filled('from')) {
            $query->whereDate('transaction_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('transaction_date', '<=', $request->to);
        }

        return response()->json($query->paginate(20)->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        $transaction = $this->service->create($request->user(), $this->validated($request));

        return response()->json($transaction, 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $transaction = $this->ownedTransactions($request)
            ->with(['account.currency', 'destinationAccount.currency', 'category'])
            ->findOrFail($id);

        return response()->json($transaction);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $transaction = $this->service->update($request->user(), $id, $this->validated($request));

        return response()->json($transaction);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->service->delete($request->user(), $id);

        return response()->json(null, 204);
    }

    // операції лише з рахунків поточного користувача
    private function ownedTransactions(Request $request)
    {
        return Transaction::whereHas('account', fn ($q) => $q->where('user_id', $request->user()->id));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'type' => ['required', Rule::in(['income', 'expense', 'transfer'])],
            'amount' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
            'transaction_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id', 'required_if:type,income,expense'],
            'destination_account_id' => ['nullable', 'integer', 'exists:accounts,id', 'required_if:type,transfer', 'different:account_id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}
