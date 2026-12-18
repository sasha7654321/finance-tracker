<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// CRUD рахунків (JSON). Баланс змінюється лише через TransactionService.
class AccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $accounts = $request->user()->accounts()
            ->with('currency')
            ->where('is_archived', false)
            ->orderBy('name')
            ->get();

        return response()->json($accounts);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'initial_balance' => ['nullable', 'numeric', 'regex:/^-?\d{1,12}(\.\d{1,2})?$/'],
        ]);

        $balance = $data['initial_balance'] ?? 0;

        $account = $request->user()->accounts()->create([
            'name' => $data['name'],
            'currency_id' => $data['currency_id'],
            'initial_balance' => $balance,
            'current_balance' => $balance,
        ]);

        return response()->json($account->load('currency'), 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $account = $request->user()->accounts()->with('currency')->findOrFail($id);

        return response()->json($account);
    }

    // змінюється лише назва і прапорець архіву (валюта та баланс - ні)
    public function update(Request $request, int $id): JsonResponse
    {
        $account = $request->user()->accounts()->findOrFail($id);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'is_archived' => ['sometimes', 'boolean'],
        ]);

        $account->update($data);

        return response()->json($account->load('currency'));
    }

    // рахунок з історією операцій не видаляємо (щоб не зникли транзакції), а архівуємо
    public function destroy(Request $request, int $id): JsonResponse
    {
        $account = $request->user()->accounts()->findOrFail($id);

        $hasHistory = $account->transactions()->exists() || $account->incomingTransfers()->exists();

        if ($hasHistory) {
            $account->update(['is_archived' => true]);

            return response()->json(['message' => 'Рахунок має операції, тому його архівовано']);
        }

        $account->delete();

        return response()->json(null, 204);
    }
}
