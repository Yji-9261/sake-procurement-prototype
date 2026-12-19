@extends('sakes.layout')

@section('title', '入荷処理')

@section('content')
    <main id="receiptPage">
        <nav>
            <h1>入荷処理</h1>
            <a class="back" id="returnList" href="{{ route('sakes.index') }}">一覧に戻る</a>
        </nav>

        <section id="camera">
            @include('sakes.arrival-options')
        </section>
    </main>
@endsection
