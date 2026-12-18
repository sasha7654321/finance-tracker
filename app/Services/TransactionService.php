<?php

namespace App\Services;

use App\Exceptions\TransactionException;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Створення, редагування і видалення операцій.
 * Усе виконується в DB::transaction(), рахунки блокуються через lockForUpdate(),
 * current_balance змінюється лише тут.
 *
 * Валюта операції = валюта рахунку (currency_id заповнюється автоматично).
 */
class TransactionService
{
    public function __construct(private CurrencyConverterService $converter)
    {
    }

    public function create(User $user, array $data): Transaction
    {
        return DB::transaction(function () use ($user, $data) {
            $accounts = $this->lockAccounts($user, [
                $data['account_id'],
                $data['destination_account_id'] ?? null,
            ]);

            $transaction = Transaction::create($this->buildAttributes($user, $data, $accounts));

            $this->applyEffect($transaction, $accounts, 1);
            $this->saveAccounts($accounts);

            return $transaction->load(['account.currency', 'destinationAccount.currency', 'category']);
        });
    }

    public function update(User $user, int $transactionId, array $data): Transaction
    {
        return DB::transaction(function () use ($user, $transactionId, $data) {
            // блокуємо саму операцію, щоб два паралельні редагування не накладались
            $transaction = Transaction::whereKey($transactionId)->lockForUpdate()->firstOrFail();

            // блокуємо старі й нові рахунки (власність перевіряється для всіх)
            $accounts = $this->lockAccounts($user, [
                $transaction->account_id,
                $transaction->destination_account_id,
                $data['account_id'],
                $data['destination_account_id'] ?? null,
            ]);

            // 1) скасовуємо вплив старої версії, 2) застосовуємо нову
            $this->applyEffect($transaction, $accounts, -1);
            $transaction->update($this->buildAttributes($user, $data, $accounts));
            $this->applyEffect($transaction->refresh(), $accounts, 1);

            $this->saveAccounts($accounts);

            return $transaction->load(['account.currency', 'destinationAccount.currency', 'category']);
        });
    }

    public function delete(User $user, int $transactionId): void
    {
        DB::transaction(function () use ($user, $transactionId) {
            $transaction = Transaction::whereKey($transactionId)->lockForUpdate()->firstOrFail();

            $accounts = $this->lockAccounts($user, [
                $transaction->account_id,
                $transaction->destination_account_id,
            ]);

            $this->applyEffect($transaction, $accounts, -1);
            $transaction->delete();

            $this->saveAccounts($accounts);
        });
    }

    /**
     * Блокує рахунки користувача (SELECT ... FOR UPDATE).
     * Порядок за id однаковий скрізь - це виключає взаємні блокування (deadlock).
     *
     * @return Collection<int, Account> ключ - id рахунку
     */
    private function lockAccounts(User $user, array $ids): Collection
    {
        $ids = collect($ids)->filter()->map(fn ($id) => (int) $id)->unique()->sort()->values();

        $accounts = Account::with('currency')
            ->where('user_id', $user->id)
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($accounts->count() !== $ids->count()) {
            throw new TransactionException('Рахунок не знайдено або він вам не належить');
        }

        return $accounts;
    }

    /** Збирає поля запису transactions, рахує amount_in_uah, rate_used і суму переказу. */
    private function buildAttributes(User $user, array $data, Collection $accounts): array
    {
        $type = $data['type'];
        $date = $data['transaction_date'];
        $account = $accounts[(int) $data['account_id']];

        if ($account->is_archived) {
            throw new TransactionException('Рахунок архівовано, операції недоступні');
        }

        $amount = BigDecimal::of((string) $data['amount'])->toScale(2, RoundingMode::HALF_UP);
        if (!$amount->isGreaterThan(0)) {
            throw new TransactionException('Сума має бути більшою за нуль');
        }
        $amount = (string) $amount;

        $attrs = [
            'account_id' => $account->id,
            'category_id' => null,
            'type' => $type,
            'amount' => $amount,
            'currency_id' => $account->currency_id,
            'transaction_date' => $date,
            'destination_account_id' => null,
            'destination_amount' => null,
            'description' => $data['description'] ?? null,
        ];

        if ($type === 'transfer') {
            $destinationId = (int) ($data['destination_account_id'] ?? 0);
            if (!$destinationId || !isset($accounts[$destinationId])) {
                throw new TransactionException('Для переказу потрібен рахунок-отримувач');
            }
            if ($destinationId === $account->id) {
                throw new TransactionException('Не можна переказати кошти на той самий рахунок');
            }
            $destination = $accounts[$destinationId];
            if ($destination->is_archived) {
                throw new TransactionException('Рахунок-отримувач архівовано');
            }

            $converted = $this->converter->convert($amount, $account->currency, $destination->currency, $date);

            $attrs['rate_used'] = $converted['rate_used'];
            $attrs['amount_in_uah'] = $converted['amount_in_uah'];
            $attrs['destination_account_id'] = $destination->id;
            $attrs['destination_amount'] = $converted['amount'];

            return $attrs;
        }

        // income / expense: категорія обов'язкова, глобальна або користувача, того ж типу
        $categoryOk = !empty($data['category_id']) && Category::where('id', $data['category_id'])
            ->where('type', $type)
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id))
            ->exists();

        if (!$categoryOk) {
            throw new TransactionException('Оберіть категорію, що відповідає типу операції');
        }
        $attrs['category_id'] = (int) $data['category_id'];

        $rate = $this->converter->getRate($account->currency, $date)['rate'];
        $attrs['rate_used'] = $rate;
        $attrs['amount_in_uah'] = $this->converter->toUah($amount, $rate);

        return $attrs;
    }

    /**
     * Змінює баланси в пам'яті (без запису в БД).
     * $sign = 1 - застосувати операцію, -1 - скасувати.
     */
    private function applyEffect(Transaction $t, Collection $accounts, int $sign): void
    {
        $amount = BigDecimal::of((string) $t->amount);

        // income збільшує баланс, expense і transfer зменшують на рахунку-джерелі
        $delta = $t->type === 'income' ? $amount : $amount->negated();
        $this->adjust($accounts[$t->account_id], $delta->multipliedBy($sign));

        // перекази: на рахунок-отримувач зараховується збережена destination_amount
        if ($t->type === 'transfer' && $t->destination_account_id && $t->destination_amount !== null) {
            $this->adjust(
                $accounts[$t->destination_account_id],
                BigDecimal::of((string) $t->destination_amount)->multipliedBy($sign)
            );
        }
    }

    private function adjust(Account $account, BigDecimal $delta): void
    {
        $account->current_balance = (string) BigDecimal::of((string) $account->current_balance)
            ->plus($delta)
            ->toScale(2, RoundingMode::HALF_UP);
    }

    private function saveAccounts(Collection $accounts): void
    {
        $accounts->each->save(); // зберігаються лише змінені (dirty) рахунки
    }
}
