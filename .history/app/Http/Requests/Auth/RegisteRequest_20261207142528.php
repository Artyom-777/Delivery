
<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:100',
            ],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(6),
            ],

            'role' => [
                'required',
                'in:customer,courier',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Անունը պարտադիր է։',
            'name.min' => 'Անունը պետք է ունենա առնվազն 2 նիշ։',

            'email.required' => 'Email-ը պարտադիր է։',
            'email.email' => 'Մուտքագրեք ճիշտ Email հասցե։',
            'email.unique' => 'Այս Email-ով օգտատեր արդեն գրանցված է։',

            'password.required' => 'Գաղտնաբառը պարտադիր է։',
            'password.confirmed' => 'Գաղտնաբառերը չեն համընկնում։',

            'role.required' => 'Ընտրեք հաշվի տեսակը։',
            'role.in' => 'Ընտրված հաշվի տեսակը թույլատրված չէ։',
        ];
    }
}
