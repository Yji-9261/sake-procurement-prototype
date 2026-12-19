<?php

namespace App\Http\Requests;

use App\Models\Area;
use App\Models\Store;
use Illuminate\Contracts\Validation\ValidationRule;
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

    protected function prepareForValidation(): void
    {
        // 商品Noの先頭のゼロを除いてから整数として検証する。
        if (is_string($this->no) && preg_match('/^[0-9]{1,3}$/D', $this->no)) {
            $this->merge(['no' => (int) $this->no]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $arrival = $this->routeIs('sakes.store');
        $locations = implode(',', array_keys(Store::STOCK_LABELS));
        $stockRules = ["array:$locations", "required_array_keys:$locations"];

        return [
            'no' => $arrival ? ['nullable', 'integer', 'between:1,999'] : [
                'required', 'integer', 'between:1,999',
            ],
            'stock' => [$arrival ? 'exclude' : 'sometimes', ...$stockRules],
            'stock.*' => ['required', 'integer', 'min:0'],
            'originalStock' => [$arrival ? 'exclude' : 'required_with:stock', ...$stockRules],
            'originalStock.*' => ['required', 'integer', 'min:0'],
            'qty' => [$arrival ? 'required' : 'exclude', 'integer', 'between:1,999'],
            'day' => [$arrival ? 'required' : 'exclude', 'date_format:Y-m-d'],
            'price' => [$arrival ? 'required' : 'exclude', 'integer', 'between:0,99999999'],
            'name' => ['required', 'string', 'max:255'],
            'ml' => ['required', 'integer', 'between:1,99999999'],
            'region' => [($arrival || $this->route('sake')?->area_name) ? 'required' : 'nullable', 'string', Rule::in(Area::ALL_AREA)],
            'brew' => [($arrival || $this->route('sake')?->brewery_name) ? 'required' : 'nullable', 'string', 'max:255'],
            'taste' => [($arrival || $this->route('sake')?->flavor) ? 'required' : 'nullable', 'string'],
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
            'no.unique' => 'この商品Noは別の商品で使用されています。',
            'no.between' => '商品Noは001〜999で入力してください。',
        ];
    }
}
