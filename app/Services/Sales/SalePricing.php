<?php

namespace App\Services\Sales;

/**
 * Pure price calculation for a sale (no database). The POS screen mirrors
 * these rules in JavaScript for the live preview; the server result is the
 * one that is saved.
 *
 *  gross        = qty × unit price
 *  line net     = gross − line discount
 *  invoice discount is spread over lines in proportion to their net
 *  tax          = from the line amount at the business rate:
 *                   prices include tax → tax = amount × r / (100 + r)
 *                   prices exclude tax → tax = amount × r / 100 (added)
 *  revenue      = amount excluding tax  (stored as trans_detail.total_amount)
 *  invoice total = Σ revenue + Σ tax     (stored as transactions.amounttotal)
 */
final class SalePricing
{
    /**
     * @param  array<int, array{qty: float, unit_price: float, discount?: float, tax_exempt?: bool}>  $lines
     * @return array{lines: array<int, array>, gross: float, discount: float, tax: float, revenue: float, total: float, discount_percent: float}
     */
    public static function calculate(array $lines, float $invoiceDiscount = 0.0, bool $taxEnabled = false, float $taxRate = 0.0, bool $pricesIncludeTax = true): array
    {
        $out = [];
        $grossTotal = 0.0;
        $netTotal = 0.0;
        foreach ($lines as $i => $l) {
            $qty = (float) $l['qty'];
            $price = (float) $l['unit_price'];
            $gross = round($qty * $price, 2);
            $lineDiscount = min(max(0.0, round((float) ($l['discount'] ?? 0), 2)), $gross);
            $out[$i] = ['qty' => $qty, 'unit_price' => $price, 'gross' => $gross, 'discount' => $lineDiscount, 'net' => $gross - $lineDiscount, 'tax_exempt' => (bool) ($l['tax_exempt'] ?? false)];
            $grossTotal += $gross;
            $netTotal += $gross - $lineDiscount;
        }

        // Spread the invoice-level discount over lines by net amount (last line absorbs rounding).
        $invoiceDiscount = min(max(0.0, round($invoiceDiscount, 2)), round($netTotal, 2));
        $remaining = $invoiceDiscount;
        $keys = array_keys($out);
        foreach ($keys as $n => $i) {
            $share = $n === count($keys) - 1 ? $remaining : ($netTotal > 0 ? round($invoiceDiscount * $out[$i]['net'] / $netTotal, 2) : 0.0);
            $share = min($share, $out[$i]['net']);
            $out[$i]['discount'] = round($out[$i]['discount'] + $share, 2);
            $out[$i]['net'] = round($out[$i]['net'] - $share, 2);
            $remaining = round($remaining - $share, 2);
        }

        $tax = 0.0;
        $revenue = 0.0;
        foreach ($out as $i => $l) {
            $lineTax = 0.0;
            if ($taxEnabled && $taxRate > 0 && ! $l['tax_exempt']) {
                $lineTax = $pricesIncludeTax ? round($l['net'] * $taxRate / (100 + $taxRate), 2) : round($l['net'] * $taxRate / 100, 2);
            }
            $lineRevenue = $pricesIncludeTax ? round($l['net'] - $lineTax, 2) : $l['net'];
            $out[$i]['tax'] = $lineTax;
            $out[$i]['revenue'] = $lineRevenue;
            $out[$i]['total'] = round($lineRevenue + $lineTax, 2);
            $tax += $lineTax;
            $revenue += $lineRevenue;
        }
        $discount = round($grossTotal - $netTotal + $invoiceDiscount, 2);

        return [
            'lines' => $out,
            'gross' => round($grossTotal, 2),
            'discount' => $discount,
            'tax' => round($tax, 2),
            'revenue' => round($revenue, 2),
            'total' => round($revenue + $tax, 2),
            'discount_percent' => $grossTotal > 0 ? round($discount / $grossTotal * 100, 2) : 0.0,
        ];
    }
}
