<?php

namespace App\\Support\\Fonepay;

use Illuminate\\Http\\Client\\ConnectionException;
use Illuminate\\Support\\Facades\\Http;
use Illuminate\\Support\\Facades\\Log;
use RuntimeException;

/**
 * NexPay-compatible client for the authorized Karki Innovation payment relay.
 * The relay receives the original Fonepay request and returns its HTTP status/body.
 */
class KiRelay
{
    public static function enabled(): bool
    {
        $c = (array) config('arthixpay.fonepay.ki_relay', []);

        return ! empty($c['enabled']) && trim((string) ($c['url'] ?? '')) !== ''
            && trim((string) ($c['key'] ?? '')) !== '';
    }

    /**
     * @param array<string,mixed>|null $data
     * @return array{status:int,body:array<string,mixed>,raw:string}
     */
    public static function send(string $method, string $url, ?string $providerToken, ?array $data, bool $mayRetry): array
    {
        $c = (array) config('arthixpay.fonepay.ki_relay', []);
        $target = parse_url($url);
        $host = strtolower((string) ($target['host'] ?? ''));
        if (($target['scheme'] ?? '') !== 'https'
            || ! in_array($host, ['corporate-kong.fonepay.com', 'fonebiz.fonepay.com'], true)
            || isset($target['user']) || isset($target['pass'])) {
            throw new RuntimeException('Blocked non-Fonepay target for payment relay.');
        }

        $connect = max(1, (int) ($c['connect_timeout'] ?? 12));
        $timeout = max(1, (int) ($c['timeout'] ?? 12));
        $request = Http::withToken((string) $c['key'])
            ->acceptJson()
            ->asJson()
            ->connectTimeout($connect)
            ->timeout(max(20, (int) ($c['request_timeout'] ?? 25)));

        if ($mayRetry) {
            $request = $request->retry(2, 300, fn ($e) => $e instanceof ConnectionException, throw: false);
        }

        try {
            $response = $request->post((string) $c['url'], [
                'method' => strtoupper($method),
                'url' => $url,
                'provider_token' => $providerToken !== null && $providerToken !== '' ? $providerToken : null,
                'data' => empty($data) ? (object) [] : $data,
                'connect_timeout' => $connect,
                'timeout' => $timeout,
            ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Payment relay unavailable (connection failed or timed out).', 0, $e);
        }

        $body = is_array($response->json()) ? $response->json() : [];
        if ($response->status() === 429) {
            throw new RuntimeException('Payment relay rate limited (HTTP 429).');
        }
        if ($response->status() >= 400) {
            Log::warning('Fonepay KI relay returned an error', [
                'status' => $response->status(),
                'source' => substr((string) $response->header('X-KI-Relay-Source'), 0, 40),
                'message' => substr((string) ($body['message'] ?? $body['error'] ?? ''), 0, 180),
                'target_path' => (string) ($target['path'] ?? '/'),
            ]);
        }

        return [
            'status' => $response->status(),
            'body' => $body,
            'raw' => substr($response->body(), 0, 500),
        ];
    }
}
