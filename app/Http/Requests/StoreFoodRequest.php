<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFoodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['nullable', 'string'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'discount_price' => ['nullable', 'numeric', 'min:0.01', 'lt:price'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Food name is required.',
            'category_id.required' => 'Please select a category.',
            'category_id.exists' => 'Selected category does not exist.',
            'image.required' => 'Food image is required.',
            'image.image' => 'Please upload a valid image.',
            'image.max' => 'Image size must not exceed 2MB.',
            'price.required' => 'Food price is required.',
            'price.min' => 'Food price must be greater than zero.',
            'discount_price.lt' => 'Discount price must be lower than regular price.',
        ];
    }
}