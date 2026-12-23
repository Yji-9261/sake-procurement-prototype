@extends('sakes.layout')
@section('title', 'QR表示')

@section('content')
    <main class="max-w-2xl space-y-4">
        <h1>QR表示</h1>
        <form method="GET" action="{{ route('sakes.qr.brands', [], false) }}" role="search" class="flex items-center gap-2">
            <input type="search" name="q" aria-label="日本酒名" placeholder="日本酒名で検索" maxlength="255" value="{{ request('q') }}">
            <button class="primary shrink-0">検索</button>
            <a class="shrink-0" href="{{ route('sakes.qr.brands', [], false) }}">クリア</a>
        </form>
        @if ($errors->any())
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ route('sakes.qr.preview', request()->only(['q', 'page']), false) }}"
              id="qr-selection" class="sticky top-15 z-10 flex flex-wrap items-center gap-2 bg-white p-2 shadow-sm md:top-18">
            @csrf
            <input type="hidden" name="ids">
            <output class="mr-auto text-sm">0件選択中</output>
            <button type="button" id="qr-clear" class="text-sm" disabled>全解除</button>
            <button class="primary" type="submit" disabled>QRコード表示</button>
        </form>
        <div id="qr-brands" class="divide-y divide-line overflow-hidden rounded-xl border border-line bg-white">
            @forelse ($brands as $brand)
                <label class="flex min-h-13 cursor-pointer items-center gap-3 px-4 py-2 hover:bg-emerald-50 has-checked:bg-emerald-50">
                    <input type="checkbox" class="mt-0 size-5 shrink-0 accent-jade" value="{{ $brand->id }}">
                    <span class="shrink-0 text-sm text-jade">No.{{ $brand->number }}</span>
                    <span class="wrap-anywhere text-base">{{ $brand->name }}</span>
                </label>
            @empty
                <p class="p-4 text-center">該当する日本酒がありません。</p>
            @endforelse
        </div>
        {{ $brands->onEachSide(1)->links() }}
    </main>
    <script type="module">
        {!! file_get_contents(resource_path('js/qr-selection.js')) !!}
    </script>
@endsection
