<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Rules\Password;

class RegisterRequest extends EmailRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'name' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:72', Password::min(8)->letters()->numbers()],
        ];
    }
}
