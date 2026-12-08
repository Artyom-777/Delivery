<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRestaurantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'description' => 'nullable|string',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:255',
            'opening_time' => 'required|date_format:H:i',
            'closing_time' => 'required|date_format:H:i',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Restaurant name is required.',
            'image.required' => 'Restaurant image is required.',
            'image.image' => 'Please upload a valid image.',
            'phone.max' => 'Phone number is too long.',
            'opening_time.required' => 'Opening time is required.',
            'closing_time.required' => 'Closing time is required.',
            'latitude.required' => 'Please select restaurant location on the map.',
            'longitude.required' => 'Please select restaurant location on the map.',
        ];
    }
}
