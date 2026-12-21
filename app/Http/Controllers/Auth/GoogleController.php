<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/** "Continue with Google": OAuth 2.0 authorization code flow with state and PKCE. */
class GoogleController extends Controller
{
    public static function isConfigured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(Request $request): RedirectResponse
    {
        abort_unless(self::isConfigured(), 404);

        $state = Str::random(40);
        $verifier = Str::random(64);
        $request->session()->put('google_oauth', ['state' => $state, 'verifier' => $verifier]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => route('google.callback'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ]));
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(self::isConfigured(), 404);

        $saved = $request->session()->pull('google_oauth');
        $state = $request->query('state');
        $code = $request->query('code');

        if (! is_array($saved) || ! is_string($state) || ! is_string($code) || ! hash_equals($saved['state'], $state)) {
            return $this->failed('Google sign-in was not completed. Please try again.');
        }

        try {
            $token = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => route('google.callback'),
                'grant_type' => 'authorization_code',
                'code' => $code,
                'code_verifier' => $saved['verifier'],
            ])->throw()->json('access_token');

            $profile = Http::withToken((string) $token)->timeout(10)
                ->get('https://openidconnect.googleapis.com/v1/userinfo')
                ->throw()
                ->json();
        } catch (Throwable $exception) {
            report($exception);

            return $this->failed('We could not reach Google. Please try again, or use another way to sign in.');
        }

        $googleId = $profile['sub'] ?? null;
        $email = mb_strtolower((string) ($profile['email'] ?? ''));

        if (! is_string($googleId) || $googleId === '' || $email === '' || ($profile['email_verified'] ?? false) !== true) {
            return $this->failed('Google has not confirmed the email address of that account.');
        }

        $user = User::query()->where('google_id', $googleId)->first()
            ?? User::query()->createOrFirst(['email' => $email], [
                'name' => Str::limit((string) ($profile['name'] ?? $email), 100, ''),
                'password' => Str::random(64), // not used; the person can set one with "Forgot password?"
                'google_id' => $googleId,
                'email_verified_at' => now(),
            ]);

        if ($user->google_id === null) {
            $user->forceFill(['google_id' => $googleId])->save();
        } elseif ($user->google_id !== $googleId) {
            return $this->failed('That email address is linked to a different Google account.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['login' => $message]);
    }
}
