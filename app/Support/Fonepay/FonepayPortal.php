<?php

namespace App\Support\Fonepay;

use DateTime;
use DateTimeZone;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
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
        $this->username = $username;
        $this->password = $password;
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
            // Only refresh when Fonepay explicitly reports stale merchant/terminal
            // identifiers. Never retry timeouts or ambiguous QR-creation failures.
            $reason = strtolower($e->getMessage());
            $staleHierarchy = str_contains($reason, 'merchant')
                || str_contains($reason, 'sub-merchant')
                || str_contains($reason, 'terminal');

            if (! $staleHierarchy) {
                throw $e;
            }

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
    public function verifyPayment(string $orderRef, float $expectedAmount, ?string $fromDate = null, ?string $remarks = null, array $usedTxnIds = [], bool $exactOnly = false): ?array
    {
        $today = (new DateTime('now', $this->tz))->format('Y-m-d');
        $ids = $this->ids();

        // paymentStatus is the customer payment result. settlementStatus may
        // remain PENDING after a successful payment and does not mean unpaid.
        $paid = static function (array $tx) use ($expectedAmount): bool {
            $status = strtoupper(trim((string) ($tx['paymentStatus'] ?? '')));
            $successful = in_array($status, ['SUCCESS', 'SUCCESSFUL', 'PAID', 'COMPLETED'], true);

            return $successful && abs((float) ($tx['amount'] ?? $tx['originalAmount'] ?? 0) - $expectedAmount) < 0.01;
        };

        $referenceFields = ['orderId', 'order_id', 'clientOrderId', 'client_order_id', 'reference', 'remarks', 'remarks1', 'remarks2'];
        $rowsForRemarksFallback = [];
        $pages = 20;

        // Process pages as they arrive. Most payments are on the newest page;
        // return immediately on an exact, amount-matched order reference instead
        // of fetching up to 19 additional pages first.
        for ($page = 0; $page < $pages && $page < 20; $page++) {
            $query = http_build_query([
                'page' => $page,
                'size' => 50,
                'fromTransmissionDateTime' => $fromDate ?: $today,
                'toTransmissionDateTime' => $today,
            ]);
            $res = $this->api('POST',
                "/api/v1/merchant-collection/collections/transactions/filtered?{$query}",
                ['merchantId' => (int) $ids['merchantId']]
            );
            $data = $res['data'] ?? [];
            $pageRows = is_array($data['content'] ?? null) ? $data['content'] : [];

            foreach ($pageRows as $tx) {
                foreach ($referenceFields as $field) {
                    if (isset($tx[$field]) && is_scalar($tx[$field])
                        && (string) $tx[$field] === $orderRef && $paid($tx)) {
                        return $tx;
                    }
                }
            }

            // Wallet top-ups use a unique APXW reference and do not need
            // fuzzy remarks matching. One newest-page lookup is enough.
            if ($exactOnly) {
                return null;
            }

            $rowsForRemarksFallback = array_merge($rowsForRemarksFallback, $pageRows);
            $pages = max(1, (int) ($data['totalPages'] ?? 1));
        }

        // Custom remarks are not guaranteed unique. Only use this fallback after
        // checking all pages, and only when exactly one unused transaction matches.
        if ($remarks !== null && $remarks !== '' && $remarks !== $orderRef) {
            $candidates = [];
            foreach ($rowsForRemarksFallback as $tx) {
                $texts = [(string) ($tx['remarks'] ?? ''), (string) ($tx['remarks1'] ?? ''), (string) ($tx['remarks2'] ?? '')];
                $id = (string) ($tx['transactionId'] ?? '');
                if (in_array($remarks, $texts, true) && $paid($tx) && $id !== '' && ! in_array($id, $usedTxnIds, true)) {
                    $candidates[$id] = $tx;
                }
            }
            if (count($candidates) === 1) {
                return array_values($candidates)[0];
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

        if ($lookup['status'] >= 400) {
            throw new RuntimeException("FoneBiz username lookup failed (HTTP {$lookup['status']}).");
        }

        $lookupBody = $lookup['body'];
        if (($lookupBody['isSuccess'] ?? null) === false) {
            $message = trim((string) ($lookupBody['message'] ?? ''));
            throw new RuntimeException('FoneBiz username lookup was rejected'.($message !== '' ? ': '.$message : '.'));
        }

        // FoneBiz has returned this endpoint in more than one JSON envelope.
        // Accept corporateOptions at the root or inside data/result/response,
        // and tolerate either a list or a single option object.
        $options = $this->findNamedValue($lookupBody, ['corporateOptions', 'corporate_options']);
        if (is_array($options) && isset($options['corporateCode'])) {
            $options = [$options];
        }
        $corpCode = null;
        if (is_array($options)) {
            foreach ($options as $option) {
                if (! is_array($option)) {
                    continue;
                }
                $candidate = $this->findNamedValue($option, ['corporateCode', 'corporate_code', 'corpCode', 'corp_code']);
                if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                    $corpCode = trim((string) $candidate);
                    break;
                }
            }
        }
        // Some portal versions return the corporate code without the options wrapper.
        if (! $corpCode) {
            $candidate = $this->findNamedValue($lookupBody, ['corporateCode', 'corporate_code', 'corpCode', 'corp_code']);
            if (is_scalar($candidate) && trim((string) $candidate) !== '') {
                $corpCode = trim((string) $candidate);
            }
        }
        if (! $corpCode) {
            throw new RuntimeException('FoneBiz username lookup returned no corporate account. The portal response format or account lookup may have changed; verify the username in FoneBiz.');
        }

        $login = $this->http('POST', '/auth/authentication/corporate-login', [
            'emailOrUsername' => $this->username,
            'password' => $this->password,
            'clientCode' => $this->clientCode,
            'corporateCode' => $corpCode,
        ]);
        if ($login['status'] >= 400) {
            throw new RuntimeException("FoneBiz login failed (HTTP {$login['status']}).");
        }
        $b = $login['body'];
        $token = $this->findNamedValue($b, ['accessToken', 'access_token']);
        $requires2FA = $this->findNamedValue($b, ['requires2FA', 'requires2fa']);
        $otpEnabled = $this->findNamedValue($b, ['otpEnabled', 'otp_enabled']);

        if (! empty($requires2FA) || (! empty($otpEnabled) && empty($token))) {
            throw new RuntimeException('This account uses OTP/2FA, so automatic login is not possible.');
        }
        if (! is_string($token) || trim($token) === '') {
            $message = trim((string) ($b['message'] ?? ''));
            throw new RuntimeException('FoneBiz login did not return an access token'.($message !== '' ? ': '.$message : '.').' Check the username/password or contact FoneBiz support.');
        }

        // The portal calls this right after login; do the same so later calls work.
        $this->http('POST', '/api/user/corporate-user-detail', [], $token);

        $expireTime = $this->findNamedValue($b, ['expireTime', 'expire_time', 'expiresIn', 'expires_in']);
        $this->saveToken($token, $expireTime);

        return $token;
    }

    /**
     * Find a named value in a nested JSON response without logging or exposing it.
     *
     * @param array<string,mixed> $data
     * @param array<int,string> $keys
     */
    private function findNamedValue(array $data, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null && $data[$key] !== '') {
                return $data[$key];
            }
        }
        foreach ($data as $value) {
            if (is_array($value)) {
                $found = $this->findNamedValue($value, $keys);
                if ($found !== null && $found !== '') {
                    return $found;
                }
            }
        }

        return null;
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

        // Never automatically replay a login or QR-creation request: after a timeout
        // its outcome may be unknown. Other read/lookup calls can safely retry.
        $sensitive = str_contains($path, '/qr/dynamic') || str_contains($path, '/auth/authentication/');

        // Match NexPay's KI relay protocol: send the original Fonepay request as
        // JSON to the authorized Nepal relay. Never retry login/QR mutations.
        if (KiRelay::enabled()) {
            return KiRelay::send(
                $method,
                $this->base.$path,
                $token ? preg_replace('/^bearer\\s+/i', '', $token) : null,
                $body,
                ! $sensitive
            );
        }
        $request = Http::withHeaders($headers)
            ->withOptions([
                'cookies' => new \GuzzleHttp\Cookie\FileCookieJar($this->cookieFile, true),
            ])
            ->connectTimeout(5)
            ->timeout((int) config('arthixpay.fonepay.timeout', 30))
            ->retry($sensitive ? 1 : 2, 200, fn ($e) => $e instanceof ConnectionException, throw: false)
            ->withUserAgent('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36');

        $target = FonepayRelay::url($this->base.$path);

        try {
            $response = $body !== null
                ? $request->send($method, $target, ['json' => $body])
                : $request->send($method, $target);
        } catch (ConnectionException $e) {
            $message = FonepayRelay::enabled()
                ? 'Could not connect to the configured Fonepay relay. Check the relay URL, allowlist and Nepal-side upstream tunnel.'
                : 'This hosting server could not connect to Fonepay directly. Configure ARTHIXPAY_FONEPAY_RELAY with your own authorized Nepal relay endpoint.';
            throw new RuntimeException($message, 0, $e);
        }

        return [
            'status' => $response->status(),
            'body' => is_array($response->json()) ? $response->json() : [],
            'raw' => substr($response->body(), 0, 500),
        ];
    }
}
