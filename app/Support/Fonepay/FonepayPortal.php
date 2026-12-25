<?php

namespace App\Support\Fonepay;

use DateTime;
use DateTimeZone;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Creates a Fonepay dynamic QR and verifies payments through the FoneBiz
 * corporate portal, using a merchant's FoneBiz username + password.
 *
 * This uses the portal's own internal endpoints, NOT an official Fonepay API.
 * Fonepay can change them at any time, and if the account turns on OTP/2FA the
 * automatic login stops working. The flow and endpoints come from a working
 * reference script; see docs/FONEPAY.md.
 *
 * Credentials and the signed-in token belong to one merchant. The token and
 * cookies are written to a private, per-connection folder, never the web root.
 */
class FonepayPortal
{
    private string $base;
    private string $clientCode = 'CORPORATE_USER';

    private string $username;
    private string $password;
    private ?string $merchantId;
    private string $tokenFile;
    private string $idsFile;
    private string $cookieFile;
    private DateTimeZone $tz;

    /** Merchant name as Fonepay reports it in the account hierarchy, if any. */
    private ?string $merchantName = null;

    /** @var array{merchantId:mixed,subMerchantId:mixed,terminalId:mixed}|null */
    private ?array $ids = null;

    /**
     * @param  string  $storageDir  private, writable folder for this merchant's token + cookies
     */
    public function __construct(string $username, string $password, ?string $merchantId, string $storageDir)
    {
        $this->username = trim($username);
        $this->password = $password; // never trim: a leading/trailing space could be a real character of the password
        $this->merchantId = $merchantId ?: null;
        $this->base = rtrim((string) config('arthixpay.fonepay.portal_base'), '/');
        $this->tz = new DateTimeZone('Asia/Kathmandu');

        if (! is_dir($storageDir)) {
            @mkdir($storageDir, 0700, true);
        }
        $this->tokenFile = $storageDir.'/token.json';
        $this->idsFile = $storageDir.'/ids.json';
        $this->cookieFile = $storageDir.'/cookies.txt';

        if ($this->username === '' || $this->password === '') {
            throw new RuntimeException('FoneBiz username and password are required.');
        }
    }

    /**
     * Create a dynamic QR for an order.
     *
     * @return array{qr:string,order_ref:string,amount:float,websocket_id:?string}
     */
    public function createDynamicQr(float $amount, string $orderRef, ?string $remarks = null): array
    {
        try {
            return $this->requestQr($amount, $orderRef, $remarks);
        } catch (RuntimeException $e) {
            // The saved merchant/terminal ids may be out of date: look them up again and retry once.
            $this->forgetIds();

            return $this->requestQr($amount, $orderRef, $remarks);
        }
    }

    /**
     * Sign in (if needed) and look up the merchant ids ahead of time, so the next
     * QR is a single fast call to Fonepay. Run by the fonepay:warm job.
     */
    public function warm(): void
    {
        $t = is_file($this->tokenFile) ? json_decode((string) file_get_contents($this->tokenFile), true) : null;
        // Renew a sign-in that would expire within 4 minutes, so a customer never waits for a login.
        $this->token(empty($t['token']) || time() >= (($t['expires_at'] ?? 0) - 240));
        $this->ids();
    }

    /** @return array{qr:string,order_ref:string,amount:float,websocket_id:?string} */
    private function requestQr(float $amount, string $orderRef, ?string $remarks): array
    {
        $ids = $this->ids();

        // orderId always carries our reference so the payment can be matched back;
        // remarks is what the customer sees in their bank app (the merchant's own text).
        $res = $this->api('POST',
            "/api/v1/merchant-collection/linked-merchants/{$ids['merchantId']}/qr/dynamic",
            [
                'amount' => $amount,
                'remarks' => $remarks !== null && $remarks !== '' ? $remarks : $orderRef,
                'orderId' => $orderRef,
                'subMerchantId' => $ids['subMerchantId'],
                'terminalId' => $ids['terminalId'],
            ]
        );

        $data = $res['data'] ?? [];
        if (empty($data['qrMessage'])) {
            throw new RuntimeException('QR not returned: '.($res['message'] ?? 'unknown error'));
        }

        return [
            'qr' => $data['qrMessage'],
            'order_ref' => $orderRef,
            'amount' => (float) ($data['amount'] ?? $amount),
            'websocket_id' => $data['websocketId'] ?? null,
        ];
    }

    /**
     * Find a paid transaction that matches this order. Returns the matching
     * transaction row, or null if it has not been paid yet.
     *
     * First looks for our reference in any field of the transaction. If the QR
     * used custom remarks, it then accepts a payment with exactly those remarks
     * and the same amount, as long as that Fonepay transaction has not already
     * settled another order ($usedTxnIds).
     *
     * @param  array<int,string>  $usedTxnIds
     * @return array<string,mixed>|null
     */
    public function verifyPayment(string $orderRef, float $expectedAmount, ?string $fromDate = null, ?string $remarks = null, array $usedTxnIds = []): ?array
    {
        $today = (new DateTime('now', $this->tz))->format('Y-m-d');
        $rows = $this->listTransactions($fromDate ?: $today, $today);

        $paid = fn (array $tx) => strtoupper((string) ($tx['paymentStatus'] ?? '')) === 'SUCCESS'
            && abs((float) ($tx['amount'] ?? 0) - $expectedAmount) < 0.01;

        foreach ($rows as $tx) {
            foreach ($tx as $value) {
                if (is_scalar($value) && (string) $value === $orderRef && $paid($tx)) {
                    return $tx;
                }
            }
        }

        if ($remarks !== null && $remarks !== '' && $remarks !== $orderRef) {
            foreach ($rows as $tx) {
                $texts = [(string) ($tx['remarks'] ?? ''), (string) ($tx['remarks1'] ?? ''), (string) ($tx['remarks2'] ?? '')];
                $id = (string) ($tx['transactionId'] ?? '');
                if (in_array($remarks, $texts, true) && $paid($tx) && $id !== '' && ! in_array($id, $usedTxnIds, true)) {
                    return $tx;
                }
            }
        }

        return null;
    }

    /**
     * All transactions between two dates (Y-m-d), across pages.
     *
     * @return array<int,array<string,mixed>>
     */
    public function listTransactions(string $from, string $to, int $maxPages = 20): array
    {
        $ids = $this->ids();
        $all = [];
        $page = 0;
        do {
            $query = http_build_query([
                'page' => $page,
                'size' => 50,
                'fromTransmissionDateTime' => $from,
                'toTransmissionDateTime' => $to,
            ]);
            $res = $this->api('POST',
                "/api/v1/merchant-collection/collections/transactions/filtered?{$query}",
                ['merchantId' => (int) $ids['merchantId']]
            );
            $data = $res['data'] ?? [];
            $all = array_merge($all, $data['content'] ?? []);
            $pages = (int) ($data['totalPages'] ?? 1);
            $page++;
        } while ($page < $pages && $page < $maxPages);

        return $all;
    }

    /**
     * Log in and confirm the account has a usable merchant + terminal.
     * Used by the "Test & save" check when a merchant connects.
     *
     * @return array{status:string,note:string}
     */
    public function connectionCheck(): array
    {
        try {
            $this->login();
            $ids = $this->ids();

            return [
                'status' => 'verified',
                'note' => 'Signed in to Fonepay and found merchant '.($this->merchantName ? $this->merchantName.' ('.$ids['merchantId'].')' : $ids['merchantId']).'.',
                'merchant' => ['id' => (string) $ids['merchantId'], 'name' => $this->merchantName],
            ];
        } catch (RuntimeException $e) {
            return ['status' => 'failed', 'note' => $e->getMessage()];
        }
    }

    /* ----------------------------------------------------------------- */
    /*  Login + token                                                     */
    /* ----------------------------------------------------------------- */

    private function login(): string
    {
        $lookup = $this->http('POST', '/auth/authentication/email-lookup', [
            'emailOrUsername' => $this->username,
            'clientCode' => $this->clientCode,
        ]);
        $this->requireAuthResponse($lookup, 'username lookup');
        // FoneBiz has returned this list at both the root and under "data" across
        // portal versions, so check both. Log structure only, never the lookup response's values.
        $lookupBody = $lookup['body'];
        $corporateOptions = $lookupBody['corporateOptions'] ?? null;
        if (! is_array($corporateOptions) || $corporateOptions === []) {
            $corporateOptions = is_array($lookupBody['data'] ?? null)
                ? ($lookupBody['data']['corporateOptions'] ?? []) : [];
        }
        if (! is_array($corporateOptions)) {
            $corporateOptions = [];
        }
        $corpCode = null;
        foreach ($corporateOptions as $option) {
            if (is_array($option) && is_string($option['corporateCode'] ?? null) && $option['corporateCode'] !== '') {
                $corpCode = $option['corporateCode'];
                break;
            }
        }

        if (! $corpCode) {
            Log::channel('fonepay')->warning('Fonepay username lookup returned no corporate option', [
                'http_status' => $lookup['status'],
                'response_keys' => array_keys($lookupBody),
                'data_keys' => is_array($lookupBody['data'] ?? null) ? array_keys($lookupBody['data']) : [],
            ]);
            throw new RuntimeException('FoneBiz did not return a corporate account for this username. Check your corporate username and account access with Fonepay.');
        }

        $login = $this->http('POST', '/auth/authentication/corporate-login', [
            'emailOrUsername' => $this->username,
            'password' => $this->password,
            'clientCode' => $this->clientCode,
            'corporateCode' => $corpCode,
        ]);
        $this->requireAuthResponse($login, 'corporate login');
        $b = $login['body'];

        if (! empty($b['requires2FA']) || (! empty($b['otpEnabled']) && empty($b['accessToken']))) {
            throw new RuntimeException('This account uses OTP/2FA, so automatic login is not possible.');
        }
        if (empty($b['accessToken'])) {
            throw new RuntimeException('Login failed. Check the username and password.');
        }

        // The portal calls this right after login; do the same so later calls work.
        $detail = $this->http('POST', '/api/user/corporate-user-detail', [], $b['accessToken']);
        $this->requireAuthResponse($detail, 'corporate account check');

        $this->saveToken($b['accessToken'], $b['expireTime'] ?? null);

        return $b['accessToken'];
    }

    /** Distinguish provider outages and access restrictions from missing accounts. */
    private function requireAuthResponse(array $response, string $step): void
    {
        $status = $response['status'];
        if ($status === 522 || $status === 524) {
            throw new RuntimeException('The Fonepay connection timed out during '.$step.'. Please retry later.');
        }
        if ($status === 429) {
            throw new RuntimeException('FoneBiz is rate limiting requests. Wait a few minutes before retrying.');
        }
        if ($status >= 500) {
            throw new RuntimeException('FoneBiz is temporarily unavailable during '.$step.'. Please retry later.');
        }
        if ($status === 401 || $status === 403) {
            throw new RuntimeException('FoneBiz denied the '.$step.' request. Check account access or contact Fonepay.');
        }
        if ($status < 200 || $status >= 300 || ($response['body']['isSuccess'] ?? true) === false) {
            throw new RuntimeException('FoneBiz rejected the '.$step.' request. Check your corporate account details or contact Fonepay.');
        }
        if ($response['body'] === []) {
            throw new RuntimeException('FoneBiz returned an unexpected response during '.$step.'. Please contact support.');
        }
    }

    private function token(bool $forceNew = false): string
    {
        if (! $forceNew && is_file($this->tokenFile)) {
            $t = json_decode((string) file_get_contents($this->tokenFile), true);
            if (! empty($t['token']) && time() < ($t['expires_at'] ?? 0) - 60) {
                return $t['token'];
            }
        }

        return $this->login();
    }

    private function saveToken(string $token, mixed $expireTime): void
    {
        $now = time();
        $e = is_numeric($expireTime) ? (float) $expireTime : 0;
        if ($e > 1e12) {
            $expiresAt = (int) ($e / 1000);           // epoch ms
        } elseif ($e > 1e9) {
            $expiresAt = (int) $e;                     // epoch s
        } elseif ($e > 100000) {
            $expiresAt = $now + (int) ($e / 1000);     // duration ms
        } elseif ($e > 0) {
            $expiresAt = $now + (int) $e;              // duration s
        } else {
            $expiresAt = $now + 600;                   // fallback 10 min
        }

        file_put_contents($this->tokenFile, json_encode(['token' => $token, 'expires_at' => $expiresAt]), LOCK_EX);
        @chmod($this->tokenFile, 0600);
    }

    /* ----------------------------------------------------------------- */
    /*  Merchant / sub-merchant / terminal                                */
    /* ----------------------------------------------------------------- */

    /** @return array{merchantId:mixed,subMerchantId:mixed,terminalId:mixed} */
    private function ids(): array
    {
        if ($this->ids) {
            return $this->ids;
        }
        // Saved from an earlier request: skip the hierarchy call (good for 12 hours).
        if (is_file($this->idsFile)) {
            $saved = json_decode((string) file_get_contents($this->idsFile), true);
            if (! empty($saved['merchantId']) && ($saved['saved_at'] ?? 0) > time() - 43200
                && (! $this->merchantId || (string) $saved['merchantId'] === (string) $this->merchantId)) {
                $this->merchantName = $saved['merchantName'] ?? null;

                return $this->ids = ['merchantId' => $saved['merchantId'], 'subMerchantId' => $saved['subMerchantId'], 'terminalId' => $saved['terminalId']];
            }
        }

        $res = $this->api('GET', '/api/v1/merchant-collection/collections/transactions/my-hierarchy');
        $merchants = $res['data']['merchants'] ?? [];
        $m = null;
        foreach ($merchants as $row) {
            if (! $this->merchantId || (string) $row['linkedMerchantId'] === (string) $this->merchantId) {
                $m = $row;
                break;
            }
        }
        if (! $m) {
            throw new RuntimeException('That merchant ID was not found on this FoneBiz account.');
        }

        $subs = $m['hierarchy']['subMerchants'] ?? [];
        $sub = $this->pickDefault($subs);
        foreach (['merchantName', 'linkedMerchantName', 'name', 'businessName', 'displayName'] as $key) {
            foreach ([$m, $sub ?? []] as $row) {
                if (! $this->merchantName && is_string($row[$key] ?? null) && trim($row[$key]) !== '') {
                    $this->merchantName = trim($row[$key]);
                }
            }
        }
        $term = $this->pickDefault($sub['terminals'] ?? []);
        if (! $sub || ! $term) {
            throw new RuntimeException('No sub-merchant or terminal found on this account.');
        }

        $this->ids = [
            'merchantId' => $m['linkedMerchantId'],
            'subMerchantId' => $sub['id'],
            'terminalId' => $term['id'],
        ];
        @file_put_contents($this->idsFile, json_encode($this->ids + ['merchantName' => $this->merchantName, 'saved_at' => time()]), LOCK_EX);
        @chmod($this->idsFile, 0600);

        return $this->ids;
    }

    private function forgetIds(): void
    {
        $this->ids = null;
        @unlink($this->idsFile);
    }

    /**
     * Read the merchant name (tag 59) and city (tag 60) from an EMV QR string.
     *
     * @return array{name:?string,city:?string}
     */
    public static function emvMerchant(string $qr): array
    {
        $out = ['name' => null, 'city' => null];
        $i = 0;
        $n = strlen($qr);
        while ($i + 4 <= $n) {
            $tag = substr($qr, $i, 2);
            $len = substr($qr, $i + 2, 2);
            if (! ctype_digit($tag) || ! ctype_digit($len)) {
                break;
            }
            $value = substr($qr, $i + 4, (int) $len);
            if ($tag === '59') {
                $out['name'] = trim($value) ?: null;
            } elseif ($tag === '60') {
                $out['city'] = trim($value) ?: null;
            }
            $i += 4 + (int) $len;
        }

        return $out;
    }

    /**
     * @param  array<int,array<string,mixed>>  $items
     * @return array<string,mixed>|null
     */
    private function pickDefault(array $items): ?array
    {
        foreach ($items as $i) {
            if (! empty($i['isDefault'])) {
                return $i;
            }
        }

        return $items[0] ?? null;
    }

    /* ----------------------------------------------------------------- */
    /*  HTTP                                                              */
    /* ----------------------------------------------------------------- */

    /**
     * Authenticated call; re-logs in once on 401/403.
     *
     * @param  array<string,mixed>|null  $body
     * @return array<string,mixed>
     */
    private function api(string $method, string $path, ?array $body = null): array
    {
        $r = $this->http($method, $path, $body, $this->token());
        if (in_array($r['status'], [401, 403], true)) {
            $r = $this->http($method, $path, $body, $this->token(true));
        }
        if ($r['status'] >= 400) {
            throw new RuntimeException("Fonepay request failed (HTTP {$r['status']}).");
        }
        if (isset($r['body']['isSuccess']) && $r['body']['isSuccess'] === false) {
            throw new RuntimeException('Fonepay error: '.($r['body']['message'] ?? 'unknown'));
        }

        return $r['body'];
    }

    /**
     * @param  array<string,mixed>|null  $body
     * @return array{status:int,body:array<string,mixed>,raw:string}
     */
    private function http(string $method, string $path, ?array $body = null, ?string $token = null): array
    {
        $headers = [
            'Accept' => 'application/json, text/plain, */*',
            'Origin' => 'https://fonebiz.fonepay.com',
            'Referer' => 'https://fonebiz.fonepay.com/',
        ];
        if ($token) {
            // Login returns "BEARER <jwt>"; the portal sends "Bearer <jwt>".
            $raw = preg_replace('/^bearer\s+/i', '', $token);
            $headers['Authorization'] = 'Bearer '.$raw;
        }

        // Present only when ARTHIXPAY_FONEPAY_PORTAL_BASE points at the Cloudflare relay
        // (cloudflare-worker/); the relay checks it before forwarding anything to Fonepay.
        $relaySecret = (string) config('arthixpay.fonepay.relay_secret', '');
        if ($relaySecret !== '' && parse_url($this->base, PHP_URL_HOST) !== 'corporate-kong.fonepay.com') {
            $headers['X-ArthixPay-Relay-Secret'] = $relaySecret;
        }

        $request = Http::withHeaders($headers)
            ->withOptions([
                'cookies' => new \GuzzleHttp\Cookie\FileCookieJar($this->cookieFile, true),
            ])
            ->connectTimeout(5)
            ->timeout((int) config('arthixpay.fonepay.timeout', 20))
            ->retry(2, 200, fn ($e) => $e instanceof \Illuminate\Http\Client\ConnectionException, throw: false)
            ->withUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36');

        try {
            $response = $body !== null
                ? $request->send($method, $this->base.$path, ['json' => $body])
                : $request->send($method, $this->base.$path);
        } catch (\Throwable $e) {
            // Endpoint + exception class only: never the request body, credentials,
            // cookies or exception message, any of which could carry sensitive data.
            $diagnostic = [
                'event' => 'fonepay_http_connection_failed',
                'method' => strtoupper($method),
                'endpoint' => parse_url($this->base, PHP_URL_HOST).$path,
                'exception_type' => get_class($e),
            ];
            // Guzzle's handler context can contain request headers and URLs.
            // Extract only the numeric cURL error code for safe network diagnosis.
            for ($cause = $e; $cause !== null; $cause = $cause->getPrevious()) {
                if ($cause instanceof \GuzzleHttp\Exception\ConnectException) {
                    $errno = $cause->getHandlerContext()['errno'] ?? null;
                    if (is_int($errno)) {
                        $diagnostic['curl_errno'] = $errno;
                    }
                    break;
                }
            }
            Log::channel('fonepay')->warning('Fonepay HTTP request could not be completed', $diagnostic);
            throw $e;
        }

        if ($response->failed()) {
            Log::channel('fonepay')->warning('Fonepay returned an HTTP error', [
                'event' => 'fonepay_http_error',
                'method' => strtoupper($method),
                'endpoint' => parse_url($this->base, PHP_URL_HOST).$path,
                'http_status' => $response->status(),
            ]);
        }

        return [
            'status' => $response->status(),
            'body' => is_array($response->json()) ? $response->json() : [],
            'raw' => substr($response->body(), 0, 500),
        ];
    }
}
