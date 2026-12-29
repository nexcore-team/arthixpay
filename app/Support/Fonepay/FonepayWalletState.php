<?php

namespace App\Support\Fonepay;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Stores the central wallet FoneBiz session encrypted in Neon.
 * Vercel instances have ephemeral local files, so tokens/IDs must survive
 * cold starts and instance changes without ever reaching the browser.
 */
class FonepayWalletState
{
    private const SETTING = 'wallet_fonepay_session_state';
    private const FILES = ['token.json', 'ids.json', 'cookies.txt'];

    public static function restore(string $dir): void
    {
        $stored = DB::table('platform_settings')->where('key', self::SETTING)->value('value');
        if ($stored === null) {
            return;
        }

        try {
            $encrypted = json_decode((string) $stored, true, 512, JSON_THROW_ON_ERROR);
            $state = json_decode(Crypt::decryptString((string) $encrypted), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            report($e);
            return;
        }

        if (! is_array($state) || ! is_dir($dir) && ! @mkdir($dir, 0700, true) && ! is_dir($dir)) {
            return;
        }

        $savedAt = (int) ($state['saved_at'] ?? 0);
        foreach (self::FILES as $name) {
            $path = $dir.'/'.$name;
            if (isset($state[$name]) && is_string($state[$name])
                && (! is_file($path) || $savedAt >= (int) @filemtime($path))) {
                @file_put_contents($path, $state[$name], LOCK_EX);
                @chmod($path, 0600);
            }
        }
    }

    public static function persist(string $dir): void
    {
        $state = [];
        foreach (self::FILES as $name) {
            $path = $dir.'/'.$name;
            if (is_file($path)) {
                $state[$name] = (string) @file_get_contents($path);
            }
        }

        // No authenticated token means there is no session worth persisting.
        if (empty($state['token.json'])) {
            return;
        }

        $oldStored = DB::table('platform_settings')->where('key', self::SETTING)->value('value');
        if ($oldStored !== null) {
            try {
                $oldEncrypted = json_decode((string) $oldStored, true, 512, JSON_THROW_ON_ERROR);
                $old = json_decode(Crypt::decryptString((string) $oldEncrypted), true, 512, JSON_THROW_ON_ERROR);
                $same = true;
                foreach (self::FILES as $name) {
                    if (($old[$name] ?? null) !== ($state[$name] ?? null)) {
                        $same = false;
                        break;
                    }
                }
                if ($same) {
                    return;
                }
            } catch (Throwable $e) {
                // Replace an unreadable/old session with a fresh encrypted copy.
                report($e);
            }
        }

        $state['saved_at'] = time();
        $encrypted = Crypt::encryptString(json_encode($state, JSON_THROW_ON_ERROR));
        DB::table('platform_settings')->updateOrInsert(
            ['key' => self::SETTING],
            ['value' => json_encode($encrypted, JSON_THROW_ON_ERROR), 'updated_at' => now(), 'created_at' => now()],
        );
    }

    public static function isReady(string $dir): bool
    {
        $token = is_file($dir.'/token.json') ? json_decode((string) @file_get_contents($dir.'/token.json'), true) : null;
        $ids = is_file($dir.'/ids.json') ? json_decode((string) @file_get_contents($dir.'/ids.json'), true) : null;

        return is_array($token)
            && ! empty($token['token'])
            && (int) ($token['expires_at'] ?? 0) > time() + 30
            && is_array($ids)
            && ! empty($ids['merchantId'])
            && ! empty($ids['subMerchantId'])
            && ! empty($ids['terminalId']);
    }

    public static function forget(string $dir): void
    {
        foreach (self::FILES as $name) {
            @unlink($dir.'/'.$name);
        }
        DB::table('platform_settings')->where('key', self::SETTING)->delete();
    }
}
