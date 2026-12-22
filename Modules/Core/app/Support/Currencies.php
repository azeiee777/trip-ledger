<?php

namespace Modules\Core\Support;

/**
 * Currencies an expense can be paid in. Balances are always kept in rupees:
 * a foreign amount is converted once, at the rate the group entered, and the
 * rupee amount is what every share and settlement uses.
 */
final class Currencies
{
    public const LIST = [
        'INR' => ['₹', 'Indian rupee'],
        'USD' => ['$', 'US dollar'],
        'EUR' => ['€', 'Euro'],
        'GBP' => ['£', 'British pound'],
        'AED' => ['AED ', 'UAE dirham'],
        'THB' => ['฿', 'Thai baht'],
        'SGD' => ['S$', 'Singapore dollar'],
        'MYR' => ['RM ', 'Malaysian ringgit'],
        'IDR' => ['Rp ', 'Indonesian rupiah'],
        'VND' => ['₫', 'Vietnamese dong'],
        'LKR' => ['Rs ', 'Sri Lankan rupee'],
        'NPR' => ['रू ', 'Nepalese rupee'],
        'MVR' => ['Rf ', 'Maldivian rufiyaa'],
        'JPY' => ['¥', 'Japanese yen'],
        'AUD' => ['A$', 'Australian dollar'],
        'CAD' => ['C$', 'Canadian dollar'],
        'CHF' => ['CHF ', 'Swiss franc'],
        'SAR' => ['SAR ', 'Saudi riyal'],
        'QAR' => ['QAR ', 'Qatari riyal'],
        'TRY' => ['₺', 'Turkish lira'],
    ];

    public static function codes(): array
    {
        return array_keys(self::LIST);
    }

    public static function options(): array
    {
        return array_map(fn ($code) => $code.' · '.self::LIST[$code][1], array_combine(self::codes(), self::codes()));
    }

    public static function format(float|string|null $amount, string $code): string
    {
        $symbol = self::LIST[$code][0] ?? $code.' ';

        return $symbol.number_format((float) $amount, 2);
    }

    /** Rupee amount for a foreign one, rounded to the paisa. */
    public static function toRupees(string|float $amount, string|float $rate): string
    {
        $paise = function_exists('bcmul')
            ? (int) round((float) bcmul((string) Money::toMinor($amount), number_format((float) $rate, 6, '.', ''), 6))
            : (int) round(Money::toMinor($amount) * (float) $rate);

        return Money::toDecimal($paise);
    }
}
