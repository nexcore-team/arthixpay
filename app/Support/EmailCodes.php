<?php

namespace App\Support;

use App\Mail\NoAccountFound;
use App\Mail\SignInCode;
use App\Models\EmailCode;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Six-digit codes sent by email, used to sign in and to finish registration.
 *
 * A code works once, for 10 minutes, for 5 tries, and only in the browser
 * session that asked for it. The database stores a keyed hash, not the code.
 */
class EmailCodes
{
    public const MINUTES = 10;

    public const MAX_TRIES = 5;

    public const RESEND_SECONDS = 60;

    public const MAX_PER_HOUR = 6;

    private const SESSION_KEY = 'email_code';

    public function __construct(private Session $session)
    {
    }

    /** @param 'login'|'register' $purpose */
    public function send(string $email, string $purpose): void
    {
        $cooldown = 'email-code-wait:'.sha1($email);
        $hourly = 'email-code-hour:'.sha1($email);

        foreach ([[$cooldown, 1], [$hourly, self::MAX_PER_HOUR]] as [$key, $limit]) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                throw ValidationException::withMessages([
                    'send' => 'Please wait '.$this->readable(RateLimiter::availableIn($key)).' before you ask for another code.',
                ]);
            }
        }

        RateLimiter::hit($cooldown, self::RESEND_SECONDS);
        RateLimiter::hit($hourly, 3600);

        // An unknown address gets an email too, but no code. The website answers
        // the same way in both cases, so it does not reveal who has an account.
        $hasCode = $purpose === 'register' || User::query()->where('email', $email)->exists();
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailCode::query()->where('expires_at', '<', now())->delete();

        $record = EmailCode::query()->create([
            'email' => $email,
            'code_hash' => $this->hash($hasCode ? $code : Str::random(40)),
            'expires_at' => now()->addMinutes(self::MINUTES),
        ]);

        try {
            Mail::to($email)->send($hasCode ? new SignInCode($code) : new NoAccountFound);
        } catch (Throwable $exception) {
            report($exception);
            $record->delete();
            RateLimiter::clear($cooldown);

            throw ValidationException::withMessages([
                'send' => 'We could not send the email. Check the address and try again.',
            ]);
        }

        $this->session->put(self::SESSION_KEY, [
            'id' => $record->id,
            'email' => $email,
            'purpose' => $purpose,
            'resend_at' => now()->addSeconds(self::RESEND_SECONDS)->getTimestamp(),
        ]);
    }

    /** @return array{id: int, email: string, purpose: 'login'|'register', resend_at: int}|null */
    public function pending(): ?array
    {
        return $this->session->get(self::SESSION_KEY);
    }

    /** Checks the code and returns the email address it belongs to. */
    public function verify(string $code): string
    {
        $pending = $this->pending();

        // Count the try first, in one query, so parallel requests cannot get extra tries.
        $counted = $pending === null ? 0 : EmailCode::query()
            ->whereKey($pending['id'])
            ->where('expires_at', '>', now())
            ->where('attempts', '<', self::MAX_TRIES)
            ->increment('attempts');

        $record = $counted === 1 ? EmailCode::query()->find($pending['id']) : null;

        if ($record === null) {
            throw ValidationException::withMessages([
                'code' => 'This code can no longer be used. Ask for a new one.',
            ]);
        }

        if (! hash_equals($record->code_hash, $this->hash($code))) {
            throw ValidationException::withMessages([
                'code' => 'That code is not correct. Check the latest email and try again.',
            ]);
        }

        // Only the request that deletes the row may use the code.
        if (EmailCode::query()->whereKey($record->id)->delete() !== 1) {
            throw ValidationException::withMessages([
                'code' => 'This code has already been used. Ask for a new one.',
            ]);
        }

        return $record->email;
    }

    public function forget(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    private function readable(int $seconds): string
    {
        if ($seconds <= 90) {
            return max($seconds, 1).' seconds';
        }

        return ceil($seconds / 60).' minutes';
    }
}
