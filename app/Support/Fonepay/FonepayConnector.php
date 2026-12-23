<?php

namespace App\Support\Fonepay;

use Throwable;

/**
 * Checks a merchant's Fonepay (FoneBiz) connection when they press "Test & save".
 *
 * This performs a REAL login to the FoneBiz portal with the username and
 * password the merchant entered, and confirms the account has a usable
 * merchant and terminal. It never reports success unless the login worked.
 */
class FonepayConnector
{
    /**
     * @param  array<string,mixed>  $credentials
     * @return array{status:string,note:string,merchant?:array{id:string,name:?string}}
     */
    public function verify(int $businessId, string $channel, array $credentials): array
    {
        $username = trim((string) ($credentials['fonebiz_username'] ?? ''));
        $password = (string) ($credentials['fonebiz_password'] ?? '');
        $merchantId = trim((string) ($credentials['merchant_id'] ?? ''));

        if ($username === '' || $password === '') {
            return ['status' => 'failed', 'note' => 'Enter your FoneBiz username and password.'];
        }

        try {
            $portal = new FonepayPortal($username, $password, $merchantId, self::storageDir($businessId, $channel));

            return $portal->connectionCheck();
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            report($e);

            return ['status' => 'failed', 'note' => 'Could not reach Fonepay. Check that the relay/proxy URL is online and correct.'];
        } catch (Throwable $e) {
            report($e);

            return ['status' => 'failed', 'note' => 'Could not reach Fonepay: '.$e->getMessage()];
        }
    }

    /** Private, per-connection folder for this merchant's token and cookies. */
    public static function storageDir(int $businessId, string $channel): string
    {
        return storage_path("app/private/fonepay/{$businessId}/{$channel}");
    }
}
