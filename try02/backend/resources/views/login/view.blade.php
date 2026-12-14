<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ログイン ｜ 酒帳</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;color:#1d3636;font:15px system-ui,sans-serif}
        button,input{font:inherit;color:inherit;border:1px solid #d7dfda;background:white;border-radius:9px;padding:11px 14px}
        button{cursor:pointer;font-weight:600}
        .primary{color:white;background:#116b59;border:0}
        .primary:hover{background:#095647}
        h1{margin:0}
        input{width:100%;font-size:16px}
        #secret,#email{margin-top:5px}
        #login .error{color:#a52722;overflow-wrap:anywhere}
        input[aria-invalid="true"]{border-color:#a52722}
        #reveal[aria-pressed="false"] .slash{display:none}
        @media(max-width:450px){#card #brand{padding:23px}#card #loginForm{padding:21px}}
        #login{min-height:100vh;min-height:100svh;display:grid;place-items:center;padding:24px 16px;background:radial-gradient(ellipse at top,#e3ebe2,transparent 65%),#f6f5ee}
        #card{width:min(100%,432px);background:white;border:1px solid #183e3820;border-radius:20px;overflow:hidden;box-shadow:0 16px 48px #183e3812}
        #brand{background:#123d3b;color:white;position:relative;padding:32px}
        #brand svg{position:absolute;right:0;bottom:0;width:46%;height:100%}
        #brand b{display:block;font: bold 34px serif;letter-spacing:.16em;margin-bottom:6px}
        #brand small{color:#efd299;letter-spacing:.12em}
        #loginForm{padding:26px 32px}
        #login h1{font-size:22px}
        #login p{font-size:13px;line-height:1.7;color:#57706b;margin:7px 0}
        #login label{display:block;font-size:14px;font-weight:600;margin-top:19px}
        #login input{height:48px;font-weight:400}
        #login :focus-visible{outline:3px solid #39857780;outline-offset:2px}
        #secret{position:relative}
        #password{padding-right:56px}
        #reveal{position:absolute;right:2px;top:2px;width:48px;height:44px;padding:0;color:#43665d;border:0}
        #reveal svg{margin:0}
        #loginForm .primary{width:100%;height:50px;margin:22px 0 6px;letter-spacing:.08em}
        #login .help{text-align:center;font-size:12px}
    </style>
</head>
<body>
<main id="login">
    <div id="card">
        <div id="brand"><b>酒帳</b><small>日本酒仕入れ管理</small>
        <svg viewBox="0 0 190 126" preserveAspectRatio="xMaxYMax meet" aria-hidden="true">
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
        <form id="loginForm" action="{{ route('login.store') }}" method="POST" novalidate>
            @csrf
            <input type="hidden" name="remember" value="1">
            <h1>ログイン</h1>
            <p>管理者からメールで届いた情報でログインしてください。</p>

            @foreach ($errors->getMessages() as $field => $messages)
                @continue(in_array($field, ['email', 'password'], true))
                @foreach ($messages as $message)
                    <p class="error" role="alert">{{ $message }}</p>
                @endforeach
            @endforeach

            <label for="email">メールアドレス</label>
            <input id="email" name="email" type="email" autocomplete="username" required
                   value="{{ old('email') }}" placeholder="name@example.com" autocapitalize="none"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')
                <p class="error" id="email-error" role="alert">{{ $message }}</p>
            @enderror

            <label for="password">パスワード</label>
            <div id="secret">
                <input id="password" name="password" type="password" autocomplete="current-password"
                       required placeholder="パスワードを入力"
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button id="reveal" type="button" aria-label="パスワードを表示" aria-pressed="false">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" aria-hidden="true">
                        <path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/>
                        <circle cx="12" cy="12" r="3"/>
                        <path class="slash" d="M3 3L21 21"/>
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="error" id="password-error" role="alert">{{ $message }}</p>
            @enderror

            <button class="primary" type="submit">ログイン</button>
            <p class="help">次回からこのブラウザでのログインを省略します。</p>
            <p class="help">パスワードを忘れた場合は管理者にご連絡ください。</p>
        </form>
    </div>
</main>
<script>
    const reveal = document.getElementById('reveal');
    const password = document.getElementById('password');
    reveal.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        reveal.setAttribute('aria-pressed', String(show));
    });
</script>
</body>
</html>
