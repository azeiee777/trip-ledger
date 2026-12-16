<?php

namespace Modules\Core\Support;

use InvalidArgumentException;

/**
 * Money helpers.
 *
 * Arithmetic happens in integer paise so that splits and balances never drift
 * because of floating point rounding. Amounts are only turned back into rupees
 * at the edges (database columns and the screen).
 */
final class Money
{
    public static function toMinor(int|float|string|null $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /** Decimal string suitable for a DECIMAL(10,2) column. */
    public static function toDecimal(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }

    public static function fromMinor(int $minor): float
    {
        return round($minor / 100, 2);
    }

    /**
     * Split an amount by integer weights so the parts always add up to the total.
     * Left-over paise go to the largest remainders, then to the earliest members.
     *
     * @param  array<int|string, int>  $weights
     * @return array<int|string, int>
     */
    public static function allocate(int $total, array $weights): array
    {
        $sum = array_sum($weights);

        if ($sum <= 0) {
            throw new InvalidArgumentException('Cannot allocate an amount without positive weights.');
        }

        $shares = [];
        $remainders = [];

        foreach ($weights as $key => $weight) {
            $shares[$key] = intdiv($total * $weight, $sum);
            $remainders[$key] = ($total * $weight) % $sum;
        }

        arsort($remainders); // stable since PHP 8, so ties keep member order

        foreach (array_slice(array_keys($remainders), 0, $total - array_sum($shares)) as $key) {
            $shares[$key]++;
        }

        return $shares;
    }

    /** ₹1,23,456.50 — Indian digit grouping, always two decimals. */
    public static function format(int|float|string|null $amount, bool $signed = false): string
    {
        [$sign, $whole, $fraction] = self::parts($amount, $signed);

        return $sign.config('ledger.currency.symbol', '₹').$whole.'.'.$fraction;
    }

    /** ₹1.2L / ₹45K — axis ticks only. */
    public static function compact(int|float $amount): string
    {
        $symbol = config('ledger.currency.symbol', '₹');
        $abs = abs($amount);

        [$value, $suffix] = match (true) {
            $abs >= 10_000_000 => [$amount / 10_000_000, 'Cr'],
            $abs >= 100_000 => [$amount / 100_000, 'L'],
            $abs >= 1_000 => [$amount / 1_000, 'K'],
            default => [$amount, ''],
        };

        return $symbol.rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.').$suffix;
    }

    /**
     * @return array{0: string, 1: string, 2: string} sign, grouped rupees, paise
     */
    public static function parts(int|float|string|null $amount, bool $signed = false): array
    {
        $minor = self::toMinor($amount);
        $sign = $minor < 0 ? '−' : ($signed && $minor > 0 ? '+' : '');
        $minor = abs($minor);

        return [$sign, self::group(intdiv($minor, 100)), str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT)];
    }

    private static function group(int $whole): string
    {
        $digits = (string) $whole;

        if (strlen($digits) <= 3) {
            return $digits;
        }

        $head = substr($digits, 0, -3);

        return preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $head).','.substr($digits, -3);
    }
}
