<?php

namespace Modules\Core\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/** Dates as the people using the app see them, regardless of the server clock. */
final class LocalTime
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('ledger.timezone'));
    }

    public static function today(): string
    {
        return self::now()->toDateString();
    }

    public static function at(?DateTimeInterface $moment): ?CarbonImmutable
    {
        return $moment ? CarbonImmutable::instance($moment)->setTimezone(config('ledger.timezone')) : null;
    }
}
