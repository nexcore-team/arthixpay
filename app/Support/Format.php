<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/** How money and time look in the dashboard. */
class Format
{
    /** 125000 paisa becomes "Rs 1,250.00". Uses lakh grouping: Rs 12,50,000.00. */
    public static function rupees(int $paisa, bool $decimals = true): string
    {
        $whole = (string) intdiv(abs($paisa), 100);
        $last = substr($whole, -3);
        $rest = substr($whole, 0, -3);
        $grouped = $rest === '' ? $last : preg_replace('/\B(?=(\d{2})+$)/', ',', $rest).','.$last;

        return ($paisa < 0 ? '−' : '').'Rs '.$grouped.($decimals ? '.'.str_pad((string) (abs($paisa) % 100), 2, '0', STR_PAD_LEFT) : '');
    }

    public static function date(?DateTimeInterface $time, string $format = 'j M Y'): string
    {
        return $time === null ? '' : self::local($time)->format($format);
    }

    public static function local(DateTimeInterface $time): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($time)->setTimezone(new DateTimeZone('Asia/Kathmandu'));
    }

    /** The name of a payment channel in the dashboard. The short form, for tables, leaves out " By Fonepay". */
    public static function channel(string $key, bool $short = false): string
    {
        $name = config('arthixpay.channels.'.$key.'.name') ?? $key;

        return $short ? explode(' By ', $name)[0] : $name;
    }

    /** @return array<string, array{label: string, noun: string, secret: bool}> */
    public static function gatewayFields(string $channel): array
    {
        return config('arthixpay.gateway_fields.'.$channel) ?? config('arthixpay.gateway_fields.default');
    }

    public static function initials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];

        return mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    }
}
