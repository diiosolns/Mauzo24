<?php

namespace App\Support;

/**
 * Consistent currency formatting for screens (amounts are whole units of the business currency).
 * Separators follow the viewer's number-format preference (Phase 8); the default is 1,234.56.
 */
final class Money
{
    public static function format(?float $amount, string $currency = 'TZS', int $decimals = 0): string
    {
        if ($amount === null) {
            return '—';
        }
        $sign = $amount < 0 ? '−' : '';

        return $sign.$currency.' '.Prefs::number(abs($amount), $decimals);
    }

    /** Short form for tight spaces: 1.2M, 350K. */
    public static function compact(?float $amount, string $currency = 'TZS'): string
    {
        if ($amount === null) {
            return '—';
        }
        $abs = abs($amount);
        [$div, $suffix] = $abs >= 1e9 ? [1e9, 'B'] : ($abs >= 1e6 ? [1e6, 'M'] : ($abs >= 1e3 ? [1e3, 'K'] : [1, '']));
        $n = $abs / $div;

        [$dec] = Prefs::separators();

        return ($amount < 0 ? '−' : '').$currency.' '.($suffix === '' ? Prefs::number($n) : rtrim(rtrim(Prefs::number($n, 1), '0'), $dec).$suffix);
    }

    /** Format in the active business's currency (views). */
    public static function biz(mixed $amount, int $decimals = 0): string
    {
        $currency = rescue(fn () => app(\App\Services\Tenancy\BusinessContext::class)->business()?->currency, null, false) ?: 'TZS';

        return self::format($amount === null ? null : (float) $amount, $currency, $decimals);
    }

    /** Quantity without trailing zeros: 3, 2.5, 0.125. */
    public static function qty(mixed $qty): string
    {
        [$dec] = Prefs::separators();

        return rtrim(rtrim(Prefs::number((float) $qty, 3), '0'), $dec) ?: '0';
    }
}
