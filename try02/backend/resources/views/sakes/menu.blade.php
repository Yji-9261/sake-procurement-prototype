@extends('sakes.layout')

@section('title', 'メニュー作成')

@section('content')
    <main id="sake-menu">
        @foreach ($menus as $store => $rows)
            <section>
                <div class="flex">
                    <h2>{{ $store }}</h2>
                    @if ($rows !== null)
                        <button type="button" class="primary" data-csv="{{ $store }}">CSVダウンロード</button>
                    @endif
                </div>
                @if ($rows === null)
                    <p>店舗が未登録です。</p>
                @else
                    <div class="menu-table">
                        <table aria-label="{{ $store }}">
                            <thead><tr>
                                <th scope="col">並べ替え</th>
                                @foreach ($headings as $heading)
                                    <th>{{ $heading }}</th>
                                @endforeach
                            </tr></thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td>
                                            <div class="move-buttons">
                                                <button type="button" data-move="up" aria-label="{{ $row[1] }}を上へ" @disabled($loop->first)>↑</button>
                                                <button type="button" data-move="down" aria-label="{{ $row[1] }}を下へ" @disabled($loop->last)>↓</button>
                                            </div>
                                        </td>
                                        @foreach ($row as $cell)
                                            <td>{{ $cell }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if (!$rows)
                        <p>在庫のある銘柄はありません。</p>
                    @endif
                @endif
            </section>
        @endforeach
    </main>
    <script type="module">
        {!! file_get_contents(resource_path('js/sake-menu.js')) !!}
    </script>
@endsection
