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
        .nav { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
        .nav a, .button { display: inline-flex; align-items: center; justify-content: center; min-height: 42px; padding: 0 16px; border: 1px solid #30332c; border-radius: 13px; color: #c4c7bd; background: #1b1d19; text-decoration: none; font-size: 14px; cursor: pointer; }
        .nav a.active, .button.primary { border-color: #d7fb35; color: #171911; background: #d7fb35; font-weight: 700; }
        h1 { margin: 0; font-size: clamp(30px, 5vw, 46px); letter-spacing: -.04em; }
        h2 { margin: 0; font-size: 18px; }
        .subtitle { margin: 10px 0 28px; color: #93978d; }
        .card { margin-bottom: 18px; padding: 22px; border: 1px solid #292c26; border-radius: 22px; background: #1a1c18; }
        .section-head { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 18px; }
        .form-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        input, select { min-height: 42px; padding: 0 13px; border: 1px solid #363930; border-radius: 12px; color: #f3f5ef; background: #111310; font: inherit; }
        .button { font: inherit; }
        .notice, .errors { margin: 0 0 16px; padding: 12px 14px; border-radius: 12px; }
        .notice { color: #d7fb35; background: #252b16; }
        .errors { color: #ff958c; background: #321d1b; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 14px 12px; border-bottom: 1px solid #2a2d27; text-align: left; }
        th { color: #92968c; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; }
        td { font-size: 14px; }
        .rate { color: #d7fb35; font-weight: 700; white-space: nowrap; }
        .empty { color: #a0a397; line-height: 1.5; }
        .pager { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 18px; color: #a0a397; }
        .pager a { color: #d7fb35; text-decoration: none; }
        @media (max-width: 650px) { .shell { padding: 20px 14px 36px; } .topbar { align-items: flex-start; flex-direction: column; margin-bottom: 30px; } .card { padding: 17px; } .pager { flex-wrap: wrap; } }
    </style>
</head>
<body>
    <main class="shell">
        <header class="topbar">
            <div class="brand"><span class="brand-mark">₴</span><span>FINANCE TRACKER</span></div>
            <nav class="nav">
                <a class="active" href="{{ route('exchange-rates.index') }}">Курси НБУ</a>
                @auth
                    <a href="{{ route('dashboard') }}">Сімейний бюджет</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="button" type="submit">Вийти</button></form>
                @else
                    <a href="{{ route('login') }}">Увійти</a>
                    <a class="button primary" href="{{ route('register') }}">Зареєструватися</a>
                @endauth
            </nav>
        </header>

        <h1>Архів курсів валют НБУ</h1>
        <p class="subtitle">Офіційні курси валют та завантаження даних за обрану дату</p>

        @if (session('status'))<div class="notice">{{ session('status') }}</div>@endif
        @if ($errors->any())
            <div class="errors">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif

        <section class="card">
            <div class="section-head"><h2>Завантажити курси з НБУ</h2></div>
            <form class="form-row" method="POST" action="{{ route('exchange-rates.fetch') }}">
                @csrf
                <input type="date" name="date" value="{{ old('date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
                <button class="button primary" type="submit">Завантажити</button>
            </form>
        </section>

        <section class="card">
            <div class="section-head"><h2>Збережені курси</h2></div>
            <form class="form-row" method="GET" action="{{ route('exchange-rates.index') }}">
                <select name="currency">
                    <option value="">Усі валюти</option>
                    @foreach ($currencies as $currency)
                        <option value="{{ $currency->code }}" @selected(request('currency') == $currency->code)>{{ $currency->code }}</option>
                    @endforeach
                </select>
                <input type="date" name="rate_date" value="{{ request('rate_date') }}">
                <button class="button" type="submit">Показати</button>
                <a class="button" href="{{ route('exchange-rates.index') }}">Скинути</a>
            </form>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Дата</th><th>Валюта</th><th>Назва</th><th>Курс до UAH</th></tr></thead>
                    <tbody>
                        @forelse ($rates as $rate)
                            <tr>
                                <td>{{ $rate->rate_date->format('d.m.Y') }}</td>
                                <td>{{ $rate->currency->code }}</td>
                                <td>{{ $rate->currency->name }}</td>
                                <td class="rate">{{ $rate->rate_to_uah }}</td>
                            </tr>
                        @empty
                            <tr><td class="empty" colspan="4">Курсів поки немає. Завантажте їх з НБУ за обрану дату.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pager">
                <span>Сторінка {{ $rates->currentPage() }} з {{ $rates->lastPage() }}</span>
                <span>
                    @if ($rates->previousPageUrl())<a href="{{ $rates->previousPageUrl() }}">&laquo; Назад</a>@endif
                    @if ($rates->previousPageUrl() && $rates->nextPageUrl())&nbsp;&nbsp;@endif
                    @if ($rates->nextPageUrl())<a href="{{ $rates->nextPageUrl() }}">Далі &raquo;</a>@endif
                </span>
            </div>
        </section>
    </main>
</body>
</html>
