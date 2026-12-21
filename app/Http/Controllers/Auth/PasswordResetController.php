<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EmailRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(EmailRequest $request): RedirectResponse
    {
        try {
            Password::sendResetLink($request->validated());
        } catch (Throwable $exception) {
            // Logged, not shown: an error only for known addresses would reveal who has an account.
            report($exception);
        }

        return back()->with('status', 'If there is an account for that address, we have sent a link to set a new password. The link works for 60 minutes.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->string('email'),
        ]);
    }

    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        $result = Password::reset($request->validated(), function (User $user, string $password): void {
            // Changing the password also signs out every other browser (see "auth.session" in routes/web.php).
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($result !== Password::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['reset' => 'This link has expired or does not match the email address. Ask for a new link.']);
        }

        return redirect()->route('login')->with('status', 'Your password is changed. Sign in with the new one.');
    }
}
