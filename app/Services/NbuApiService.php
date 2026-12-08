<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\ExchangeRate;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class NbuApiService
{
    private $baseUrl = 'https://bank.gov.ua/NBUStatService/v1/statdirectory/exchange';

    public function fetchRates($date = null)
    {
        $url = $this->baseUrl . '?json';

        if ($date) {
            if (!Carbon::hasFormat($date, 'Y-m-d')) {
                throw new RuntimeException('Некоректний формат дати, потрібно YYYY-MM-DD');
            }
            $day = Carbon::createFromFormat('Y-m-d', $date);
            $url = $this->baseUrl . '?date=' . $day->format('Ymd') . '&json';
        }

        try {
            $response = Http::timeout(10)->acceptJson()->get($url);
        } catch (ConnectionException $e) {
            Log::error('НБУ: помилка підключення', ['message' => $e->getMessage()]);
            throw new RuntimeException('Не вдалося підключитися до сервера НБУ');
        }

        if ($response->failed()) {
            Log::error('НБУ: помилка відповіді', ['status' => $response->status()]);
            throw new RuntimeException('НБУ повернув помилку, код ' . $response->status());
        }

        $items = $response->json();

        if (!is_array($items)) {
            Log::error('НБУ: некоректна відповідь');
            throw new RuntimeException('НБУ повернув некоректну відповідь');
        }

        // мапінг JSON у простий масив
        $rates = [];
        foreach ($items as $item) {
            if (!isset($item['cc'], $item['rate'], $item['exchangedate'])) {
                continue;
            }

            try {
                $rateDate = Carbon::createFromFormat('d.m.Y', $item['exchangedate'])->toDateString();
            } catch (\Exception $e) {
                Log::error('НБУ: незвичний формат дати', ['exchangedate' => $item['exchangedate']]);
                throw new RuntimeException('Незвичний формат дати у відповіді НБУ');
            }

            $rates[] = [
                'code' => $item['cc'],
                'name' => $item['txt'] ?? $item['cc'],
                'rate' => number_format((float) $item['rate'], 4, '.', ''),
                'date' => $rateDate,
            ];
        }

        return $rates;
    }

    // Завантажує курси за дату і зберігає їх в exchange_rates
    public function syncRatesForDate($date)
    {
        $rates = $this->fetchRates($date);

        if (count($rates) === 0) {
            return 0;
        }

        // [код => id] активних валют
        $currencies = Currency::where('is_active', true)->pluck('id', 'code');
        $saved = 0;

        DB::transaction(function () use ($rates, $currencies, &$saved) {
            foreach ($rates as $rate) {
                if (!isset($currencies[$rate['code']])) {
                    continue;
                }

                // курс беремо з відповіді НБУ разом з його датою
                ExchangeRate::updateOrCreate(
                    ['currency_id' => $currencies[$rate['code']], 'rate_date' => $rate['date']],
                    ['rate_to_uah' => $rate['rate']]
                );
                $saved++;
            }
        });

        Log::info('НБУ: курси збережено', ['date' => $date, 'saved' => $saved]);

        return $saved;
    }
}
