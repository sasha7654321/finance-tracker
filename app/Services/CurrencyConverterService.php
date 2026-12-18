<?php

namespace App\Services;

use App\Exceptions\RateNotFoundException;
use App\Models\Currency;
use App\Models\ExchangeRate;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Конвертація валют за історичними курсами НБУ.
 * Усі суми - рядки, арифметика через BigDecimal (без float).
 */
class CurrencyConverterService
{
    public const BASE_CURRENCY = 'UAH';

    /**
     * Курс валюти до UAH на дату.
     * Шукає курс на точну дату, а якщо його немає (вихідний/свято) -
     * останній відомий курс до цієї дати.
     *
     * @return array{rate: string, rate_date: string} rate_date - дата курсу, який реально знайдено
     */
    public function getRate(Currency $currency, CarbonInterface|string $date): array
    {
        $date = Carbon::parse($date)->toDateString();

        // НБУ не віддає курс гривні до самої себе
        if ($currency->code === self::BASE_CURRENCY) {
            return ['rate' => '1.0000', 'rate_date' => $date];
        }

        // WHERE rate_date <= ? ORDER BY rate_date DESC LIMIT 1
        $row = ExchangeRate::where('currency_id', $currency->id)
            ->where('rate_date', '<=', $date)
            ->orderByDesc('rate_date')
            ->first();

        if (!$row) {
            throw new RateNotFoundException(
                "Немає курсу {$currency->code} на {$date} або раніше. Завантажте курси на сторінці «Архів курсів»."
            );
        }

        return [
            'rate' => (string) $row->rate_to_uah,
            'rate_date' => $row->rate_date->toDateString(),
        ];
    }

    /** Еквівалент суми в UAH: amount * rate, округлення до копійок. */
    public function toUah(string $amount, string $rate): string
    {
        return (string) BigDecimal::of($amount)
            ->multipliedBy($rate)
            ->toScale(2, RoundingMode::HALF_UP);
    }

    /**
     * Конвертація між двома валютами через гривню (для міжвалютних переказів).
     *
     * @return array{amount: string, amount_in_uah: string, rate_used: string}
     *   amount - сума у валюті $to; amount_in_uah і rate_used - для запису в транзакцію (валюта $from)
     */
    public function convert(string $amount, Currency $from, Currency $to, CarbonInterface|string $date): array
    {
        $fromRate = $this->getRate($from, $date)['rate'];
        $uah = BigDecimal::of($amount)->multipliedBy($fromRate);

        if ($from->id === $to->id) {
            $converted = BigDecimal::of($amount)->toScale(2, RoundingMode::HALF_UP);
        } else {
            $toRate = $this->getRate($to, $date)['rate'];
            $converted = $uah->dividedBy($toRate, 2, RoundingMode::HALF_UP);
        }

        return [
            'amount' => (string) $converted,
            'amount_in_uah' => (string) $uah->toScale(2, RoundingMode::HALF_UP),
            'rate_used' => $fromRate,
        ];
    }
}
