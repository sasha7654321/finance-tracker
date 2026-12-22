<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Category;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Демо-дані для захисту: курси, бюджетні витрати, доходи і перекази за 6 місяців
 * для test@example.com. Операції створюються через TransactionService, тому
 * rate_used, amount_in_uah і баланси рахунків рахуються так само, як у реальній роботі.
 *
 * Запуск (після migrate:fresh --seed):
 *   php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    private const MONTHS = 6;

    public function run(): void
    {
        $user = User::where('email', 'test@example.com')->first();

        if (!$user) {
            $this->command?->warn('Користувача test@example.com немає. Спершу виконайте migrate:fresh --seed.');

            return;
        }

        // повторний запуск не дублює операції
        if (Transaction::where('description', 'like', '[demo]%')->exists()) {
            $this->command?->info('Демо-дані вже створені. Для чистої бази: migrate:fresh --seed.');

            return;
        }

        $this->seedRates();
        $this->seedTransactions($user);
    }

    /**
     * Демо-курси лише по робочих днях: на вихідні курсу немає, тому
     * операції за суботу й неділю використовують fallback на п'ятницю.
     * Уже завантажені справжні курси НБУ не перезаписуються.
     */
    private function seedRates(): void
    {
        $bases = [
            'USD' => [41.20, 0.70],
            'EUR' => [48.30, 0.80],
            'PLN' => [11.35, 0.15],
        ];

        $currencies = Currency::whereIn('code', array_keys($bases))->get()->keyBy('code');
        $day = now()->subMonths(self::MONTHS)->startOfMonth();
        $end = now();

        for ($i = 0; $day->lte($end); $day->addDay(), $i++) {
            if ($day->isWeekend()) {
                continue;
            }

            foreach ($bases as $code => [$base, $amplitude]) {
                if (!isset($currencies[$code])) {
                    continue;
                }

                ExchangeRate::firstOrCreate(
                    ['currency_id' => $currencies[$code]->id, 'rate_date' => $day->toDateString()],
                    ['rate_to_uah' => number_format($base + sin($i / 9) * $amplitude, 4, '.', '')]
                );
            }
        }
    }

    private function seedTransactions(User $user): void
    {
        $accounts = Account::where('user_id', $user->id)->get()->keyBy('name');
        $categories = Category::whereNull('user_id')->get()->keyBy('name');

        foreach (['Готівка', 'Monobank', 'Валютна картка'] as $name) {
            if (!isset($accounts[$name])) {
                $this->command?->warn("Рахунок «{$name}» не знайдено. Спершу виконайте migrate:fresh --seed.");

                return;
            }
        }

        $service = app(TransactionService::class);
        $first = now()->startOfMonth()->subMonths(self::MONTHS - 1);

        foreach ($this->buildEvents($first) as $event) {
            $payload = [
                'account_id' => $accounts[$event['account']]->id,
                'type' => $event['type'],
                'amount' => $event['amount'],
                'transaction_date' => $event['date'],
                'description' => '[demo] ' . $event['description'],
            ];

            if ($event['type'] === 'transfer') {
                $payload['destination_account_id'] = $accounts[$event['destination']]->id;
            } else {
                $category = $categories[$event['category']] ?? null;
                if (!$category) {
                    continue;
                }
                $payload['category_id'] = $category->id;
            }

            $service->create($user, $payload);
        }

        $this->command?->info('Демо-дані створено.');
    }

    /** Список операцій за всі місяці в хронологічному порядку (майбутні дати пропускаються). */
    private function buildEvents(Carbon $first): array
    {
        $events = [];
        $today = now()->toDateString();

        for ($m = 0; $m < self::MONTHS; $m++) {
            $month = $first->copy()->addMonths($m);

            // $base - ціла сума, $step додає невелику різницю між місяцями
            $add = function (
                int $day,
                string $account,
                string $type,
                int $base,
                string $description,
                ?string $category = null,
                ?string $destination = null,
                int $step = 50
            ) use (&$events, $month, $m, $today) {
                $date = $month->copy()->day($day)->toDateString();
                if ($date > $today) {
                    return;
                }

                $amount = sprintf('%d.00', $base + (($m * 7 + $day * 3) % 5) * $step);
                $events[] = compact('date', 'account', 'type', 'amount', 'description', 'category', 'destination');
            };

            $add(1, 'Готівка', 'income', 1500, 'Підробіток', 'Інші доходи', null, 0);
            $add(2, 'Готівка', 'expense', 700, 'Проїзд', 'Громадський транспорт', null, 20);
            $add(3, 'Monobank', 'expense', 1800, 'Продукти', 'Супермаркети');
            $add(5, 'Monobank', 'income', 42000, 'Зарплата', 'Зарплата', null, 0);
            if ($m % 2 === 0) {
                $add(7, 'Monobank', 'transfer', 8000, 'Переказ на валютну картку', null, 'Валютна картка', 0);
            }
            $add(9, 'Monobank', 'expense', 2100, 'Продукти', 'Супермаркети');
            $add(11, 'Monobank', 'expense', 650, 'Кафе', 'Кафе та ресторани');
            $add(14, 'Валютна картка', 'expense', 15, 'Підписка', 'Розваги', null, 0);
            $add(15, 'Валютна картка', 'income', 250, 'Фріланс', 'Інші доходи', null, 10);
            $add(16, 'Monobank', 'expense', 2400, 'Продукти', 'Супермаркети');
            $add(18, 'Готівка', 'expense', 350, 'Таксі', 'Таксі', null, 20);
            $add(20, 'Monobank', 'expense', 820, 'Ресторан', 'Кафе та ресторани');
            $add(21, 'Monobank', 'expense', 1200, 'Кіно та розваги', 'Розваги', null, 100);
            $add(23, 'Monobank', 'expense', 1950, 'Продукти', 'Супермаркети');
            $add(25, 'Monobank', 'expense', 3200, 'Комунальні послуги', 'Комунальні послуги', null, 40);
        }

        usort($events, fn ($a, $b) => strcmp($a['date'], $b['date']));

        return $events;
    }
}
