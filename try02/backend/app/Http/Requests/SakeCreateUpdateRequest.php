<?php

namespace App\Http\Requests;

use App\Models\Area;
use App\Models\Sake;
use App\Models\Store;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SakeCreateUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $arrival = $this->routeIs('sakes.store');
        $existing = $arrival && is_string($this->input('name'))
            && Sake::withTrashed()->where('name_key', Sake::nameKey($this->input('name')))->exists();
        $locations = implode(',', array_keys(Store::STOCK_LABELS));
        $stockRules = ["array:$locations", "required_array_keys:$locations"];

        return [
            'no' => ['missing'],
            'sakeId' => [$arrival ? 'nullable' : 'exclude', 'integer', 'min:1'],
            'stock' => [$arrival ? 'exclude' : 'sometimes', ...$stockRules],
            'stock.*' => ['required', 'integer', 'min:0'],
            'originalStock' => [$arrival ? 'exclude' : 'required_with:stock', ...$stockRules],
            'originalStock.*' => ['required', 'integer', 'min:0'],
            'qty' => [$arrival ? 'required' : 'exclude', 'integer', 'between:1,999'],
            'day' => [$arrival ? 'required' : 'exclude', 'date_format:Y-m-d'],
            'retail_price' => [$arrival ? 'nullable' : 'exclude', 'integer', 'between:0,99999999'],
            'name' => ['required', 'string', 'max:255', 'regex:/[^\s\p{Z}\x{FEFF}]/u'],
            'ml' => [$arrival ? 'required' : 'exclude', 'integer', 'between:1,99999999'],
            'region' => [(! $existing && ($arrival || $this->route('sake')?->area_name)) ? 'required' : 'nullable', 'string', Rule::in(Area::ALL_AREA)],
            'brew' => [(! $existing && ($arrival || $this->route('sake')?->brewery_name)) ? 'required' : 'nullable', 'string', 'max:255'],
            'taste' => [(! $existing && ($arrival || $this->route('sake')?->menu?->flavor)) ? 'required' : 'nullable', 'string'],
            'memo' => ['nullable', 'string'],
            'glass_price' => ['nullable', 'integer', 'between:0,99999999'],
            'go_price' => ['nullable', 'integer', 'between:0,99999999'],
            'market_glass_price' => ['nullable', 'integer', 'between:0,99999999'],
            'my_glass_price' => ['nullable', 'integer', 'between:0,99999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'stock.*.min' => '在庫本数は0以上で入力してください。',
            'stock.*.integer' => '在庫本数は整数で入力してください。',
            'region.in' => '生産地は都道府県の一覧から選択してください。',
            'qty.between' => '入荷本数は1〜999本で入力してください。',
            'no.missing' => '商品Noは自動採番され、変更できません。',
        ];
    }
}
