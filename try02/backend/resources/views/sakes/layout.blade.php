<!doctype html>
<html lang="ja">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') ｜ 酒帳</title>
        <link rel="stylesheet" href="{{ asset('sake/app.css') }}">
        @stack('styles')
    </head>
    <body>
        <header>
            <div class="bar">
                <a class="home-link" href="{{ route('sakes.index', [], false) }}" aria-label="ホームに戻る">
                    <svg width="34" height="40" viewBox="0 0 34 40" fill="none" stroke="#efd299" stroke-width="2">
                        <path d="M13 3h8v11q9 6 9 12v10H4V26q0-6 9-12Z M11 7h12M4 26q6-5 13 0t13 0M4 31q6-5 13 0t13 0"/>
                    </svg>
                </a>
                <b>酒帳</b>

                @auth
                    <button class="menu-toggle" type="button" popovertarget="inventory-menu" aria-label="メニュー">
                        <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M3 5h18M3 12h18M3 19h18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </button>
                    <div id="inventory-menu" popover>
                        <button type="button" popovertarget="arrival-menu">入荷処理</button>
                        <details class="arrival-fallback">
                            <summary>入荷処理</summary>
                            @include('sakes.arrival-options')
                        </details>
                        <a href="{{ route('sakes.menu', [], false) }}">メニュー作成</a>
                        <a href="{{ route('sakes.qr.index', [], false) }}">QR表示</a>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button id="logout" type="submit">ログアウト</button>
                        </form>
                    </div>
                @endauth
            </div>
        </header>

        @auth
            <section id="arrival-menu" popover aria-labelledby="arrival-title">
                <div class="arrival-heading">
                    <h2 id="arrival-title">入荷処理</h2>
                </div>
                @include('sakes.arrival-options')
                <div class="actions">
                    <button type="button" popovertarget="arrival-menu" popovertargetaction="hide">
                        閉じる
                    </button>
                </div>
            </section>
        @endauth

        @yield('content')
    </body>
</html>
