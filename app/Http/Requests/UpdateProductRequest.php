<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => 'required|string',
            'desc'     => 'nullable|string',
            'price'    => 'required|numeric',
            'quantity' => 'required|integer|min:0',
            'category' => 'required|in:hot,cold,special',
            'img'      => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ];
    }
}
