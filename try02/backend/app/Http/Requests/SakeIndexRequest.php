<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SakeIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'location' => ['sometimes', 'integer'],
            'number' => ['sometimes', 'string', 'in:asc,desc'],
            'name' => ['sometimes', 'string', 'in:asc,desc'],
            'area' => ['sometimes', 'string', 'in:asc,desc'],
            'stock' => ['sometimes', 'string', 'in:asc,desc'],
            'purchaseDate' => ['sometimes', 'string', 'in:asc,desc'],
            'retailPrice' => ['sometimes', 'string', 'in:asc,desc'],
        ];
    }
}
