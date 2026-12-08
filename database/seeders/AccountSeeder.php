<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Currency;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AccountSeeder extends Seeder
{
    public function run(): void
    {
        // тестовий користувач (пароль: password)
        $user = User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => Hash::make('password')]
        );

        $uah = Currency::where('code', 'UAH')->first();
        $usd = Currency::where('code', 'USD')->first();

        $accounts = [
            ['name' => 'Готівка', 'currency_id' => $uah->id, 'balance' => 5000],
            ['name' => 'Monobank', 'currency_id' => $uah->id, 'balance' => 12000],
            ['name' => 'Валютна картка', 'currency_id' => $usd->id, 'balance' => 800],
        ];

        foreach ($accounts as $account) {
            Account::firstOrCreate(
                ['user_id' => $user->id, 'name' => $account['name']],
                [
                    'currency_id' => $account['currency_id'],
                    'initial_balance' => $account['balance'],
                    'current_balance' => $account['balance'],
                ]
            );
        }
    }
}
