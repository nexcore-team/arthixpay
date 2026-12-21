<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Support\EmailCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register');
    }

    /**
     * Nothing is saved to the users table yet. The details wait in the session
     * until the person enters the code sent to their email address.
     */
    public function store(RegisterRequest $request, EmailCodes $codes): RedirectResponse
    {
        $details = $request->validated();

        $codes->send($details['email'], 'register');

        $request->session()->put('registration', [
            'name' => $details['name'],
            'email' => $details['email'],
            'password' => Hash::make($details['password']),
        ]);

        return redirect()->route('login.code');
    }
}
