@extends('sakes.layout')

@section('title', 'ログイン')

@section('content')
<main id="login" class="grid min-h-[calc(100svh-74px)] max-w-none place-items-center bg-radial-[at_top] from-[#e3ebe2] to-paper to-65%">
    <div id="card" class="w-full max-w-[432px] overflow-hidden rounded-2xl border border-line bg-white shadow-xl shadow-pine/5">
        <div id="brand" class="relative bg-pine p-6 text-white sm:p-8"><b class="block font-serif text-3xl tracking-widest">酒帳</b><small class="text-[#efd299] tracking-widest">日本酒仕入れ管理</small>
        <svg class="absolute right-0 bottom-0 h-full w-[46%]" viewBox="0 0 190 126" preserveAspectRatio="xMaxYMax meet" aria-hidden="true">
        <circle cx="116" cy="63" r="47" fill="#dfbc7a"/>
        <g stroke="#efd299" stroke-width="1.5" fill="#123d3b">
        <path d="M65 115V77Q65 69 75 60L78 54V25H94V54L97 60Q107 69 107 77V115Z"/>
        <rect x="76" y="20" width="20" height="7" rx="1"/>
        <path d="M66 77H106V103H66Z" fill="#f5eed9"/>
        <path d="M117 112V92Q117 84 127 72V60H139V72Q149 84 149 92V112Z"/>
        <path d="M32 89H62Q61 102 50 104V108H44V104Q33 102 32 89Z"/>
        <path d="M0 114Q24 99 48 114T96 114T144 114T192 114V132H0" fill="#205751"/>
        <path d="M0 121Q24 106 48 121T96 121T144 121T192 121" fill="none"/>
        </g><circle cx="86" cy="90" r="7" fill="#af5342"/></svg></div>
        <form id="loginForm" class="p-6 sm:p-8 [&_label]:mt-5 [&_label]:mb-1 [&_p]:my-2 [&_p]:text-sm" action="{{ route('login.store') }}" method="POST" novalidate>
            @csrf
            <input type="hidden" name="remember" value="1">
            <h1>ログイン</h1>
            <p>管理者からメールで届いた情報でログインしてください。</p>

            @foreach ($errors->getMessages() as $field => $messages)
                @continue(in_array($field, ['email', 'password'], true))
                @foreach ($messages as $message)
                    <p role="alert">{{ $message }}</p>
                @endforeach
            @endforeach

            <label for="email">メールアドレス</label>
            <input id="email" name="email" type="email" autocomplete="username" required
                   value="{{ old('email') }}" placeholder="name@example.com" autocapitalize="none"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <p id="email-error" role="alert">{{ $message }}</p>
            @enderror

            <label for="password">パスワード</label>
            <div id="secret">
                <input id="password" name="password" type="password" autocomplete="current-password"
                       required placeholder="パスワードを入力"
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            </div>
            @error('password')
                <p id="password-error" role="alert">{{ $message }}</p>
            @enderror

            <button class="primary mt-6 w-full" type="submit">ログイン</button>
            <p class="text-center text-subtle">次回からこのブラウザでのログインを省略します。</p>
            <p class="text-center text-subtle">パスワードを忘れた場合は管理者にご連絡ください。</p>
        </form>
    </div>
</main>
@endsection
