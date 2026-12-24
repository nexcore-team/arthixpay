<?php

namespace App\Support\Fonepay;

use Illuminate\Support\Facades\Log;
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
            // Do not log the exception message or request context: either could contain
            // provider-supplied data. The portal logs the safe endpoint/status details.
            $diagnostic = [
                'event' => 'fonepay_verification_aborted',
                'exception_type' => get_class($e),
            ];
            Log::warning('Fonepay verification aborted before a provider response', $diagnostic);
            error_log('ARTHIXPAY_FONEPAY '.json_encode($diagnostic, JSON_UNESCAPED_SLASHES));

            return ['status' => 'failed', 'note' => 'Could not reach Fonepay. Please try again.'];
        }
    }

    /** Private, per-connection folder for this merchant's token and cookies. */
    public static function storageDir(int $businessId, string $channel): string
    {
        return storage_path("app/private/fonepay/{$businessId}/{$channel}");
    }
}
