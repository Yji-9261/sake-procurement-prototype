<!doctype html>
<html lang="ja">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') ｜ 酒帳</title>
        <link rel="stylesheet" href="{{ asset('sake/app.css') }}">
    </head>
    <body data-home="{{ route('sakes.index') }}" data-user="{{ auth()->id() }}">
        <header>
            <div class="bar">
                <svg width="34" height="40" viewBox="0 0 34 40" fill="none" stroke="#efd299" stroke-width="2">
                    <path d="M13 3h8v11q9 6 9 12v10H4V26q0-6 9-12Z M11 7h12M4 26q6-5 13 0t13 0M4 31q6-5 13 0t13 0"/>
                </svg>
                <b>酒帳</b>
                <small>日本酒仕入れ管理</small>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button id="logout" type="submit">ログアウト</button>
                </form>
            </div>
        </header>

        @yield('content')

        <div role="status" id="message" hidden></div>

        <script>
            const initialBook = {{ Js::from($book) }};
            const bookVersion = {{ Js::from($bookVersion) }};
        </script>
        <script src="{{ asset('sake/book.js') }}"></script>
        <script src="{{ asset('sake') }}/@yield('script').js"></script>
    </body>
</html>
