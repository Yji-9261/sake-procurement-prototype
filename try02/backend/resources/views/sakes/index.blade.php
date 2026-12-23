@extends('sakes.layout')

@section('title', '日本酒在庫')

@section('content')
    <main id="inventoryList">
        @php
            $columns = [
                'number' => 'No',
                'name' => '商品',
                'area' => '生産元',
                'stock' => '在庫',
                'purchaseDate' => '仕入日',
                'retailPrice' => '定価',
            ];
            $active = collect(array_keys($columns))->first(fn ($key) => request()->has($key), 'number');
            $ascending = request()->query($active, 'asc') === 'asc';
        @endphp

        <nav class="inventory-heading grid gap-3">
            <form class="inventory-location w-44 justify-self-end [&_select]:font-semibold [&_select]:text-jade" method="GET" action="{{ route('sakes.index') }}" aria-label="在庫の表示先">
                @if (request()->has($active))
                    <input type="hidden" name="{{ $active }}" value="{{ $ascending ? 'asc' : 'desc' }}">
                @endif
                @if (request()->filled('q'))
                    <input type="hidden" name="q" value="{{ request('q') }}">
                @endif
                <select name="location" aria-label="在庫の表示先" onchange="this.form.requestSubmit()">
                    @foreach ($locations as $key => $label)
                        <option value="{{ $key }}" @selected($location === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit">表示</button></noscript>
            </form>
            <form id="inventory-filter" class="grid grid-cols-[minmax(0,1fr)_auto] gap-2" method="GET" action="{{ route('sakes.index') }}" role="search">
                @if ($location !== 0)
                    <input type="hidden" name="location" value="{{ $location }}">
                @endif
                @if (request()->has($active))
                    <input type="hidden" name="{{ $active }}" value="{{ $ascending ? 'asc' : 'desc' }}">
                @endif
                <div class="search relative">
                    <svg class="pointer-events-none absolute top-3.5 left-3 text-subtle" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="10" cy="10" r="7"/>
                        <path d="m15 15 6 6"/>
                    </svg>
                    <input type="search" id="sake-search" class="pl-10" name="q" maxlength="255" value="{{ request('q') }}" placeholder="日本酒名" aria-label="日本酒名で検索" aria-controls="products">
                </div>
                <button type="submit" class="primary">検索</button>
            </form>
        </nav>

        @if (session('status'))
            <p class="mt-3 text-jade" role="status">{{ session('status') }}</p>
        @endif

        <div id="inventory-results" aria-live="polite">
            <div id="list" class="my-5 overflow-hidden rounded-xl border border-line bg-white">
                <form class="inventory-row bg-emerald-50 text-subtle" id="columns" method="GET" action="{{ route('sakes.index') }}">
                    @if (request()->filled('q'))
                        <input type="hidden" name="q" value="{{ request('q') }}">
                    @endif
                    @if ($location !== 0)
                        <input type="hidden" name="location" value="{{ $location }}">
                    @endif
                    @foreach ($columns as $key => $label)
                        @php
                            $current = $key === $active;
                            $descendingNext = $current && $ascending;
                        @endphp
                        <button type="submit" name="{{ $key }}" value="{{ $descendingNext ? 'desc' : 'asc' }}"
                            @class(['min-h-11 whitespace-nowrap border-0 bg-transparent p-0 text-left hover:underline data-current:text-jade data-current:underline last:text-right', 'hidden md:block' => $key === 'area'])
                            @if ($current) data-current @endif
                            aria-label="{{ $label }}{{ $current ? ($ascending ? '（昇順）' : '（降順）') : '' }}を{{ $descendingNext ? '降順' : '昇順' }}に並べ替え">
                            {{ $label }}@if ($current)<span aria-hidden="true">{{ $ascending ? '↑' : '↓' }}</span>@endif
                        </button>
                    @endforeach
                </form>
                <div id="products">
                    @forelse ($products as $sake)
                        <a class="inventory-row border-t border-line py-4 font-normal text-ink wrap-anywhere hover:bg-emerald-50 data-label-missing:bg-orange-100 data-label-missing:hover:bg-orange-200" @if (blank($sake->front_label_path) || blank($sake->back_label_path)) data-label-missing="{{ $sake->id }}" title="ラベル画像未登録" @endif href="{{ route('sakes.edit', ['id' => $sake->id]) }}">
                            <span>{{ sprintf('%03d', $sake->number) }}</span>
                            <span>
                                <strong class="text-sm sm:text-base">{{ $sake->name }}</strong>
                            </span>
                            <span class="hidden md:block">{{ $sake->area_name ?? '—' }}<small class="block text-subtle">{{ $sake->brewery_name }}</small></span>
                            <span class="whitespace-nowrap">
                                @php($available = $location ? $sake->is_listed : $sake->stock > 0)
                                <b @class(['text-jade' => $available, 'text-stone-500' => !$available])>{{ $location ? ($available ? '◯' : '-') : $sake->stock.' 本' }}</b>
                            </span>
                            <span class="text-center text-[11px] sm:text-sm">{{ $sake->latestBottle?->purchased_on->format('Y-m-d') ?? '—' }}</span>
                            <span class="text-right">{{ $sake->latestBottle?->retail_price !== null ? '¥'.number_format($sake->latestBottle->retail_price) : '—' }}</span>
                            <span class="hidden text-lg md:block" aria-hidden="true">›</span>
                        </a>
                    @empty
                        <p class="p-6 text-center text-subtle">{{ request()->filled('q') ? '該当する日本酒はありません。' : '登録された商品はありません。' }}</p>
                    @endforelse
                </div>
            </div>
            {{ $products->onEachSide(1)->links() }}
        </div>
    </main>
    <script type="module">
        {!! file_get_contents(resource_path('js/sake-search.js')) !!}
    </script>
@endsection
