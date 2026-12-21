<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EmailRequest;
use App\Models\User;
use App\Support\EmailCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EmailCodeController extends Controller
{
    public function __construct(private EmailCodes $codes)
    {
    }

    /** Sends the first code from the "Email code" tab. */
    public function send(EmailRequest $request): RedirectResponse
    {
        $request->session()->forget('registration');
        $this->codes->send($request->validated('email'), 'login');

        return redirect()->route('login.code');
    }

    public function resend(): RedirectResponse
    {
        $pending = $this->codes->pending();

        if ($pending === null) {
            return redirect()->route('login', ['method' => 'code']);
        }

        $this->codes->send($pending['email'], $pending['purpose']);

        return redirect()->route('login.code')->with('status', 'We sent a new code. Use the latest one.');
    }

    public function show(): View|RedirectResponse
    {
        $pending = $this->codes->pending();

        if ($pending === null) {
            return redirect()->route('login', ['method' => 'code']);
        }

        return view('auth.code', [
            'email' => $pending['email'],
            'purpose' => $pending['purpose'],
            'wait' => max(0, $pending['resend_at'] - now()->getTimestamp()),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(
            ['code' => ['required', 'digits:6']],
            ['code.required' => 'Enter the code from the email.', 'code.digits' => 'Enter all 6 digits of the code.'],
        );

        $email = $this->codes->verify($request->string('code')->toString());
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $details = $request->session()->get('registration');

            if (($details['email'] ?? null) !== $email) {
                return redirect()->route('register')->withErrors(['send' => 'Please fill in your details again.']);
            }

            $user = User::query()->createOrFirst(['email' => $email], [
                'name' => $details['name'],
                'password' => $details['password'],
                'email_verified_at' => now(),
            ]);
        }

        $this->codes->forget();
        $request->session()->forget('registration');

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
