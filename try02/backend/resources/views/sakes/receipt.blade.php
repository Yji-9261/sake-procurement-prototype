@extends('sakes.layout')

@section('title', 'レシート入力')

@section('content')
    <main id="receiptPage">
        <nav>
            <h1>レシート入力</h1>
            <a class="back" id="returnList" href="{{ route('sakes.index') }}">一覧に戻る</a>
        </nav>

        <section id="camera">
            <video id="live" autoplay muted playsinline hidden></video>
            <img id="photo" alt="撮影したレシート" hidden>

            <p class="muted" id="cameraStatus" role="status"></p>

            <div class="flex" style="flex-wrap:wrap;margin:12px 0">
                <button type="button" class="primary" id="shoot" disabled>撮影</button>
                <button type="button" id="retry" hidden>撮り直す</button>
                <button type="button" id="choose">画像を選択</button>
                <button type="button" id="manual">手入力</button>
            </div>
            <input type="file" accept="image/*" id="pick" hidden>
            <input type="file" accept="image/*" capture="environment" id="native" hidden>
        </section>

        <form id="linesForm" hidden>
            <p class="muted">AI読み取りは未接続です。Noを選択するか、明細を直接入力してください。</p>

            <table id="receipt" aria-label="レシート読み取り結果">
                <colgroup>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                </colgroup>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>名称</th>
                        <th>容量<small>（ml）</small></th>
                        <th>本数</th>
                        <th>合計金額<small>（円）</small></th>
                    </tr>
                </thead>
                <tbody id="rows"></tbody>
                <tfoot>
                    <tr>
                        <td colspan="3">合計</td>
                        <td id="bottles"></td>
                        <td id="amount"></td>
                    </tr>
                </tfoot>
            </table>

            <p class="muted">仕入単価は各行の合計金額を本数で割って計算します。</p>

            <div class="actions">
                <button type="button" id="more">行追加</button>
            </div>

            <div id="receiptInfo" class="grid">
                <label class="wide">
                    仕入日
                    <input type="date" name="day" required>
                </label>
            </div>

            <div class="actions">
                <button class="primary">一括登録</button>
            </div>
        </form>
    </main>
@endsection

@section('script', 'receipt')
