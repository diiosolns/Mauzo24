<?php

namespace App\Support\Legacy;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Dates stored as strings in the legacy schema (varchar(30)):
 *   asset.acquired_date, bank_trans.transdate, wakala_trans.transdate,
 *   business.expdate, users.expdate, payment.paycreated_at,
 *   production.productioncreated_at, subscription_payment.expcreated_at.
 * Formats seen in code: 'Y-m-d', 'Y-m-d H:i:s', HTML date inputs, Carbon
 * __toString(), plus the column default current_timestamp().
 */
final class LegacyDate
{
    private const FORMATS = ['Y-m-d H:i:s', 'Y-m-d', 'Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'd/m/Y', 'd-m-Y', 'm/d/Y'];

    public static function parse(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }
        $value = trim((string) $value);
        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        foreach (self::FORMATS as $format) {
            try {
                $d = CarbonImmutable::createFromFormat($format, $value);
                if ($d !== false && $d->format($format) === $value) {
                    return str_contains($format, 'H') ? $d : $d->startOfDay();
                }
            } catch (Throwable) {
                // try next
            }
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    /** Canonical storage format for new writes into legacy varchar date columns. */
    public static function toStorage(mixed $value): string
    {
        return (self::parse($value) ?? CarbonImmutable::now())->format('Y-m-d H:i:s');
    }

    public static function isExpired(mixed $value): bool
    {
        $d = self::parse($value);

        return $d !== null && $d->isPast();
    }
}
