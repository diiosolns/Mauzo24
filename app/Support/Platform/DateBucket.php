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
        if ($grain === 'month') {
            $cursor = $cursor->startOfMonth();
        }
        while ($cursor->lte($end)) {
            $keys[] = $grain === 'month' ? $cursor->format('Y-m') : $cursor->format('Y-m-d');
            $cursor = $grain === 'month' ? $cursor->addMonthNoOverflow() : $cursor->addDay();
        }

        return $keys;
    }
}
