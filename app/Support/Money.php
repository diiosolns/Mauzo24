<?php

namespace App\Support;

/** Consistent currency formatting for dashboards (amounts are whole units of the business currency). */
final class Money
{
    public static function format(?float $amount, string $currency = 'TZS', int $decimals = 0): string
    {
        if ($amount === null) {
            return '—';
        }
        $sign = $amount < 0 ? '−' : '';

        return $sign.$currency.' '.number_format(abs($amount), $decimals);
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

        return ($amount < 0 ? '−' : '').$currency.' '.($suffix === '' ? number_format($n) : rtrim(rtrim(number_format($n, 1), '0'), '.').$suffix);
    }
}
