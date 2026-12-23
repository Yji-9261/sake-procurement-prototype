@extends('sakes.layout')

@section('title', 'ラベル登録')

@section('content')
    <main class="max-w-3xl text-subtle [&>p]:mt-3">
        <h1>ラベル登録</h1>
        <dialog id="label-source" class="open:grid gap-4" aria-labelledby="source-title">
            <h2 id="source-title">ラベルの登録方法を選択</h2>
            <button type="button" class="primary" data-camera>カメラ撮影</button>
            <button type="button" data-files>ファイル指定</button>
            <small>2枚選ぶと、1枚目を表、2枚目を裏に設定します。</small>
            <button type="button" data-close>閉じる</button>
        </dialog>
        <input hidden type="file" id="label-files" accept="image/*" multiple>
        <p>表・裏それぞれの枠をタップして、カメラ撮影かファイル指定を選んでください。</p>
        <p>写真を表・裏の枠にドラッグ＆ドロップすることもできます。</p>
        @include('sakes.label-camera')
    </main>
@endsection
