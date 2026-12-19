<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceiptOcrRequest extends FormRequest
{
    public function rules(): array
    {
        return ['image' => ['required', 'file', 'max:5120', 'mimetypes:image/jpeg', 'dimensions:min_width=1,min_height=1']];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'レシートを撮影するか画像を選んでください。',
            'image.max' => '画像は5MB以下にしてください。',
            'image.mimetypes' => 'JPEG画像を選んでください。',
            'image.dimensions' => '画像を読み取れません。再撮影してください。',
        ];
    }
}
