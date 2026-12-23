<!doctype html>
<html lang="ja">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') ｜ 酒帳</title>
        @vite('resources/css/app.css')
        @stack('styles')
    </head>
    <body>
        <header class="sticky top-0 z-40 bg-pine text-white">
            <div class="bar flex h-15 items-center gap-3 px-4 md:h-18">
                <a class="home-link flex shrink-0 items-center gap-3 text-white" href="{{ route('sakes.index', [], false) }}" aria-label="酒帳 ホームに戻る">
                    <svg width="34" height="40" viewBox="0 0 34 40" fill="none" stroke="#efd299" stroke-width="2">
                        <path d="M13 3h8v11q9 6 9 12v10H4V26q0-6 9-12Z M11 7h12M4 26q6-5 13 0t13 0M4 31q6-5 13 0t13 0"/>
                    </svg>
                    <b class="font-serif text-2xl tracking-widest">酒帳</b>
                </a>

                @auth
                    <button class="menu-toggle ml-auto grid size-11 place-items-center border-0 bg-transparent p-0 hover:bg-white/15 md:hidden" type="button" popovertarget="inventory-menu" aria-label="メニュー">
                        <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M3 5h18M3 12h18M3 19h18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </button>
                    <div id="inventory-menu" class="fixed inset-auto top-14 right-4 z-50 m-0 max-h-[80dvh] w-56 overflow-auto rounded-xl border border-line bg-white p-1.5 text-pine shadow-xl md:static md:ml-auto md:flex md:w-auto md:items-center md:gap-1 md:overflow-visible md:border-0 md:bg-transparent md:p-0 md:text-white md:shadow-none" role="navigation" aria-label="管理メニュー" popover>
                        <a href="{{ route('sakes.receipt.index', [], false) }}">入荷処理</a>
                        <a href="{{ route('sakes.labels', [], false) }}">ラベル登録</a>
                        <a href="{{ route('sakes.menu', [], false) }}">メニュー作成</a>
                        <a href="{{ route('sakes.qr.index', [], false) }}">仕入れ履歴</a>
                        <a href="{{ route('sakes.qr.brands', [], false) }}">QR表示</a>
                        @unless(request()->attributes->get('inventory_auto_login'))
                            <form class="border-t border-line md:ml-2 md:border-t-0 md:border-l md:pl-2" action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button id="logout" class="text-red-800 md:text-white" type="submit">ログアウト</button>
                            </form>
                        @endunless
                    </div>
                    <script type="module">
                        const navigation = document.getElementById('inventory-menu');
                        const wide = window.matchMedia('(min-width: 48rem)');
                        function updateNavigation() {
                            navigation.toggleAttribute('popover', !wide.matches);
                        }
                        wide.addEventListener('change', updateNavigation);
                        updateNavigation();
                    </script>
                @endauth
            </div>
        </header>

        @yield('content')
    </body>
</html>
