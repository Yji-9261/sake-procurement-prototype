@extends('sakes.layout')

@section('title', '新規登録')

@section('content')
    <main id="editor" data-id="">
        <nav>
            <h1 id="editorTitle">新規登録</h1>
            <a class="back" id="returnList" href="{{ route('sakes.index') }}">一覧に戻る</a>
        </nav>

        <form id="productForm">
            <div class="grid" id="arrival">
                <label>
                    入荷本数
                    <input name="qty" type="number" min="1" max="99999999" required>
                </label>

                <label>
                    仕入日
                    <input name="day" type="date" required>
                </label>

                <label class="wide">
                    仕入単価（円／本）
                    <input name="price" type="number" min="0" max="99999999" required>
                </label>
            </div>

            @include('sakes.fields')

            <div class="actions editActions">
                <button type="submit" class="primary">保存</button>
            </div>
        </form>
    </main>
@endsection

@section('script', 'editor')
