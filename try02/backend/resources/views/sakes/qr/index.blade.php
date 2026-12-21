@extends('sakes.layout')
@section('title', 'QR一覧')

@section('content')
    <main class="qr-page">
        <div class="qr-heading">
            <h1>QR一覧</h1>
            @if ($store)
                <form method="get" action="{{ route('sakes.qr.index', [], false) }}">
                    <select name="store" aria-label="店舗" onchange="this.form.requestSubmit()">
                        @foreach ($stores as $shop)
                            <option value="{{ $shop->id }}" @selected($shop->is($store))>{{ \App\Models\Store::STOCK_LABELS[$shop->name] ?? $shop->name }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit">表示</button></noscript>
                </form>
            @endif
        </div>
        @forelse ($sakes as $sake)
            <a class="qr-item" href="{{ route('sakes.qr.show', [$store, $sake->number], false) }}">
                <small>{{ sprintf('%03d', $sake->number) }}</small>
                <strong>{{ $sake->name }}</strong>
                <span aria-hidden="true">›</span>
            </a>
        @empty
            <p>{{ $store ? 'この店舗に在庫のある日本酒はありません。' : '店舗が登録されていません。' }}</p>
        @endforelse
    </main>
@endsection
