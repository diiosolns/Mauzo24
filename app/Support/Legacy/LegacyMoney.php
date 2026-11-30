<?php

namespace App\Support\Legacy;

/**
 * Monetary values in the legacy schema are stored inconsistently:
 *   varchar  - asset.buying_price, asset.current_value, electricity_expense.amount
 *   float    - bank_info.balance, wakala_info.balance  (single precision!)
 *   decimal(10,0) - trans_detail.material_cost, profit_bex (decimals truncated)
 *   double   - most others
 * These helpers read any of them safely without changing the column types.
 */
final class LegacyMoney
{
    /** Parse "1,250.50", " 1250 ", "TZS 1,000", "", null -> float. Non-numeric -> 0.0 */
    public static function parse(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $clean = preg_replace('/[^0-9.\-]/', '', str_replace(',', '', (string) $value));

        return is_numeric($clean) ? (float) $clean : 0.0;
    }

    public static function isClean(mixed $value): bool
    {
        return $value === null || is_int($value) || is_float($value) || is_numeric(trim((string) $value));
    }

    /**
     * Round to 2 dp before writing to FLOAT columns to limit single-precision drift.
     */
    public static function round(float|int|string|null $value): float
    {
        return round(self::parse($value), 2);
    }

    public static function sum(iterable $values): float
    {
        $total = 0.0;
        foreach ($values as $v) {
            $total += self::parse($v);
        }

        return round($total, 2);
    }
}
