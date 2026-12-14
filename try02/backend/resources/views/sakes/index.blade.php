@extends('sakes.layout')

@section('title', '日本酒在庫')

@section('content')
    <main id="inventoryList" data-edit="{{ route('sakes.edit', ['id' => 0]) }}">
        <nav>
            <div class="flex">
                <h1>日本酒在庫</h1>
                <b id="count"></b>
            </div>

            <div class="flex">
                <button id="report">仕入れ履歴</button>
                <button id="scan" data-url="{{ route('sakes.receipt') }}">レシート入力</button>
                <button class="primary" id="add" data-url="{{ route('sakes.create') }}">新規登録</button>
            </div>
        </nav>

        <select id="stores" aria-label="在庫の表示先"></select>

        <div class="flex">
            <div class="search">
                <input id="query" type="search" placeholder="商品名で検索" aria-label="商品名で検索">
            </div>
        </div>

        <p class="muted">入荷分はストックに入り、一覧の商品を選ぶと在庫を変更できます。仕入日と仕入単価は全店舗共通の最新記録です。</p>

        <div id="list" style="margin-bottom:16px">
            <div class="row head" id="columns" role="group" aria-label="並び替え"></div>
            <div id="products"></div>
        </div>

        <div class="flex" style="justify-content:space-between;margin-bottom:36px">
            <span class="muted">試作版 · 変更はブラウザ内のみ保存（DB更新時にリセット）</span>
        </div>
    </main>

    <dialog id="modal">
        <nav>
            <h2 id="title"></h2>
            <button id="close" aria-label="閉じる">×</button>
        </nav>

        <div id="content"></div>
    </dialog>
@endsection

@section('script', 'list')
