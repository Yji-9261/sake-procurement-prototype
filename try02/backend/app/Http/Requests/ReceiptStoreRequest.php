<?php

namespace App\Http\Requests;

use App\Support\ReceiptEstimates;
use Illuminate\Foundation\Http\FormRequest;

class ReceiptStoreRequest extends FormRequest
{
    public function rules(): array
    {
        $estimates = [];
        foreach (ReceiptEstimates::rules() as $key => $rules) {
            $estimates['items.*.'.$key] = $rules;
        }

        return [
            ...$estimates,
            'id' => ['required', 'uuid'],
            'purchaseDate' => ['required', 'date_format:Y-m-d'],
            'storeName' => ['nullable', 'string', 'max:255'],
            'invoiceNumber' => ['nullable', 'string', 'max:255'],
            'paymentMethod' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'totalAmount' => ['nullable', 'integer', 'min:0'],
            'items' => ['required', 'array', 'list', 'max:999'],
            'items.*' => ['array:sakeId,name,capacity,quantity,unitPrice,lineTotal,'.implode(',', array_keys(ReceiptEstimates::rules()))],
            'items.*.sakeId' => ['nullable', 'integer', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:255', 'regex:/[^\s\p{Z}\x{FEFF}]/u'],
            'items.*.capacity' => ['required', 'integer', 'between:1,99999999'],
            'items.*.quantity' => ['required', 'integer', 'between:1,999'],
            'items.*.unitPrice' => ['nullable', 'integer', 'between:0,99999999'],
            'items.*.lineTotal' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
