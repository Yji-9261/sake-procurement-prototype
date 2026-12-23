@extends('sakes.layout')
@section('title', 'QRタグのプレビュー')

@section('content')
    <main class="max-w-4xl space-y-3 wrap-anywhere">
        @if ($date)
            <a href="{{ route('sakes.qr.index', request()->only(['month', 'page']), false) }}">‹ 仕入れ履歴に戻る</a>
        @else
            <a href="{{ route('sakes.qr.brands', request()->only(['q', 'page']), false) }}">‹ 銘柄選択に戻る</a>
        @endif
        <div class="my-4 flex flex-wrap items-center justify-between gap-3">
            <h1>{{ $date ? $date.' 仕入分' : '選択した銘柄（'.$tags->count().'件）' }}</h1>
            <button class="primary" id="qr-download" data-date="{{ $date ?? '選択銘柄' }}" disabled>PDFダウンロード</button>
        </div>
        <fieldset id="qr-size" class="flex max-w-72 divide-x divide-jade overflow-hidden rounded-lg border border-jade" aria-label="タグサイズ">
            @foreach ([2 => '大', 3 => '中', 4 => '小'] as $columns => $label)
                <label class="flex-1 cursor-pointer">
                    <input class="peer sr-only" type="radio" name="qr-size" value="{{ $columns }}" @checked($columns === 4)>
                    <span class="grid min-h-11 place-items-center bg-white text-jade peer-checked:bg-jade peer-checked:text-white peer-focus-visible:-outline-offset-4 peer-focus-visible:outline-2 peer-focus-visible:outline-amber-400">{{ $label }}</span>
                </label>
            @endforeach
        </fieldset>
        <p id="qr-status" role="status">タグを準備しています…</p>
        <p>実際のサイズ（100%）で印刷し、点線に沿って切り取ってください。</p>
        <p>読み取り先　{{ $base }}</p>
        @if (in_array(parse_url($base, PHP_URL_HOST), ['localhost', '127.0.0.1', '[::1]']))
            <p role="alert">このURLは別の端末から開けません。配布用のタグは公開URLで発行してください。</p>
        @endif
        <div id="qr-sheets" class="space-y-4 overflow-x-auto"></div>
    </main>
    <script defer src="{{ asset('sake/vendor/pdf-lib/pdf-lib.min.js') }}"></script>
    <script type="module">
        const tags = {{ Illuminate\Support\Js::from($tags) }};
        {!! file_get_contents(resource_path('js/qr-tags.js')) !!}
    </script>
@endsection
