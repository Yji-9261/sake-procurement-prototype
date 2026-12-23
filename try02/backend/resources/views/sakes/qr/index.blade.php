@extends('sakes.layout')
@section('title', '仕入れ履歴')

@section('content')
    <main class="max-w-4xl space-y-4 wrap-anywhere">
        <h1>仕入れ履歴</h1>
        <form method="GET" action="{{ route('sakes.qr.index', [], false) }}" role="search"
              class="flex items-end gap-3">
            <label>仕入れ月
                <input type="month" name="month" value="{{ request('month') }}" placeholder="YYYY-MM"
                       pattern="[0-9]{4}-(0[1-9]|1[0-2])" onchange="this.form.requestSubmit()">
            </label>
            <a class="back shrink-0" href="{{ route('sakes.qr.index', [], false) }}">クリア</a>
        </form>
        @if ($errors->any())
            <p role="alert">{{ $errors->first() }}</p>
        @endif
        <p class="muted">表示中の明細を集計し、仕入日ごとに銘柄1種類につき1枚のタグを発行します。</p>
        @forelse ($groups as $date => $lines)
            <section class="panel pt-0 sm:pt-0">
                <div class="my-4 flex flex-wrap items-center justify-between gap-3">
                    <h2>{{ $lines->first()->purchased_on->format('Y年n月j日') }}</h2>
                    <span>{{ $lines->unique('number')->count() }}銘柄 ・ {{ $lines->sum('quantity') }}本</span>
                </div>
                <table class="w-full text-right text-xs sm:text-sm [&_tr]:border-b [&_tr]:border-line [&_:is(th,td)]:px-1 [&_:is(th,td)]:py-2 [&_:is(th,td):first-child]:text-left [&_td:not(:first-child)]:whitespace-nowrap">
                    <thead><tr><th>日本酒名</th><th>本数</th><th>税込定価</th><th>小計</th></tr></thead>
                    <tbody>
                        @foreach ($lines as $line)
                            <tr>
                                <td>{{ $line->name }}<small class="block text-subtle">No.{{ sprintf('%03d', $line->number) }}　{{ $line->volume_ml }}ml</small></td>
                                <td>{{ $line->quantity }}本</td>
                                <td>{{ $line->retail_price === null ? '未設定' : '¥'.number_format($line->retail_price) }}</td>
                                <td>{{ $line->retail_price === null ? '—' : '¥'.number_format($line->retail_price * $line->quantity) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="my-3 text-right">
                    @if ($lines->whereNotNull('retail_price')->isEmpty())
                        合計未確定（定価未設定）
                    @else
                        {{ $lines->containsStrict('retail_price', null) ? '合計（未設定分を除く）' : '合計' }}
                        <strong>¥{{ number_format($lines->sum(fn ($line) => $line->retail_price * $line->quantity)) }}</strong>
                    @endif
                </div>
                <a class="primary block text-center" href="{{ route('sakes.qr.show', ['date' => $date] + request()->only(['month', 'page']), false) }}">QRコードを発行</a>
            </section>
        @empty
            <p class="panel text-center">{{ request()->filled('month') ? '検索条件に一致する仕入れがありません。' : '仕入れ履歴がありません。' }}</p>
        @endforelse
        {{ $days->onEachSide(1)->links() }}
    </main>
@endsection
