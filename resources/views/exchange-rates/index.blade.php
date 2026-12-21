<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Архів курсів НБУ</title>
    <style>
        :root { color-scheme: dark; font-family: Arial, sans-serif; background: #111310; color: #f3f5ef; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: #111310; }
        .shell { max-width: 1120px; margin: 0 auto; padding: 32px 22px 56px; }
        .topbar { display: flex; align-items: center; justify-content: space-between; gap: 20px; margin-bottom: 42px; }
        .brand { display: flex; align-items: center; gap: 12px; font-size: 15px; font-weight: 700; letter-spacing: .03em; }
        .brand-mark { display: grid; width: 38px; height: 38px; place-items: center; border-radius: 13px; color: #141610; background: #d7fb35; font-size: 18px; }
        .nav { display: flex; gap: 8px; }
        .nav a, .button, .link-button { display: inline-flex; align-items: center; justify-content: center; min-height: 42px; padding: 0 16px; border: 1px solid #30332c; border-radius: 13px; color: #c4c7bd; background: #1b1d19; text-decoration: none; font-size: 14px; cursor: pointer; }
        .nav a.active, .button.primary { border-color: #d7fb35; color: #171911; background: #d7fb35; font-weight: 700; }
        h1 { margin: 0; font-size: clamp(30px, 5vw, 46px); letter-spacing: -.04em; }
        .subtitle { margin: 10px 0 28px; color: #93978d; }
        .layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 20px; align-items: start; }
        .card { padding: 22px; border: 1px solid #292c26; border-radius: 22px; background: #1a1c18; }
        .card h2 { margin: 0 0 17px; font-size: 17px; }
        .form-row { display: flex; flex-wrap: wrap; gap: 10px; }
        input, select { min-height: 44px; padding: 0 13px; border: 1px solid #363930; border-radius: 12px; color: #f3f5ef; background: #111310; font: inherit; }
        input[type=date] { flex: 1 1 180px; }
        select { flex: 1 1 150px; }
        .button { border: 0; }
        .filter { margin: 0 0 18px; }
        .notice { margin: 0 0 18px; padding: 13px 15px; border-radius: 13px; color: #d7fb35; background: #252b16; }
        .error { color: #ff9a91; background: #321d1b; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 14px 12px; border-bottom: 1px solid #2a2d27; text-align: left; white-space: nowrap; }
        th { color: #92968c; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; }
        td { font-size: 14px; }
        .currency { display: inline-flex; align-items: center; gap: 9px; font-weight: 700; }
        .currency-code { display: grid; min-width: 38px; height: 32px; place-items: center; border-radius: 10px; color: #d7fb35; background: #292e19; }
        .rate { color: #d7fb35; font-size: 16px; font-weight: 700; }
        .empty { padding: 28px 12px; color: #a0a397; text-align: center; }
        .pager { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-top: 18px; color: #a0a397; font-size: 13px; }
        .pager a { color: #d7fb35; text-decoration: none; }
        .muted { color: #93978d; font-size: 13px; line-height: 1.5; }
        .message-list { margin: 0; padding-left: 18px; }
        @media (max-width: 760px) { .shell { padding: 20px 14px 36px; } .topbar { margin-bottom: 30px; } .layout { grid-template-columns: 1fr; } .nav a { padding: 0 11px; } .card { padding: 17px; } }
    </style>
</head>
<body>
    <main class="shell">
        <header class="topbar">
            <div class="brand"><span class="brand-mark">₴</span><span>FINANCE TRACKER</span></div>
            <nav class="nav"><a href="{{ route('exchange-rates.index') }}" class="active">Курси НБУ</a><a href="{{ route('analytics.index') }}">Аналітика</a></nav>
        </header>

        <h1>Архів курсів</h1>
        <p class="subtitle">Офіційні курси валют Національного банку України</p>

        @if (session('status'))
            <div class="notice">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="notice error"><ul class="message-list">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <div class="layout">
            <section class="card">
                <h2>Збережені курси</h2>
                <form class="form-row filter" method="GET" action="{{ route('exchange-rates.index') }}">
                    <select name="currency" aria-label="Валюта">
                        <option value="">Усі валюти</option>
                        @foreach ($currencies as $currency)
                            <option value="{{ $currency->code }}" @selected(request('currency') == $currency->code)>{{ $currency->code }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="rate_date" value="{{ request('rate_date') }}" aria-label="Дата курсу">
                    <button class="button primary" type="submit">Застосувати</button>
                    <a class="link-button" href="{{ route('exchange-rates.index') }}">Скинути</a>
                </form>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Дата</th><th>Валюта</th><th>Офіційний курс</th></tr></thead>
                        <tbody>
                            @forelse ($rates as $rate)
                                <tr>
                                    <td>{{ $rate->rate_date->format('d.m.Y') }}</td>
                                    <td><span class="currency"><span class="currency-code">{{ $rate->currency->code }}</span>{{ $rate->currency->name }}</span></td>
                                    <td class="rate">{{ $rate->rate_to_uah }} ₴</td>
                                </tr>
                            @empty
                                <tr><td class="empty" colspan="3">Курсів поки немає. Завантажте їх за потрібну дату.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="pager">
                    @if ($rates->previousPageUrl())<a href="{{ $rates->previousPageUrl() }}">← Назад</a>@else<span></span>@endif
                    <span>Сторінка {{ $rates->currentPage() }} з {{ $rates->lastPage() }}</span>
                    @if ($rates->nextPageUrl())<a href="{{ $rates->nextPageUrl() }}">Далі →</a>@else<span></span>@endif
                </div>
            </section>

            <aside class="card">
                <h2>Оновити курси</h2>
                <p class="muted">Отримати офіційні значення з НБУ за обрану дату та зберегти їх в архіві.</p>
                <form method="POST" action="{{ route('exchange-rates.fetch') }}">
                    @csrf
                    <div class="form-row">
                        <input type="date" name="date" value="{{ old('date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required aria-label="Дата завантаження">
                        <button class="button primary" type="submit">Завантажити</button>
                    </div>
                </form>
            </aside>
        </div>
    </main>
</body>
</html>
