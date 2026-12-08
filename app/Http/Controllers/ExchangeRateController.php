<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Services\NbuApiService;
use Illuminate\Http\Request;
use RuntimeException;

class ExchangeRateController extends Controller
{
    // Архів курсів
    public function index(Request $request)
    {
        $request->validate([
            'currency' => 'nullable|string|max:3',
            'rate_date' => 'nullable|date',
        ]);

        $query = ExchangeRate::with('currency')
            ->orderByDesc('rate_date')
            ->orderBy('currency_id');

        if ($request->filled('currency')) {
            $query->whereHas('currency', function ($q) use ($request) {
                $q->where('code', $request->currency);
            });
        }

        if ($request->filled('rate_date')) {
            $query->whereDate('rate_date', $request->rate_date);
        }

        $rates = $query->paginate(20)->withQueryString();
        $currencies = Currency::where('is_active', true)->orderBy('code')->get();

        return view('exchange-rates.index', compact('rates', 'currencies'));
    }

    // Ручне завантаження курсів з НБУ за обрану дату
    public function fetch(Request $request, NbuApiService $service)
    {
        $request->validate([
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
        ]);

        try {
            $saved = $service->syncRatesForDate($request->date);
        } catch (RuntimeException $e) {
            return back()->withErrors(['date' => $e->getMessage()])->withInput();
        }

        if ($saved === 0) {
            return back()->withErrors(['date' => 'НБУ не повернув курси для активних валют на цю дату'])->withInput();
        }

        return redirect()->route('exchange-rates.index')
            ->with('status', 'Збережено курсів: ' . $saved);
    }
}
