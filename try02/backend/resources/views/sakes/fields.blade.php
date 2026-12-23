<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <label class="col-span-full">
        銘柄
        <input name="name" value="{{ old('name', $sake->name ?? '') }}" required maxlength="255"
               @unless(isset($sake)) list="known-sakes" @endunless>
    </label>
</div>
@unless(isset($sake))
    <datalist id="known-sakes">
        @foreach ($products as $product)
            <option value="{{ $product->name }}">No.{{ $product->number }}</option>
        @endforeach
    </datalist>
    <input type="hidden" name="sakeId">
@endunless
<fieldset id="productDetails" class="mt-4 space-y-5">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <label>
            生産地（都道府県）
            <select name="region" @required(!isset($sake) || $sake->area_name)>
                <option value="">選択してください</option>
                @foreach (\App\Models\SwArea::ALL_AREA as $area)
                    <option value="{{ $area }}" @selected(old('region', $sake->area_name ?? '') === $area)>{{ $area }}</option>
                @endforeach
            </select>
        </label>

        <label>
            蔵名
            <input name="brew" @required(!isset($sake) || $sake->brewery_name) value="{{ old('brew', $sake->brewery_name ?? '') }}">
        </label>

        <label>
            フレーバー
            <input name="taste" @required(!isset($sake) || $sake->flavor) value="{{ old('taste', $sake->flavor ?? '') }}">
        </label>

        <label>
            合う料理
            <textarea name="food_pairing" maxlength="1000" rows="1" placeholder="例：鯛の塩焼き">{{ old('food_pairing', $sake->food_pairing ?? '') }}</textarea>
        </label>

        <label class="col-span-full">
            コメント
            <textarea name="memo" rows="5">{{ old('memo', $sake->comment ?? '') }}</textarea>
        </label>
    </div>

    <article class="border-t border-line pt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <b class="col-span-full">参考価格</b>

        @foreach ([
            'market_glass_price' => '市場価格グラス',
            'my_glass_price' => 'うちで売れる予想額グラス',
        ] as $key => $label)
            <label>
                {{ $label }}（円）
                <input name="{{ $key }}" value="{{ old($key, $sake->{$key} ?? '') }}" type="number" min="0" max="99999999">
            </label>
        @endforeach
    </article>
</fieldset>
