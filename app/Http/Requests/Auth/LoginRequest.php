<?php

namespace App\Http\Requests\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginRequest extends EmailRequest
{
    private const MAX_TRIES = 5;

    public function rules(): array
    {
        return [...parent::rules(), 'password' => ['required', 'string', 'max:200']];
    }

    /** Signs the person in or stops with one message that does not say which part was wrong. */
    public function authenticate(): void
    {
        $key = 'login:'.sha1($this->validated('email').'|'.$this->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_TRIES)) {
            throw ValidationException::withMessages([
                'login' => 'Too many tries. Wait '.RateLimiter::availableIn($key).' seconds, then try again.',
            ]);
        }

        if (! Auth::attempt($this->validated())) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'login' => 'The email or password is not correct.',
            ]);
        }

        RateLimiter::clear($key);
    }
}
