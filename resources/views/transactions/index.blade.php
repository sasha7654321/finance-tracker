<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Операції сімейного бюджету</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #111310; color: #f3f5ef; font-family: Arial, sans-serif; }
        main { max-width: 1120px; margin: auto; padding: 28px 18px 50px; }
        header { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 32px; }
        nav { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        a, button { display: inline-flex; min-height: 42px; align-items: center; justify-content: center; padding: 0 15px; border: 1px solid #30332c; border-radius: 12px; color: #e4e6de; background: #1b1d19; text-decoration: none; font: inherit; cursor: pointer; }
        .primary { color: #171911; background: #d7fb35; border-color: #d7fb35; font-weight: 700; }
        h1 { margin: 0; font-size: clamp(30px, 5vw, 44px); }
        h2 { margin: 0 0 18px; font-size: 19px; }
        .subtitle { margin: 9px 0 24px; color: #a0a397; }
        .card { margin: 16px 0; padding: 22px; border: 1px solid #292c26; border-radius: 22px; background: #1a1c18; }
        .form-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 13px; }
        label { display: grid; gap: 7px; color: #aeb1a6; font-size: 13px; }
        input, select { width: 100%; min-height: 44px; padding: 0 12px; border: 1px solid #363930; border-radius: 11px; color: #f3f5ef; background: #111310; font: inherit; }
        .wide { grid-column: span 2; }
        .actions { display: flex; align-items: end; }
        .notice { margin-bottom: 15px; padding: 12px 14px; border-radius: 12px; color: #d7fb35; background: #252b16; }
        .errors { margin-bottom: 15px; color: #ff958c; }
        .filter { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)) auto auto; gap: 10px; align-items: end; margin-bottom: 16px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 13px 10px; border-bottom: 1px solid #2a2d27; text-align: left; white-space: nowrap; }
        th { color: #92968c; font-size: 12px; text-transform: uppercase; }
        .income { color: #d7fb35; }
        .expense { color: #ff958c; }
        .pager { display: flex; justify-content: space-between; margin-top: 16px; color: #a0a397; }
        .pager a { color: #d7fb35; }
        .empty { color: #a0a397; padding: 18px 0; }
        @media (max-width: 760px) { main { padding: 18px 12px 36px; } header { align-items: flex-start; flex-direction: column; } .form-grid, .filter { grid-template-columns: 1fr; } .wide { grid-column: auto; } .card { padding: 16px; } }
    </style>
</head>
<body>
<main>
    <header>
        <div><h1>Операції</h1><p class="subtitle">Додавайте доходи, витрати та перекази. Баланс оновлюється автоматично.</p></div>
        <nav><a href="{{ route('dashboard') }}">Сімейний бюджет</a><a href="{{ route('exchange-rates.index') }}">Курси НБУ</a><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Вийти</button></form></nav>
    </header>

    @if (session('status'))<div class="notice">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="errors">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    <section class="card">
        <h2>Додати операцію</h2>
        @if ($accounts->isEmpty())
            <p class="empty">Рахунків поки немає. Спочатку створіть рахунок на сторінці сімейного бюджету.</p>
        @else
            <form method="POST" action="{{ route('transactions.page.store') }}">
                @csrf
                <div class="form-grid">
                    <label>Тип
                        <select name="type" id="type" required>
                            <option value="expense" @selected(old('type', 'expense') === 'expense')>Витрата</option>
                            <option value="income" @selected(old('type') === 'income')>Дохід</option>
                            <option value="transfer" @selected(old('type') === 'transfer')>Переказ між рахунками</option>
                        </select>
                    </label>
                    <label>Рахунок
                        <select name="account_id" required>@foreach ($accounts as $account)<option value="{{ $account->id }}" @selected(old('account_id') == $account->id)>{{ $account->name }} ({{ $account->currency->code }})</option>@endforeach</select>
                    </label>
                    <label id="category-field">Категорія
                        <select name="category_id"><option value="">Оберіть категорію</option>@foreach ($categories as $category)<option value="{{ $category->id }}" data-type="{{ $category->type }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select>
                    </label>
                    <label id="destination-field">Рахунок-отримувач
                        <select name="destination_account_id"><option value="">Оберіть рахунок</option>@foreach ($accounts as $account)<option value="{{ $account->id }}" @selected(old('destination_account_id') == $account->id)>{{ $account->name }} ({{ $account->currency->code }})</option>@endforeach</select>
                    </label>
                    <label>Сума<input type="number" name="amount" min="0.01" step="0.01" value="{{ old('amount') }}" required></label>
                    <label>Дата<input type="date" name="transaction_date" value="{{ old('transaction_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required></label>
                    <label class="wide">Опис<input type="text" name="description" maxlength="1000" value="{{ old('description') }}" placeholder="Наприклад, продукти"></label>
                    <div class="actions"><button class="primary" type="submit">Зберегти</button></div>
                </div>
            </form>
        @endif
    </section>

    <section class="card">
        <h2>Історія операцій</h2>
        <form class="filter" method="GET" action="{{ route('transactions.page.index') }}">
            <label>Від<input type="date" name="from" value="{{ request('from') }}"></label>
            <label>До<input type="date" name="to" value="{{ request('to') }}"></label>
            <label>Рахунок<select name="account_id"><option value="">Усі рахунки</option>@foreach ($accounts as $account)<option value="{{ $account->id }}" @selected(request('account_id') == $account->id)>{{ $account->name }}</option>@endforeach</select></label>
            <label>Категорія<select name="category_id"><option value="">Усі категорії</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
            <button class="primary" type="submit">Фільтрувати</button><a href="{{ route('transactions.page.index') }}">Скинути</a>
        </form>
        <div class="table-wrap"><table>
            <thead><tr><th>Дата</th><th>Тип</th><th>Рахунок</th><th>Категорія / одержувач</th><th>Сума</th><th>Опис</th></tr></thead>
            <tbody>
                @forelse ($transactions as $transaction)
                    <tr>
                        <td>{{ $transaction->transaction_date->format('d.m.Y') }}</td>
                        <td class="{{ $transaction->type === 'income' ? 'income' : ($transaction->type === 'expense' ? 'expense' : '') }}">{{ ['income' => 'Дохід', 'expense' => 'Витрата', 'transfer' => 'Переказ'][$transaction->type] }}</td>
                        <td>{{ $transaction->account->name }}</td>
                        <td>{{ $transaction->category?->name ?? $transaction->destinationAccount?->name ?? '—' }}</td>
                        <td>{{ number_format((float) $transaction->amount, 2, ',', ' ') }} {{ $transaction->currency->code }}</td>
                        <td>{{ $transaction->description ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="6">Операцій поки немає.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="pager">@if ($transactions->previousPageUrl())<a href="{{ $transactions->previousPageUrl() }}">← Назад</a>@else<span></span>@endif<span>Сторінка {{ $transactions->currentPage() }} з {{ $transactions->lastPage() }}</span>@if ($transactions->nextPageUrl())<a href="{{ $transactions->nextPageUrl() }}">Далі →</a>@else<span></span>@endif</div>
    </section>
</main>
<script>
const typeField = document.getElementById('type');
const categoryField = document.getElementById('category-field');
const destinationField = document.getElementById('destination-field');
const categorySelect = categoryField.querySelector('select');
const destinationSelect = destinationField.querySelector('select');
function updateFields() {
    const type = typeField.value;
    categoryField.hidden = type === 'transfer';
    destinationField.hidden = type !== 'transfer';
    categorySelect.required = type !== 'transfer';
    destinationSelect.required = type === 'transfer';
    for (const option of categorySelect.options) {
        option.hidden = option.value !== '' && option.dataset.type !== type;
    }
}
typeField.addEventListener('change', updateFields);
updateFields();
</script>
</body>
</html>
