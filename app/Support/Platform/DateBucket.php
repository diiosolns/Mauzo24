<?php

namespace App\Support\Platform;

use Illuminate\Support\Facades\DB;

/** Driver-portable SQL date grouping (MySQL/MariaDB on cPanel, SQLite in tests). */
final class DateBucket
{
    public static function sql(string $column, string $grain): string
    {
        $driver = DB::connection()->getDriverName();

        return match (true) {
            // week = the Monday that starts the (ISO) week, as Y-m-d
            $driver === 'sqlite' && $grain === 'week' => "date({$column}, 'weekday 0', '-6 days')",
            $driver === 'pgsql' && $grain === 'week' => "to_char(date_trunc('week', {$column}), 'YYYY-MM-DD')",
            $grain === 'week' => "DATE(DATE_SUB({$column}, INTERVAL WEEKDAY({$column}) DAY))",
            $driver === 'sqlite' && $grain === 'year' => "strftime('%Y', {$column})",
            $driver === 'pgsql' && $grain === 'year' => "to_char({$column}, 'YYYY')",
            $grain === 'year' => "DATE_FORMAT({$column}, '%Y')",
            $driver === 'sqlite' && $grain === 'month' => "strftime('%Y-%m', {$column})",
            $driver === 'sqlite' => "date({$column})",
            $driver === 'pgsql' && $grain === 'month' => "to_char({$column}, 'YYYY-MM')",
            $driver === 'pgsql' => "to_char({$column}, 'YYYY-MM-DD')",
            $grain === 'month' => "DATE_FORMAT({$column}, '%Y-%m')",
            default => "DATE({$column})",
        };
    }

    /** @return array<int, string> ordered bucket keys covering the range */
    public static function keys(\DateTimeInterface $from, \DateTimeInterface $to, string $grain): array
    {
        $keys = [];
        $cursor = \Carbon\CarbonImmutable::instance($from)->startOfDay();
        $end = \Carbon\CarbonImmutable::instance($to);
        if ($grain === 'year') {
            $cursor = $cursor->startOfYear();
        } elseif ($grain === 'month') {
            $cursor = $cursor->startOfMonth();
        } elseif ($grain === 'week') {
            $cursor = $cursor->startOfWeek(\Carbon\CarbonInterface::MONDAY);
        }
        while ($cursor->lte($end)) {
            $keys[] = match ($grain) {
                'year' => $cursor->format('Y'), 'month' => $cursor->format('Y-m'), default => $cursor->format('Y-m-d')
            };
            $cursor = match ($grain) {
                'year' => $cursor->addYear(),
                'month' => $cursor->addMonthNoOverflow(),
                'week' => $cursor->addWeek(),
                default => $cursor->addDay(),
            };
        }

        return $keys;
    }
}
