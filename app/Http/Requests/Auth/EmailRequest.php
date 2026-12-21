<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/** Shared by every account form: cleans the email address and explains mistakes in plain words. */
class EmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        $this->merge(['email' => is_string($email) ? mb_strtolower(trim($email)) : null]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['email' => ['required', 'email', 'max:150']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter your business name.',
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a full email address, like name@example.com.',
            'password.required' => 'Enter your password.',
        ];
    }
}
