@extends('sakes.layout')

@section('title', '日本酒在庫')

@section('content')
    <main id="inventoryList">
        @php
            $storeLabels = \App\Models\Store::STOCK_LABELS;
            $storeIds = \App\Models\Store::whereIn('name', array_keys($storeLabels))->pluck('id', 'name');
            $locations = [0 => '総在庫'];
            foreach ($storeLabels as $name => $label) {
                if ($storeIds->has($name)) {
                    $locations[$storeIds[$name]] = $label;
                }
            }
            $location = request()->integer('location');
            $location = isset($locations[$location]) ? $location : 0;
            $columns = [
                'number' => 'No',
                'name' => '商品',
                'area' => '生産元',
                'stock' => '在庫',
                'purchaseDate' => '仕入日',
                'purchasePrice' => '単価',
            ];
            $active = collect(array_keys($columns))->first(fn ($key) => request()->has($key), 'number');
            $ascending = request()->query($active, 'asc') === 'asc';
        @endphp

        <nav class="inventory-heading">
            <div class="search">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="10" cy="10" r="7"/>
                    <path d="m15 15 6 6"/>
                </svg>
                <input type="search" id="sake-search" placeholder="日本酒名" aria-label="日本酒名で検索" aria-controls="products">
            </div>
            <form class="inventory-location" method="GET" action="{{ route('sakes.index') }}" aria-label="在庫の表示先">
                @if (request()->has($active))
                    <input type="hidden" name="{{ $active }}" value="{{ $ascending ? 'asc' : 'desc' }}">
                @endif
                <select name="location" aria-label="在庫の表示先" onchange="this.form.requestSubmit()">
                    @foreach ($locations as $key => $label)
                        <option value="{{ $key }}" @selected($location === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit">表示</button></noscript>
            </form>
        </nav>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        <div id="list">
            <form class="row head" id="columns" method="GET" action="{{ route('sakes.index') }}">
                @if ($location !== 0)
                    <input type="hidden" name="location" value="{{ $location }}">
                @endif
                @foreach ($columns as $key => $label)
                    @php
                        $current = $key === $active;
                        $descendingNext = $current && $ascending;
                    @endphp
                    <button type="submit" name="{{ $key }}" value="{{ $descendingNext ? 'desc' : 'asc' }}"
                        @class(['origin' => $key === 'area'])
                        @if ($current) data-current @endif
                        aria-label="{{ $label }}{{ $current ? ($ascending ? '（昇順）' : '（降順）') : '' }}を{{ $descendingNext ? '降順' : '昇順' }}に並べ替え">
                        {{ $label }}@if ($current)<span aria-hidden="true">{{ $ascending ? '↑' : '↓' }}</span>@endif
                    </button>
                @endforeach
            </form>
            <div id="products">
                @forelse ($products as $sake)
                    <a class="row" href="{{ route('sakes.edit', ['id' => $sake->id]) }}">
                        <span>{{ sprintf('%03d', $sake->no) }}</span>
                        <span>
                            <strong class="productName">{{ $sake->name }}</strong>
                            <small>{{ $sake->capacity }} ml</small>
                        </span>
                        <span class="origin">{{ $sake->area_name ?? '—' }}<small>{{ $sake->brewery_name }}</small></span>
                        <span class="qtyCell">
                            <b @class(['stock', 'zero' => !$sake->stock])>{{ $sake->stock }} 本</b>
                        </span>
                        <span class="dateCell">{{ $sake->latestBottle?->purchased_on->format('Y-m-d') ?? '—' }}</span>
                        <span class="right">{{ $sake->latestBottle ? '¥'.number_format($sake->latestBottle->purchase_price) : '—' }}</span>
                        <span class="arrow" aria-hidden="true">›</span>
                    </a>
                @empty
                    <p class="empty">登録された商品はありません。</p>
                @endforelse
                <p class="empty" id="no-matches" role="status" hidden>該当する日本酒はありません。</p>
            </div>
        </div>
    </main>
    <script type="module">
        {!! file_get_contents(resource_path('js/sake-search.js')) !!}
    </script>
@endsection
