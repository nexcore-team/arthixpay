<?php

namespace App\Support\Fonepay;

use App\Models\GatewayConnection;

/**
 * Keeps a merchant's Fonepay sign-in (token, merchant ids, cookies) in the database.
 *
 * The portal client works with small files. Servers like Render or Vercel have a
 * disk that is wiped on every restart and is not shared between instances, so without
 * this every QR started with a full FoneBiz login (4 slow calls). Now the files are
 * restored from the database first, and saved back whenever the sign-in changed.
 */
class FonepayState
{
    private const FILES = ['token.json', 'ids.json', 'cookies.txt'];

    /** Put the saved sign-in back on disk if this server does not have a fresher one. */
    public static function restore(GatewayConnection $gateway, string $dir): void
    {
        $state = $gateway->session_state;
        if (! is_array($state) || $state === []) {
            return;
        }
        if (! is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $savedAt = (int) ($state['saved_at'] ?? 0);
        foreach (self::FILES as $name) {
            $path = $dir.'/'.$name;
            if (! empty($state[$name]) && (! is_file($path) || $savedAt > (int) @filemtime($path))) {
                @file_put_contents($path, $state[$name], LOCK_EX);
                @chmod($path, 0600);
            }
        }
    }

    /** Save the sign-in to the database when the token or ids changed (cookies ride along). */
    public static function persist(GatewayConnection $gateway, string $dir): void
    {
        if (! $gateway->exists) {
            return;
        }
        $new = [];
        foreach (self::FILES as $name) {
            $path = $dir.'/'.$name;
            if (is_file($path)) {
                $new[$name] = (string) @file_get_contents($path);
            }
        }
        if (empty($new['token.json'])) {
            return;
        }
        $old = is_array($gateway->session_state) ? $gateway->session_state : [];
        if (($old['token.json'] ?? null) === ($new['token.json'] ?? null)
            && ($old['ids.json'] ?? null) === ($new['ids.json'] ?? null)
            && ($old['cookies.txt'] ?? null) === ($new['cookies.txt'] ?? null)) {
            return;
        }
        $gateway->forceFill(['session_state' => $new + ['saved_at' => time()]])->saveQuietly();
    }

    /** Forget the sign-in (the merchant changed the username or password). */
    public static function forget(GatewayConnection $gateway, string $dir): void
    {
        foreach (self::FILES as $name) {
            @unlink($dir.'/'.$name);
        }
        $gateway->forceFill(['session_state' => null]);
    }
}
