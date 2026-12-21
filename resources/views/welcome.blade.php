<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Сімейний фінансовий трекер</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #111310; color: #f3f5ef; font-family: Arial, sans-serif; }
        main { width: min(100%, 720px); padding: clamp(28px, 6vw, 56px); border: 1px solid #292c26; border-radius: 28px; background: #1a1c18; }
        .brand { display: inline-flex; align-items: center; gap: 10px; color: #d7fb35; font-size: 13px; font-weight: 700; letter-spacing: .08em; }
        .mark { display: grid; width: 38px; height: 38px; place-items: center; border-radius: 13px; color: #15170f; background: #d7fb35; font-size: 18px; }
        h1 { margin: 30px 0 12px; font-size: clamp(34px, 7vw, 56px); letter-spacing: -.04em; }
        p { max-width: 520px; margin: 0; color: #a0a397; font-size: 16px; line-height: 1.6; }
        nav { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 30px; }
        a, button { display: inline-flex; align-items: center; justify-content: center; min-height: 46px; padding: 0 19px; border: 1px solid #383b32; border-radius: 13px; background: #22241f; color: #f3f5ef; font: inherit; text-decoration: none; cursor: pointer; }
        a.primary { border-color: #d7fb35; background: #d7fb35; color: #171911; font-weight: 700; }
        form { margin: 0; }
    </style>
</head>
<body>
    <main>
        <div class="brand"><span class="mark">₴</span><span>FINANCE TRACKER</span></div>
        <h1>Сімейний бюджет</h1>
        <p>Облік коштів, місячні ліміти та аналітика витрат в одному місці.</p>
        <nav>
            @guest
                <a class="primary" href="{{ route('register') }}">Зареєструватися</a>
                <a href="{{ route('login') }}">Увійти</a>
            @else
                <a class="primary" href="{{ route('dashboard') }}">Відкрити бюджет</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Вийти з акаунта</button>
                </form>
            @endguest
        </nav>
    </main>
</body>
</html>
