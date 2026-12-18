<?php

namespace Tests\Feature;

use App\Exceptions\RateNotFoundException;
use App\Exceptions\TransactionException;
use App\Models\Account;
use App\Models\Category;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\User;
use App\Services\CurrencyConverterService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Currency $uah;
    private Currency $usd;
    private Category $food;
    private Category $salary;
    private TransactionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->uah = Currency::create(['code' => 'UAH', 'name' => 'Гривня', 'symbol' => '₴']);
        $this->usd = Currency::create(['code' => 'USD', 'name' => 'Долар', 'symbol' => '$']);
        $this->food = Category::create(['name' => 'Їжа', 'type' => 'expense']);
        $this->salary = Category::create(['name' => 'Зарплата', 'type' => 'income']);

        // п'ятниця 2026-12-11
        ExchangeRate::create(['currency_id' => $this->usd->id, 'rate_date' => '2026-12-11', 'rate_to_uah' => '41.5000']);

        $this->service = $this->app->make(TransactionService::class);
    }

    private function account(Currency $currency, string $balance, ?User $user = null): Account
    {
        return Account::create([
            'user_id' => ($user ?? $this->user)->id,
            'currency_id' => $currency->id,
            'name' => 'Рахунок ' . $currency->code,
            'initial_balance' => $balance,
            'current_balance' => $balance,
        ]);
    }

    public function test_rate_falls_back_to_last_known_date(): void
    {
        $converter = $this->app->make(CurrencyConverterService::class);

        // субота: курсу немає, береться п'ятничний
        $result = $converter->getRate($this->usd, '2026-12-12');

        $this->assertSame('41.5000', $result['rate']);
        $this->assertSame('2026-12-11', $result['rate_date']);
        $this->assertSame('1.0000', $converter->getRate($this->uah, '2026-12-12')['rate']);
    }

    public function test_rate_missing_before_first_known_date(): void
    {
        $this->expectException(RateNotFoundException::class);

        $this->app->make(CurrencyConverterService::class)->getRate($this->usd, '2026-12-01');
    }

    public function test_expense_fixes_rate_and_reduces_balance(): void
    {
        $account = $this->account($this->usd, '800.00');

        $t = $this->service->create($this->user, [
            'account_id' => $account->id,
            'type' => 'expense',
            'amount' => '100.00',
            'category_id' => $this->food->id,
            'transaction_date' => '2026-12-12',
        ]);

        $this->assertSame('41.5000', $t->rate_used);
        $this->assertSame('4150.00', $t->amount_in_uah);
        $this->assertSame('700.00', $account->fresh()->current_balance);
    }

    public function test_update_recalculates_balance(): void
    {
        $account = $this->account($this->uah, '1000.00');

        $t = $this->service->create($this->user, [
            'account_id' => $account->id,
            'type' => 'income',
            'amount' => '200.00',
            'category_id' => $this->salary->id,
            'transaction_date' => '2026-12-12',
        ]);
        $this->assertSame('1200.00', $account->fresh()->current_balance);

        $this->service->update($this->user, $t->id, [
            'account_id' => $account->id,
            'type' => 'expense',
            'amount' => '50.00',
            'category_id' => $this->food->id,
            'transaction_date' => '2026-12-12',
        ]);

        $this->assertSame('950.00', $account->fresh()->current_balance);
    }

    public function test_cross_currency_transfer_and_delete_restores_balances(): void
    {
        $uahAccount = $this->account($this->uah, '10000.00');
        $usdAccount = $this->account($this->usd, '0.00');

        $t = $this->service->create($this->user, [
            'account_id' => $uahAccount->id,
            'type' => 'transfer',
            'amount' => '4150.00',
            'destination_account_id' => $usdAccount->id,
            'transaction_date' => '2026-12-12',
        ]);

        $this->assertSame('100.00', $t->destination_amount);
        $this->assertSame('5850.00', $uahAccount->fresh()->current_balance);
        $this->assertSame('100.00', $usdAccount->fresh()->current_balance);

        // курс "змінили" в архіві - скасування все одно має бути точним
        ExchangeRate::where('currency_id', $this->usd->id)->update(['rate_to_uah' => '50.0000']);

        $this->service->delete($this->user, $t->id);

        $this->assertSame('10000.00', $uahAccount->fresh()->current_balance);
        $this->assertSame('0.00', $usdAccount->fresh()->current_balance);
    }

    public function test_cannot_use_foreign_account(): void
    {
        $other = User::factory()->create();
        $foreign = $this->account($this->uah, '100.00', $other);

        $this->expectException(TransactionException::class);

        $this->service->create($this->user, [
            'account_id' => $foreign->id,
            'type' => 'expense',
            'amount' => '10.00',
            'category_id' => $this->food->id,
            'transaction_date' => '2026-12-12',
        ]);
    }

    public function test_failed_operation_does_not_change_balance(): void
    {
        $account = $this->account($this->usd, '800.00');

        try {
            // курсу USD на 2026-12-01 немає - операція має відкотитись повністю
            $this->service->create($this->user, [
                'account_id' => $account->id,
                'type' => 'expense',
                'amount' => '100.00',
                'category_id' => $this->food->id,
                'transaction_date' => '2026-12-01',
            ]);
            $this->fail('Очікувався виняток RateNotFoundException');
        } catch (RateNotFoundException $e) {
            $this->assertSame('800.00', $account->fresh()->current_balance);
            $this->assertDatabaseCount('transactions', 0);
        }
    }
}
