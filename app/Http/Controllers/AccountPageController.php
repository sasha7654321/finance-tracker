<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountPageController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'initial_balance' => ['required', 'numeric', 'min:0', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
        ]);

        $currency = Currency::query()->whereKey($data['currency_id'])->where('is_active', true)->exists();
        if (!$currency) {
            return back()->withErrors(['currency_id' => 'Оберіть активну валюту'])->withInput();
        }

        $request->user()->accounts()->create([
            'currency_id' => $data['currency_id'],
            'name' => $data['name'],
            'initial_balance' => $data['initial_balance'],
            'current_balance' => $data['initial_balance'],
        ]);

        return redirect()->route('dashboard')->with('status', 'Рахунок створено');
    }
}
