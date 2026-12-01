<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

/** Base for API resources: ISO-8601 UTC timestamps and plain numbers. */
abstract class ApiResource extends JsonResource
{
    public static $wrap = null;

    protected static function ts(mixed $v): ?string
    {
        if ($v === null || $v === '' || (is_string($v) && str_starts_with($v, '0000'))) {
            return null;
        }
        try {
            return ($v instanceof \DateTimeInterface ? \Carbon\CarbonImmutable::instance($v) : \Carbon\CarbonImmutable::parse((string) $v))->utc()->toIso8601ZuluString();
        } catch (\Throwable) {
            return null;
        }
    }

    protected static function date(mixed $v): ?string
    {
        $t = static::ts($v);

        return $t ? substr($t, 0, 10) : null;
    }

    protected static function num(mixed $v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }

        return round(\App\Support\Legacy\LegacyMoney::parse($v), 4);
    }
}
