<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // глобальні категорії доходів
        $income = ['Зарплата', 'Подарунки', 'Інші доходи'];

        foreach ($income as $name) {
            Category::firstOrCreate([
                'user_id' => null,
                'name' => $name,
                'type' => 'income',
                'parent_id' => null,
            ]);
        }

        // категорії витрат з підкатегоріями
        $expense = [
            'Їжа' => ['Супермаркети', 'Кафе та ресторани'],
            'Транспорт' => ['Громадський транспорт', 'Таксі'],
            'Комунальні послуги' => [],
            'Розваги' => [],
        ];

        foreach ($expense as $parentName => $children) {
            $parent = Category::firstOrCreate([
                'user_id' => null,
                'name' => $parentName,
                'type' => 'expense',
                'parent_id' => null,
            ]);

            foreach ($children as $childName) {
                Category::firstOrCreate([
                    'user_id' => null,
                    'name' => $childName,
                    'type' => 'expense',
                    'parent_id' => $parent->id,
                ]);
            }
        }
    }
}
