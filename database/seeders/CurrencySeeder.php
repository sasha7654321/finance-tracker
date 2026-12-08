<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            ['code' => 'UAH', 'name' => 'Українська гривня', 'symbol' => '₴'],
            ['code' => 'USD', 'name' => 'Долар США', 'symbol' => '$'],
            ['code' => 'EUR', 'name' => 'Євро', 'symbol' => '€'],
            ['code' => 'PLN', 'name' => 'Польський злотий', 'symbol' => 'zł'],
        ];

        foreach ($currencies as $currency) {
            Currency::firstOrCreate(
                ['code' => $currency['code']],
                ['name' => $currency['name'], 'symbol' => $currency['symbol'], 'is_active' => true]
            );
        }
    }
}
