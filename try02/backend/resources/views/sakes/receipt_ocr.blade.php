@extends('sakes.layout')
@section('title', 'レシート入荷')

@section('content')
    <main id="ocr" data-mode="{{ request()->query('mode') === 'camera' ? 'camera' : 'file' }}"
          data-analyze="{{ route('api.receipt.analyze', [], false) }}" data-store="{{ route('api.receipt.store', [], false) }}">
        <nav>
            <h1>仕入れ管理</h1>
            <a class="back" href="{{ route('sakes.index') }}">一覧に戻る</a>
        </nav>
        <p class="muted">撮影または画像選択で、レシートをGeminiへ送信します。入荷確定まで在庫は変更されません。</p>
        <div class="ocr-tools">
            <button type="button" id="open-camera">レシート撮影</button>
            <button type="button" id="choose-image">画像を選択</button>
            <input id="file-input" type="file" accept="image/jpeg" hidden>
            <button type="button" id="retry" hidden>再解析</button>
        </div>
        <p id="ocr-error" role="alert" hidden></p>
        <div class="ocr-layout">
            <section class="ocr-preview">
                <p id="hint">JPEG画像（5MB以下）を選んでください。</p>
                <img id="preview" alt="仕入れレシート" hidden>
            </section>
            <form id="draft">
                @csrf
                <h2>仕入れリスト</h2>
                <p class="muted" id="ocr-time" hidden></p>
                <p id="empty" class="muted">読み取りが完了すると、ここに明細が表示されます。</p>
                <fieldset id="details" hidden disabled>
                    <div class="ocr-grid">
                        <label>購入日<input name="purchaseDate" type="date" required></label>
                        <label>購入店舗名<input name="storeName" maxlength="255"></label>
                        <label>支払い方法<input name="paymentMethod" maxlength="255"></label>
                        <label>インボイス番号<input name="invoiceNumber" maxlength="255"></label>
                        <label class="wide">備考<input name="notes" maxlength="5000"></label>
                    </div>
                    <p class="muted">金額は税込です。単価を1本の定価候補として表示します。確認・修正し、不明なら空欄にしてください。</p>
                    <div id="lines"></div>
                    <button type="button" id="add">＋ 明細追加</button>
                    <div class="ocr-grid ocr-totals">
                        <label>明細合計<output id="sum"></output></label>
                        <label>レシート合計（円）<input name="totalAmount" type="number" min="0"></label>
                    </div>
                    <p class="muted">銘柄・容量・金額をご確認ください。確定するとストックに追加されます。</p>
                    <div class="actions">
                        <button type="button" id="csv">CSV出力</button>
                        <button class="primary" type="submit" id="save">入荷確定</button>
                    </div>
                </fieldset>
            </form>
        </div>

        <template id="line-template">
            <fieldset class="item">
                <label>銘柄：<input name="name" required maxlength="255"></label>
                <label>容量：<input name="capacity" required type="number" min="1" max="99999999">ml</label>
                <label>本数：<input name="quantity" required type="number" min="1" max="999">本</label>
                <label>定価候補：<input name="unitPrice" type="number" min="0" max="99999999">円</label>
                <label>合計価格：<input name="lineTotal" type="number" min="0">円</label>
                <output class="serving-price"></output>
                <label>商品選択：
                    <select name="sakeId">
                        <option value="">銘柄から自動判定</option>
                    </select>
                </label>
                <button type="button" data-remove>削除</button>
            </fieldset>
        </template>

        <dialog id="camera-modal" aria-label="レシート撮影">
            <video autoplay playsinline muted></video>
            <p>撮影すると画像をGeminiに送信します。</p>
            <div class="actions">
                <button id="close-camera">キャンセル</button>
                <button class="primary" id="snap" disabled>撮影して解析</button>
            </div>
        </dialog>
        <dialog id="busy" aria-labelledby="progress">
            <progress aria-label="処理中"></progress>
            <p id="progress" role="status"></p>
            <button type="button" id="abort">キャンセル</button>
        </dialog>
    </main>
    <script type="module">
        const products = {{ Js::from($products) }};
        {!! file_get_contents(resource_path('js/sake-pricing.js')) !!}
        {!! file_get_contents(resource_path('js/receipt_ocr.js')) !!}
    </script>
@endsection
