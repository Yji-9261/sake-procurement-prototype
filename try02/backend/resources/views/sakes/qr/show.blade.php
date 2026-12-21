@extends('sakes.layout')
@section('title', 'QR詳細')

@section('content')
    <main class="qr-page">
        <a href="{{ route('sakes.qr.index', ['store' => $store->id], false) }}">‹ QR一覧に戻る</a>
        <div class="qr-card">
            <p>{{ \App\Models\Store::STOCK_LABELS[$store->name] ?? $store->name }}　No.{{ sprintf('%03d', $sake->number) }}</p>
            <h1>{{ $sake->name }}</h1>
            <a href="{{ $url }}">
                <img width="512" height="512" src="data:image/svg+xml;base64,{{ $qr }}" alt="{{ $sake->name }}の読み取り画面を開く">
            </a>
        </div>
    </main>
@endsection
