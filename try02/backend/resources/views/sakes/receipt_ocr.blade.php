@extends('sakes.layout')
@section('title', '仕入れリスト')

@section('content')
    <main id="ocr" class="max-w-7xl" data-mode="{{ request()->query('mode') === 'camera' ? 'camera' : 'file' }}"
          data-analyze="{{ route('api.receipt.analyze', [], false) }}" data-store="{{ route('api.receipt.store', [], false) }}">
        <h1 class="mb-5">仕入れリスト</h1>
        <p class="muted">手入力で明細を追加できます。撮影または画像選択をすると、レシートをGeminiに送信します。</p>
        <div class="my-4 flex flex-wrap gap-2">
            <button type="button" id="open-camera">レシート撮影</button>
            <button type="button" id="choose-image">画像を選択</button>
            <input id="file-input" type="file" accept="image/jpeg" hidden>
            <button type="button" id="retry" hidden>再解析</button>
        </div>
        <p id="ocr-error" role="alert" hidden></p>
        <div class="grid items-start gap-4 lg:grid-cols-[minmax(240px,1fr)_minmax(0,2fr)]">
            <section class="panel max-h-[32dvh] overflow-auto text-center lg:max-h-[72dvh]">
                <p id="hint">JPEG画像（5MB以下）を選んでください。</p>
                <img id="preview" class="w-full" alt="仕入れレシート" hidden>
            </section>
            <form id="draft" class="panel min-w-0 space-y-3" data-draft-id="{{ Illuminate\Support\Str::uuid() }}">
                @csrf
                <p class="muted" id="ocr-time" hidden></p>
                <fieldset id="details" class="space-y-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label>購入日<input name="purchaseDate" type="date" value="{{ today('Asia/Tokyo')->toDateString() }}" required></label>
                        <label>購入店舗名<input name="storeName" maxlength="255"></label>
                        <label>支払い方法<input name="paymentMethod" maxlength="255"></label>
                        <label>インボイス番号<input name="invoiceNumber" maxlength="255"></label>
                        <label class="col-span-full">備考<input name="notes" maxlength="5000"></label>
                    </div>
                    <p class="muted">金額は税込です。単価を1本の定価候補として表示します。確認・修正し、不明なら空欄にしてください。</p>
                    <h2>仕入れ明細</h2>
                    <div id="lines"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" id="add" class="col-span-2 sm:justify-self-start">＋ 明細追加</button>
                        <label>明細合計<output id="sum" class="mt-3 block text-base"></output></label>
                        <label>レシート合計（円）<input name="totalAmount" type="number" min="0"></label>
                    </div>
                    <p class="muted">銘柄・容量・金額をご確認ください。確定するとストックに追加されます。</p>
                    <div class="actions">
                        <a class="back" href="{{ route('sakes.index') }}">キャンセル</a>
                        <button class="primary" type="submit" id="save">入荷確定</button>
                    </div>
                </fieldset>
            </form>
        </div>

        <template id="line-template">
            <fieldset class="item my-3 grid gap-3 rounded-xl border border-line bg-emerald-50/50 p-3">
                <label>商品選択：
                    <select name="sakeId">
                        <option value="">新規作成</option>
                    </select>
                </label>
                <label>銘柄：<input name="name" required maxlength="255"></label>
                <label>容量：<input name="capacity" required type="number" min="1" max="99999999">ml</label>
                <label>本数：<input name="quantity" required type="number" min="1" max="999">本</label>
                <label>定価候補：<input name="unitPrice" type="number" min="0" max="99999999">円</label>
                <label>合計価格：<input name="lineTotal" type="number" min="0">円</label>
                <output class="serving-price"></output>
                <div data-estimates class="grid gap-2 border-t border-line pt-3">
                    <p>新規銘柄の参考情報（任意）</p>
                    <label>生産地
                        <select name="region">
                            <option value="">未設定</option>
                            @foreach (\App\Models\SwArea::ALL_AREA as $area)
                                <option value="{{ $area }}">{{ $area }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>蔵名<input name="brew" maxlength="255"></label>
                    <label>フレーバー<input name="taste" maxlength="255"></label>
                    <label>コメント<textarea name="memo" rows="3" maxlength="255"></textarea></label>
                    <p>グラス（80ml・税込）</p>
                    <label>市場価格<input name="market_glass_price" type="number" min="0" max="99999999">円</label>
                    <label>うちで売れる予想額<input name="my_glass_price" type="number" min="0" max="99999999">円</label>
                </div>
                <small data-existing hidden>登録済みの銘柄です。商品情報は変更せず、入荷本数を加算します。</small>
                <button type="button" class="justify-self-end text-red-800" data-remove>削除</button>
            </fieldset>
        </template>

        <dialog id="camera-modal" class="space-y-3 [&_video]:max-h-[55dvh] [&_video]:w-full" aria-label="レシート撮影">
            <video autoplay playsinline muted></video>
            <p>撮影すると画像をGeminiに送信します。</p>
            <div class="actions">
                <button id="close-camera">キャンセル</button>
                <button class="primary" id="snap" disabled>撮影して解析</button>
            </div>
        </dialog>
        <dialog id="busy" class="space-y-4 text-center accent-jade" aria-labelledby="progress">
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
