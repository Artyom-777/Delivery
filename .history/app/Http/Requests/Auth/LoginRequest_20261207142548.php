<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
            ],

            'password' => [
                'required',
                'string',
                'min:6',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email-ը պարտադիր է։',
            'email.email' => 'Մուտքագրեք ճիշտ Email հասցե։',
            'password.required' => 'Գաղտնաբառը պարտադիր է։',
            'password.min' => 'Գաղտնաբառը պետք է ունենա առնվազն 6 նիշ։',
        ];
    }
}
