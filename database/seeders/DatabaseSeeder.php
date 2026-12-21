<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // порядок важливий: рахункам потрібні валюти
        $this->call([
            CurrencySeeder::class,
            CategorySeeder::class,
            AccountSeeder::class,
            BudgetSeeder::class,
        ]);
    }
}
