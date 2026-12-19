<div class="grid">
    <label class="wide">
        銘柄
        <input name="name" value="{{ old('name', $sake->name ?? '') }}" required pattern=".*\S.*">
    </label>

    <label>
        容量（ml）
        <input name="ml" value="{{ old('ml', $sake->capacity ?? '') }}" type="number" min="1" max="99999999" required>
    </label>

    <label>
        生産地（都道府県）
        <select name="region" @required(!isset($sake) || $sake->area_name)>
            <option value="">選択してください</option>
            @foreach (\App\Models\Area::ALL_AREA as $area)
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

    <label class="wide">
        コメント
        <textarea name="memo" rows="5">{{ old('memo', $sake->comment ?? '') }}</textarea>
    </label>
</div>

<article class="grid">
    <b class="wide">販売価格</b>

    @foreach ([
        'glass_price' => '定価グラス',
        'go_price' => '定価1合',
        'market_glass_price' => '市場価格グラス',
        'my_glass_price' => 'うちで売れる予想額グラス',
    ] as $key => $label)
        <label>
            {{ $label }}（円）
            <input name="{{ $key }}" value="{{ old($key, $sake->{$key} ?? '') }}" type="number" min="0" max="99999999">
        </label>
    @endforeach
</article>
