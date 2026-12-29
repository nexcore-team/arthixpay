<?php

namespace App\Support\Fonepay;

/**
 * Optional host-rewrite relay, following NexPay's Fonepay relay pattern.
 * The configured relay must be controlled by ARTHIXPAY and securely forward
 * only approved Fonepay hosts to an authorized upstream network.
 */
class FonepayRelay
{
    public static function enabled(): bool
    {
        return trim((string) config('arthixpay.fonepay.relay', '')) !== '';
    }

    public static function url(string $url): string
    {
        $relay = rtrim(trim((string) config('arthixpay.fonepay.relay', '')), '/');
        if ($relay === '') {
            return $url;
        }

        $target = parse_url($url);
        $relayParts = parse_url($relay);
        $host = strtolower((string) ($target['host'] ?? ''));
        $relayHost = (string) ($relayParts['host'] ?? '');

        if (($relayParts['scheme'] ?? '') !== 'https'
            || $relayHost === ''
            || isset($relayParts['user'])
            || isset($relayParts['pass'])
            || isset($relayParts['query'])
            || isset($relayParts['fragment'])
            || ! str_ends_with($host, '.fonepay.com')) {
            throw new \\RuntimeException('Invalid Fonepay relay URL or target host.');
        }

        $prefix = rtrim((string) ($relayParts['path'] ?? ''), '/');
        $path = (string) ($target['path'] ?? '/');
        $query = isset($target['query']) ? '?'.$target['query'] : '';

        return 'https://'.$relayHost.$prefix.'/'.$host.$path.$query;
    }
}
