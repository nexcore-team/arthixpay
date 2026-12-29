<?php

namespace App\Support\Fonepay;

use Illuminate\Http\Client\ConnectionException;
use RuntimeException;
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
        } catch (Throwable $e) {
            report($e);

            $cause = $e;
            while ($cause->getPrevious()) {
                $cause = $cause->getPrevious();
            }

            if ($cause instanceof ConnectionException) {
                return ['status' => 'failed', 'note' => (FonepayRelay::enabled() || KiRelay::enabled())
                    ? 'Could not reach the configured Fonepay relay. Check its URL and upstream connection.'
                    : 'Could not reach Fonepay from this hosting server. A Nepal-based relay is required; configure ARTHIXPAY_FONEPAY_RELAY.'];
            }

            return ['status' => 'failed', 'note' => $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Fonepay connection verification failed. Check the server log for the request ID.'];
        }
    }

    /** Private, per-connection folder for this merchant's token and cookies. */
    public static function storageDir(int $businessId, string $channel): string
    {
        return storage_path("app/private/fonepay/{$businessId}/{$channel}");
    }
}
