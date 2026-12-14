@extends('sakes.layout')

@section('title', '商品編集')

@section('content')
    <main id="editor" data-id="{{ request()->route('id') }}">
        <nav>
            <h1 id="editorTitle">商品編集</h1>
            <a class="back" id="returnList" href="{{ route('sakes.index') }}">一覧に戻る</a>
        </nav>

        <form id="productForm">
            <div id="stockPanel"></div>

            @include('sakes.fields')

            <div class="actions editActions">
                <button type="button" class="danger" id="removeProduct">削除</button>
                <button type="submit" class="primary">保存</button>
            </div>
        </form>
    </main>
@endsection

@section('script', 'editor')
