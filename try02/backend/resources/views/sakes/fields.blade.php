<div class="grid">
    <label class="wide">
        商品No
        <select id="productNumber"></select>

        <span class="muted" id="numberInfo" aria-live="polite"></span>
    </label>

    <label class="wide">
        銘柄
        <input name="name" required pattern=".*\S.*">
    </label>

    <label>
        容量（ml）
        <input name="ml" type="number" min="1" max="99999999" required>
    </label>

    <label>
        生産県名
        <input name="region">
    </label>

    <label>
        蔵名
        <input name="brew">
    </label>

    <label>
        フレーバー
        <input name="taste">
    </label>

    <label class="wide">
        コメント
        <textarea name="memo" rows="5"></textarea>
    </label>
</div>

<article class="grid">
    <b class="wide">販売価格</b>

    @foreach ([
        'glass' => '定価グラス',
        'go' => '定価1合',
        'market' => '市場価格グラス',
        'expected' => 'うちで売れる予想額グラス',
    ] as $key => $label)
        <label>
            {{ $label }}（円）
            <input name="{{ $key }}" type="number" min="0" max="99999999">
        </label>
    @endforeach

    <div id="priceNotice" class="wide muted"></div>
</article>

<p id="deleteWarning" class="muted"></p>
