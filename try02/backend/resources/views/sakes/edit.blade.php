@extends('sakes.layout')

@section('title', $sake->name.' 編集')

@section('content')
    <main id="editor" class="max-w-3xl">
        <nav class="mb-5 flex items-center justify-between gap-3 wrap-anywhere">
            <h1 id="editorTitle">@yield('title')</h1>
            <a class="back" id="returnList" href="{{ route('sakes.index') }}">一覧に戻る</a>
        </nav>

        @include('sakes.label-camera')

        <form id="productForm" class="panel mt-4 space-y-5" enctype="multipart/form-data" method="POST" action="{{ route('sakes.update', $sake) }}">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <ul role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            @include('sakes.product-number')
            <div id="stockPanel" class="grid grid-cols-3 gap-2 sm:gap-4">
                <label>在庫（本）
                    <input type="number" name="stock" min="0" step="1" required
                           inputmode="numeric" value="{{ old('stock', $sake->stock) }}">
                </label>
                <input type="hidden" name="originalStock" value="{{ old('originalStock', $sake->stock) }}">
                @foreach ($menuStatus as $label => $listed)
                    <label>{{ $label }}
                        <output class="mt-1 block rounded-lg bg-stone-100 px-3 py-2.5 text-base">{{ $listed ? '◯' : '-' }}</output>
                    </label>
                @endforeach
            </div>
            @include('sakes.fields')
            <article class="space-y-2 border-t border-line pt-4">
                <b>容量ごとの直近の税込定価</b>
                @forelse ($prices as $bottle)
                    <p class="serving-price">
                        {{ $bottle->volume_ml }}ml · {{ $bottle->purchased_on->format('Y-m-d') }}
                        @if ($bottle->retail_price === null)
                            定価未設定
                        @else
                            1本 {{ number_format($bottle->retail_price) }}円<br>
                            定価グラス（80ml） {{ number_format($bottle->servingPrice(80)) }}円　
                            定価1合（180ml） {{ number_format($bottle->servingPrice(180)) }}円
                        @endif
                    </p>
                @empty
                    <p>入荷履歴はありません。</p>
                @endforelse
            </article>

            <div class="actions border-t border-line pt-4 max-sm:gap-1 max-sm:[&>*]:px-2">
                <button type="submit" form="delete-sake" class="mr-auto text-red-800">削除</button>
                <a class="back" href="{{ route('sakes.index') }}">キャンセル</a>
                <button type="submit" class="primary">保存</button>
            </div>
        </form>

        <form hidden id="delete-sake" method="POST" action="{{ route('sakes.destroy', $sake, false) }}"
              data-confirm="「{{ $sake->name }}」を削除していいですか？"
              onsubmit="return window.confirm(this.dataset.confirm)">
            @csrf
            @method('DELETE')
        </form>
    </main>
@endsection
