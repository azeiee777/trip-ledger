<?php

namespace App\Support;

/**
 * Links that open WhatsApp with a message typed in, to one person or to a
 * chat the user picks. Nothing is sent until the user taps send.
 */
class WhatsApp
{
    public static function link(string $text, ?string $phone = null): string
    {
        return 'https://wa.me/'.(self::number($phone) ?? '').'?text='.rawurlencode($text);
    }

    /** International format without "+", assuming India for ten-digit numbers. */
    public static function number(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return match (true) {
            strlen($digits) === 10 => '91'.$digits,
            strlen($digits) === 11 && str_starts_with($digits, '0') => '91'.substr($digits, 1),
            strlen($digits) >= 11 && strlen($digits) <= 15 => ltrim($digits, '0'),
            default => null,
        };
    }
}
