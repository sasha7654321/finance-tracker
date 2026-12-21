<?php

namespace Database\Seeders;

use App\Models\Budget;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class BudgetSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'test@example.com')->first();

        if (!$user) {
            return;
        }

        foreach (['Їжа' => 12000, 'Транспорт' => 3000, 'Комунальні послуги' => 5000, 'Розваги' => 2500] as $name => $limit) {
            $category = Category::query()
                ->whereNull('user_id')
                ->whereNull('parent_id')
                ->where('type', 'expense')
                ->where('name', $name)
                ->first();

            if ($category) {
                Budget::firstOrCreate(
                    ['user_id' => $user->id, 'category_id' => $category->id, 'month_year' => now()->format('Y-m')],
                    ['limit_amount_uah' => $limit]
                );
            }
        }
    }
}
