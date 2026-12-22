<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Архів курсів НБУ</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 30px auto; padding: 0 15px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 6px 10px; text-align: left; }
        th { background: #f2f2f2; }
        .ok { background: #e6f4ea; padding: 8px 12px; margin: 10px 0; }
        .error { background: #fce8e6; padding: 8px 12px; margin: 10px 0; }
        .pager { margin-top: 15px; }
    </style>
</head>
<body>
    <h1>Архів курсів валют НБУ</h1>

    @if (session('status'))
        <div class="ok">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <h3>Завантажити курси з НБУ за дату</h3>
    <form method="POST" action="{{ route('exchange-rates.fetch') }}">
        @csrf
        <input type="date" name="date" value="{{ old('date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
        <button type="submit">Завантажити</button>
    </form>

    <h3>Фільтр</h3>
    <form method="GET" action="{{ route('exchange-rates.index') }}">
        <select name="currency">
            <option value="">Усі валюти</option>
            @foreach ($currencies as $currency)
                <option value="{{ $currency->code }}" @selected(request('currency') == $currency->code)>
                    {{ $currency->code }}
                </option>
            @endforeach
        </select>
        <input type="date" name="rate_date" value="{{ request('rate_date') }}">
        <button type="submit">Показати</button>
        <a href="{{ route('exchange-rates.index') }}">Скинути</a>
    </form>

    <table>
        <thead>
            <tr>
                <th>Дата</th>
                <th>Валюта</th>
                <th>Назва</th>
                <th>Курс до UAH</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rates as $rate)
                <tr>
                    <td>{{ $rate->rate_date->format('d.m.Y') }}</td>
                    <td>{{ $rate->currency->code }}</td>
                    <td>{{ $rate->currency->name }}</td>
                    <td>{{ $rate->rate_to_uah }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Курсів поки немає. Завантажте їх з НБУ за обрану дату.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="pager">
        @if ($rates->previousPageUrl())
            <a href="{{ $rates->previousPageUrl() }}">&laquo; Назад</a>
        @endif
        Сторінка {{ $rates->currentPage() }} з {{ $rates->lastPage() }}
        @if ($rates->nextPageUrl())
            <a href="{{ $rates->nextPageUrl() }}">Далі &raquo;</a>
        @endif
    </div>
</body>
</html>
