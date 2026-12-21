@extends('sakes.layout')

@section('title', $sake->name.' 編集')

@section('content')
    <main id="editor">
        <nav>
            <h1 id="editorTitle">@yield('title')</h1>
            <a class="back" id="returnList" href="{{ route('sakes.index') }}">一覧に戻る</a>
        </nav>

        <form id="productForm" method="POST" action="{{ route('sakes.update', $sake) }}">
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
            <div id="stockPanel" class="stockInputs">
                @foreach (\App\Models\Store::STOCK_LABELS as $name => $label)
                    <label>{{ $label }}（本）
                        <input type="number" name="stock[{{ $name }}]" min="0" step="1" required
                               inputmode="numeric" value="{{ old('stock.'.$name, $stock[$name]) }}">
                    </label>
                    <input type="hidden" name="originalStock[{{ $name }}]" value="{{ old('originalStock.'.$name, $stock[$name]) }}">
                @endforeach
            </div>
            @include('sakes.fields')
            <article>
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

            <div class="actions editActions">
                <a class="back" href="{{ route('sakes.index') }}">キャンセル</a>
                <button type="submit" class="primary">保存</button>
            </div>
        </form>
    </main>
@endsection
