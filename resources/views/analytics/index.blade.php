<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Аналітика бюджету</title>
    <style>
        :root { color-scheme: dark; font-family: Arial, sans-serif; background: #111310; color: #f3f5ef; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #111310; }
        .shell { max-width: 1120px; margin: 0 auto; padding: 32px 22px 56px; }
        .topbar { display: flex; align-items: center; justify-content: space-between; gap: 20px; margin-bottom: 42px; }
        .brand { display: flex; align-items: center; gap: 12px; font-size: 15px; font-weight: 700; letter-spacing: .03em; }
        .brand-mark { display: grid; width: 38px; height: 38px; place-items: center; border-radius: 13px; color: #141610; background: #d7fb35; font-size: 18px; }
        .nav { display: flex; gap: 8px; }
        .nav a, .button { display: inline-flex; align-items: center; justify-content: center; min-height: 42px; padding: 0 16px; border: 1px solid #30332c; border-radius: 13px; color: #c4c7bd; background: #1b1d19; text-decoration: none; font-size: 14px; cursor: pointer; }
        .nav a.active, .button.primary { border-color: #d7fb35; color: #171911; background: #d7fb35; font-weight: 700; }
        h1 { margin: 0; font-size: clamp(30px, 5vw, 46px); letter-spacing: -.04em; }
        .subtitle { margin: 10px 0 28px; color: #93978d; }
        .summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 20px; }
        .card { padding: 22px; border: 1px solid #292c26; border-radius: 22px; background: #1a1c18; }
        .summary-card { min-height: 130px; }
        .label { color: #a0a397; font-size: 13px; }
        .value { display: block; margin-top: 16px; font-size: clamp(23px, 3vw, 32px); font-weight: 700; letter-spacing: -.03em; }
        .value.accent { color: #d7fb35; }
        .value.negative { color: #ff958c; }
        .section-head { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 18px; }
        h2 { margin: 0; font-size: 18px; }
        .filter { display: flex; align-items: center; gap: 10px; }
        input { min-height: 42px; padding: 0 13px; border: 1px solid #363930; border-radius: 12px; color: #f3f5ef; background: #111310; font: inherit; }
        .budget-list { display: grid; gap: 16px; }
        .budget-row { display: grid; grid-template-columns: minmax(130px, 1fr) minmax(150px, 2fr) auto; align-items: center; gap: 18px; }
        .category { font-weight: 700; }
        .progress { height: 9px; overflow: hidden; border-radius: 8px; background: #30332c; }
        .progress span { display: block; height: 100%; border-radius: inherit; background: #d7fb35; }
        .progress span.over { background: #ff756b; }
        .amount { color: #c6c9bf; font-size: 13px; text-align: right; white-space: nowrap; }
        .status { display: block; margin-top: 5px; font-size: 12px; }
        .status.ok { color: #d7fb35; }
        .status.over { color: #ff958c; }
        .empty { color: #a0a397; line-height: 1.5; }
        .cash-flow { margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 14px 12px; border-bottom: 1px solid #2a2d27; text-align: left; }
        th { color: #92968c; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; }
        td { font-size: 14px; }
        .income { color: #d7fb35; }
        .expense { color: #ff958c; }
        .net { font-weight: 700; }
        .chart-cell { min-width: 125px; }
        .mini-bar { height: 6px; margin-top: 6px; border-radius: 6px; background: #d7fb35; }
        .mini-bar.expense-bar { background: #ff756b; }
        @media (max-width: 760px) { .shell { padding: 20px 14px 36px; } .topbar { margin-bottom: 30px; } .summary { grid-template-columns: 1fr; } .section-head { align-items: flex-start; flex-direction: column; } .budget-row { grid-template-columns: 1fr; gap: 8px; } .amount { text-align: left; } .card { padding: 17px; } .table-wrap { overflow-x: auto; } }
    </style>
</head>
<body>
    <main class="shell">
        <header class="topbar">
            <div class="brand"><span class="brand-mark">₴</span><span>FINANCE TRACKER</span></div>
            <nav class="nav"><a href="{{ route('exchange-rates.index') }}">Курси НБУ</a><a href="{{ route('analytics.index') }}" class="active">Аналітика</a></nav>
        </header>

        <h1>Аналітика бюджету</h1>
        <p class="subtitle">Виконання лімітів та рух коштів у гривневому еквіваленті</p>

        <section class="summary">
            <article class="card summary-card"><span class="label">Ліміти на {{ $month }}</span><strong class="value">{{ number_format($budgetLimitTotal, 2, ',', ' ') }} ₴</strong></article>
            <article class="card summary-card"><span class="label">Витрачено за місяць</span><strong class="value accent">{{ number_format($budgetSpentTotal, 2, ',', ' ') }} ₴</strong></article>
            <article class="card summary-card"><span class="label">Залишок лімітів</span><strong class="value {{ $budgetLimitTotal - $budgetSpentTotal < 0 ? 'negative' : 'accent' }}">{{ number_format($budgetLimitTotal - $budgetSpentTotal, 2, ',', ' ') }} ₴</strong></article>
        </section>

        <section class="card">
            <div class="section-head">
                <h2>Виконання бюджетів за категоріями</h2>
                <form class="filter" method="GET" action="{{ route('analytics.index') }}">
                    <input type="month" name="month" value="{{ $month }}" aria-label="Місяць звіту">
                    <button class="button primary" type="submit">Показати</button>
                </form>
            </div>
            @forelse ($budgets as $budget)
                <div class="budget-list">
                    <div class="budget-row">
                        <div class="category">{{ $budget->category_name }}</div>
                        <div class="progress"><span class="{{ $budget->is_over_limit ? 'over' : '' }}" style="width: {{ min($budget->percent_used, 100) }}%"></span></div>
                        <div class="amount">
                            {{ number_format((float) $budget->spent_uah, 2, ',', ' ') }} ₴ з {{ number_format((float) $budget->limit_amount_uah, 2, ',', ' ') }} ₴
                            <span class="status {{ $budget->is_over_limit ? 'over' : 'ok' }}">{{ number_format($budget->percent_used, 1, ',', ' ') }}%{{ $budget->is_over_limit ? ' · ліміт перевищено' : ' · у межах ліміту' }}</span>
                        </div>
                    </div>
                </div>
            @empty
                <p class="empty">На цей місяць ще немає встановлених бюджетів. Коли в таблиці бюджетів з’являться ліміти, тут буде показано витрати та відсоток використання.</p>
            @endforelse
        </section>

        <section class="card cash-flow">
            <div class="section-head"><h2>Cash-Flow за останні шість місяців</h2><span class="label">Дохід і витрати, UAH</span></div>
            @php($maxFlowValue = max($cashFlowRows->max('income_uah'), $cashFlowRows->max('expense_uah'), 1))
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Місяць</th><th>Дохід</th><th>Витрати</th><th>Різниця</th></tr></thead>
                    <tbody>
                        @foreach ($cashFlowRows as $row)
                            <tr>
                                <td>{{ $row->label }}</td>
                                <td class="chart-cell income">{{ number_format($row->income_uah, 2, ',', ' ') }} ₴<div class="mini-bar" style="width: {{ max(2, $row->income_uah / $maxFlowValue * 100) }}%"></div></td>
                                <td class="chart-cell expense">{{ number_format($row->expense_uah, 2, ',', ' ') }} ₴<div class="mini-bar expense-bar" style="width: {{ max(2, $row->expense_uah / $maxFlowValue * 100) }}%"></div></td>
                                <td class="net {{ $row->net_uah < 0 ? 'expense' : 'income' }}">{{ number_format($row->net_uah, 2, ',', ' ') }} ₴</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
