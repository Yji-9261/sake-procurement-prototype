<?php

namespace App\Support;

use App\Models\SwArea;
use Illuminate\Validation\Rule;

final class ReceiptEstimates
{
    public static function rules(): array
    {
        return [
            'region' => ['nullable', 'string', Rule::in(SwArea::ALL_AREA)],
            'brew' => ['nullable', 'string', 'max:255'],
            'memo' => ['nullable', 'string', 'max:255'],
            'taste' => ['nullable', 'string', 'max:255'],
            'market_glass_price' => ['nullable', 'integer', 'between:0,99999999'],
            'my_glass_price' => ['nullable', 'integer', 'between:0,99999999'],
        ];
    }
}
