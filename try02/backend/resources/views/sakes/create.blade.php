@extends('sakes.layout')

@section('title', '新規登録')

@section('content')
    <main id="editor">
        <nav>
            <h1 id="editorTitle">新規登録</h1>
            <a class="back" id="returnList" href="{{ route('sakes.index') }}">一覧に戻る</a>
        </nav>

        <form id="productForm" method="POST" action="{{ route('sakes.store') }}">
            @csrf
            @if ($errors->any())
                <ul role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            @include('sakes.product-number')
            <fieldset id="arrivalFields">
                <div class="grid" id="arrival">
                    <label>
                        入荷本数
                        <input name="qty" value="{{ old('qty', 1) }}" type="number" min="1" required>
                    </label>

                    <label>
                        仕入日
                        <input name="day" value="{{ old('day', $today) }}" type="date" required>
                    </label>

                    <label class="wide">
                        容量（ml）
                        <input name="ml" value="{{ old('ml') }}" type="number" min="1" max="99999999" required>
                    </label>
                    <label class="wide">
                        1本の税込定価（円・不明なら空欄）
                        <input name="retail_price" value="{{ old('retail_price') }}" type="number" min="0" max="99999999">
                    </label>
                    <output class="wide serving-price"></output>
                </div>
                @include('sakes.fields')
            </fieldset>
            <div class="actions editActions">
                <button type="submit" class="primary">保存</button>
            </div>
        </form>
    </main>
    <script type="module">
        const products = {{ Js::from($products) }};
        {!! file_get_contents(resource_path('js/sake-pricing.js')) !!}
        const fields = document.getElementById('productForm').elements;
        const details = document.getElementById('productDetails');
        const hint = document.getElementById('number-hint');
        const initial = hint.textContent;
        function matchProduct() {
            const product = byName.get(sakeKey(fields.namedItem('name').value));
            details.disabled = details.hidden = Boolean(product);
            fields.sakeId.value = product?.id ?? '';
            hint.textContent = product ? 'No.' + product.number + ' ' + product.name + ' に追加します。' : initial;
        }
        fields.namedItem('name').addEventListener('input', matchProduct);
        matchProduct();
        watchPrices(fields.ml, fields.retail_price, document.querySelector('.serving-price'));
    </script>
@endsection
