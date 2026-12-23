@extends('sakes.layout')

@section('title', 'メニュー作成')

@section('content')
    <main id="sake-menu" class="max-w-[1560px] [&>p]:text-sm [&>p]:text-subtle" data-search="{{ route('sakes.menu.suggestions', [], false) }}">
        <p>日本酒名の完全一致・候補選択で、グラス価格と1合価格も入ります。グラス価格から選ぶと、入力した金額はそのまま残ります。</p>
        <p>「保存」と「メニュー作成」で店舗ごとのメニューを保存し、酒一覧の掲載状況を更新します。「ストック増減」は保存されません。</p>
        <p>「メニュー作成」のときだけ共通ストックを増減し、PDFを出力します。−1で1本減、1で1本増、空欄・0は変更なしです。</p>
        @if ($stores)
            @csrf
            <label class="mt-5 flex items-center gap-3">店舗
                <select id="menu-store" class="max-w-[min(250px,75%)]">
                    @foreach ($stores as $id => $label)
                        <option value="{{ $id }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        @forelse ($stores as $id => $store)
            <section class="mt-5 space-y-3" data-store="{{ $id }}" @unless($loop->first) hidden @endunless>
                <div class="flex flex-wrap items-center gap-2 max-sm:[&_button]:px-2 max-sm:[&_button]:text-xs">
                    <span class="mr-auto font-semibold max-sm:w-full" data-state aria-live="polite"></span>
                    <button type="button" data-pdf="{{ $store }}">メニュー作成</button>
                    <button type="button" class="primary" data-save="{{ route('sakes.menu.save', $id, false) }}">保存</button>
                </div>
                <div class="text-sm font-medium text-jade" role="status"></div>
                <div class="menu-table overflow-x-auto rounded-xl border border-line bg-white">
                    <table class="w-full text-left text-sm" aria-label="{{ $store }}">
                        <thead class="bg-emerald-50 whitespace-nowrap"><tr>
                            @foreach ($columns as $label)
                                <th scope="col">{{ $label }}</th>
                            @endforeach
                            <th scope="col">ストック増減</th>
                            <th scope="col">操作</th>
                        </tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
                <button type="button" data-add>＋ 行を追加</button>
                <label class="menu-footnote mt-5">
                    PDF下部の注意書き（任意）
                    <input type="text" maxlength="160" placeholder="例：表示価格はすべて税込です。">
                </label>
            </section>
        @empty
            <p>店舗が登録されていません。</p>
        @endforelse
        <template id="menu-row">
            <tr class="focus-within:bg-emerald-50">
                @foreach ($columns as $field => $label)
                    <td>
                        @if ($field === 'name')
                            <input name="name" aria-label="日本酒名" autocomplete="off" maxlength="255" placeholder="銘柄名を入力"
                                   role="combobox" aria-autocomplete="list" aria-expanded="false">
                            <div class="menu-options" role="listbox" aria-label="銘柄候補" hidden></div>
                        @elseif ($field === 'glass_price')
                            <input type="text" inputmode="numeric" pattern="[0-9]{1,8}" name="glass_price"
                                   aria-label="グラス価格" autocomplete="off" placeholder="金額で検索" title="8桁以内の整数を入力してください"
                                   role="combobox" aria-autocomplete="list" aria-expanded="false">
                            <div class="menu-options w-56" role="listbox" aria-label="グラス価格が近い銘柄" hidden></div>
                        @elseif ($field === 'go_price')
                            <input type="number" name="{{ $field }}" aria-label="{{ $label }}" min="0" max="99999999" step="1">
                        @else
                            <input type="text" name="{{ $field }}" aria-label="{{ $label }}">
                        @endif
                    </td>
                @endforeach
                <td><input type="number" name="stock_delta" aria-label="ストック増減" step="1" min="-999999" max="999999" placeholder="0"></td>
                <td>
                    <div class="flex gap-1 [&_button]:h-11 [&_button]:min-w-11 [&_button]:whitespace-nowrap [&_button]:px-2">
                        <button type="button" data-move="up" aria-label="上へ">↑</button>
                        <button type="button" data-move="down" aria-label="下へ">↓</button>
                        <button type="button" class="text-red-800" data-delete>削除</button>
                    </div>
                </td>
            </tr>
        </template>
    </main>
    <script defer src="{{ asset('sake/vendor/pdf-lib/pdf-lib.min.js') }}"></script>
    <script type="module">
        {!! file_get_contents(resource_path('js/sake-menu-pdf.js')) !!}
        const savedMenus = {{ Illuminate\Support\Js::from($saved) }};
        {!! file_get_contents(resource_path('js/sake-menu.js')) !!}
    </script>
@endsection
