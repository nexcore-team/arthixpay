<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'business' => ['nullable', 'string', 'max:150'],
            'topic' => ['required', Rule::in(array_keys(config('arthixpay.contact.topics')))],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter your name.',
            'email.required' => 'Enter your email address so we can reply.',
            'email.email' => 'Enter a full email address, like name@example.com.',
            'phone.regex' => 'Use only numbers, spaces, + and - in the phone number.',
            'topic.required' => 'Choose what your message is about.',
            'topic.in' => 'Choose a topic from the list.',
            'message.required' => 'Tell us what you need.',
            'message.min' => 'Add a little more detail, at least 10 characters.',
        ];
    }
}
