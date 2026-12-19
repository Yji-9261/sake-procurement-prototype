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
                        仕入単価（円／本）
                        <input name="price" value="{{ old('price') }}" type="number" min="0" max="99999999" required>
                    </label>
                </div>

                @include('sakes.fields')
            </fieldset>
            <div class="actions editActions">
                <button type="submit" class="primary">保存</button>
            </div>
        </form>
    </main>
    <script>
        (() => {
            const products = {{ Js::from($productsByNo) }};
            const today = {{ Js::from($today) }};
            const form = document.getElementById('productForm');
            const number = form.elements.namedItem('no');

            function fillProduct() {
                const product = products[number.value];
                const values = product ? { ...product, qty: 1, day: today } : {};
                for (const field of form.querySelectorAll('#arrivalFields [name]')) {
                    field.value = values[field.name] ?? '';
                }
                form.elements.namedItem('name').readOnly = Boolean(product);
                form.elements.namedItem('ml').readOnly = Boolean(product);
            }

            number.addEventListener('change', fillProduct);
            if (products[number.value]) {
                form.elements.namedItem('name').readOnly = true;
                form.elements.namedItem('ml').readOnly = true;
            }
        })();
    </script>
@endsection
