@php($selectedNo = (int) old('no', $sake->no ?? 0))

<div class="grid">
    <label class="wide">
        商品No
        <select name="no" @required(isset($sake)) aria-describedby="number-hint">
            @unless (isset($sake))
                <option value="" @selected($selectedNo === 0)>自動</option>
            @endunless
            @for ($no = 1; $no <= $maxNo; $no++)
                <option value="{{ $no }}" @selected($selectedNo === $no)>{{ $numberLabels[$no] ?? sprintf('%03d', $no) }}</option>
            @endfor
        </select>
    </label>
</div>
@isset($sake)
    <p id="number-hint" class="muted">使用中のNoを選んだ場合、その商品と編集中の商品のNoが入れ替わります。</p>
@else
    <p id="number-hint" class="muted">登録済みの商品Noを選ぶと、商品情報と最新の仕入単価が入ります。保存すると入荷分がストックに加算されます。</p>
@endisset
