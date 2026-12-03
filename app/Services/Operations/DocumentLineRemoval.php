<?php

namespace App\Services\Operations;

use App\Models\Operations\TransactionPayment;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\DocumentPayments;
use App\Services\Inventory\StockLedger;
use App\Support\Legacy\TransactionTypes;
use App\Support\Operations\DocumentStatus;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Removing one line from a posted sale or purchase (AP-03).
 *
 * Everything happens in one database transaction:
 *  - stock: a sale line comes back at the cost it left with (material_cost); a purchase line
 *    goes out at its own cost, never below zero stock unless negative stock is allowed;
 *  - totals: amounttotal and tax drop by exactly that line's amount (other lines, tax and
 *    invoice discounts are untouched);
 *  - payments: amountpaid is kept unless it now exceeds the new total; the excess is refunded
 *    through the payment ledger (latest payments first) so account balances stay right;
 *    amounts paid before the ledger existed are simply capped;
 *  - the payment flag (Paid / Pending) follows, and an audit entry records it all.
 */
class DocumentLineRemoval
{
    public function __construct(
        private StockLedger $stock,
        private DocumentPayments $payments,
        private BusinessSettings $settings,
        private AuditLogger $audit,
    ) {}

    /** @return array{transid: string, new_total: float, stock_qty: float, refunded: float} */
    public function remove(TransactionDetail $line, User $user): array
    {
        return DB::transaction(function () use ($line, $user) {
            $line = TransactionDetail::where('businessid', $line->businessid)->whereKey($line->id)->lockForUpdate()->firstOrFail();
            $doc = Transaction::where('businessid', $line->businessid)->where('transid', $line->transid)->lockForUpdate()->first()
                ?? throw new RuntimeException(__('The document of this line was not found.'));
            $kind = TransactionTypes::normalise($doc->type);

            if (! in_array($kind, ['sale', 'purchase'], true)) {
                throw new RuntimeException(__('Lines can only be removed from sales and purchases.'));
            }
            if ($doc->category === DocumentStatus::RETURN) {
                throw new RuntimeException(__('Lines of a return cannot be removed; cancel the return instead.'));
            }
            if (in_array($doc->status, [DocumentStatus::CANCELLED, DocumentStatus::REJECTED, 'Reversed', 'Void', 'Deleted'], true)) {
                throw new RuntimeException(__('This document is :v1; its lines can no longer change.', ['v1' => __($doc->status)]));
            }
            if ((float) $line->returned_qty > 0) {
                throw new RuntimeException(__('Part of this line was already returned; record a return for the rest instead.'));
            }
            if (TransactionDetail::where('businessid', $doc->businessid)->where('transid', $doc->transid)->count() <= 1) {
                throw new RuntimeException(__('This is the only line. Delete the whole document instead, so stock and payments are reversed together.'));
            }

            $stockQty = $this->reverseStock($doc, $line, $kind);

            $lineAmount = round((float) $line->total_amount + (float) $line->tax_amount, 2);
            $oldTotal = (float) $doc->amounttotal;
            $newTotal = max(0.0, round($oldTotal - $lineAmount, 2));
            $line->delete();
            $doc->forceFill(['amounttotal' => $newTotal, 'tax' => max(0.0, round((float) $doc->tax - (float) $line->tax_amount, 2))])->save();

            $refunded = $this->trimPayments($doc, $newTotal);

            $doc->refresh();
            $flag = (float) $doc->amountpaid + 0.009 >= (float) $doc->amounttotal ? 'Paid' : 'Pending';
            if ($doc->payment !== $flag) {
                $doc->forceFill(['payment' => $flag])->save();
            }

            $this->audit->log('transaction.line_deleted', $line, $line->toArray(), [
                'transid' => $doc->transid, 'old_total' => $oldTotal, 'new_total' => $newTotal, 'amount_paid' => (float) $doc->amountpaid,
                'stock_qty' => $stockQty, 'refunded' => $refunded,
            ], businessid: $doc->businessid, userId: $user->id);

            return ['transid' => $doc->transid, 'new_total' => $newTotal, 'stock_qty' => $stockQty, 'refunded' => $refunded];
        });
    }

    /** Returns the signed quantity moved (+ back into stock for sales, − out of stock for purchases). */
    private function reverseStock(Transaction $doc, TransactionDetail $line, string $kind): float
    {
        $qty = round((float) $line->qnty, 4);
        $product = $line->itemid ? Product::where('businessid', $doc->businessid)->find($line->itemid) : null;
        if (! $product || $product->cat === 'Service' || $qty <= 0 || $doc->status === DocumentStatus::PENDING) {
            return 0.0;                                         // services, unposted (pending) sales: nothing left stock
        }
        $note = __('Line removed from #:v1', ['v1' => $doc->transid]);

        if ($kind === 'sale') {
            $unitCost = (float) $line->material_cost > 0 ? (float) $line->material_cost / $qty : StockLedger::averageCost($product);
            $this->stock->receive($product, $qty, $unitCost, 'reversal', 'sale_line_removed', $doc->transid,
                ['location_id' => $doc->location_id, 'note' => $note]);

            return $qty;
        }

        // Purchase: take the goods back out at the line's own cost, floored at zero stock.
        $unitCost = (float) $line->total_amount > 0 ? (float) $line->total_amount / $qty : StockLedger::averageCost($product);
        $locked = $this->stock->lock($doc->businessid, $product->id);
        $out = $this->settings->get($doc->businessid, 'stock.allow_negative') ? $qty : min($qty, max(0.0, (float) $locked->qnty));
        if ($out <= 0) {
            return 0.0;
        }
        $this->stock->issue($locked, $out, 'reversal', 'purchase_line_removed', $doc->transid, [
            'location_id' => $doc->location_id, 'unit_cost' => $unitCost,
            'note' => $out < $qty ? $note.' · '.__('only :v1 of :v2 still in stock', ['v1' => $out, 'v2' => $qty]) : $note,
        ]);

        return -$out;
    }

    /** Refund whatever was paid above the new total. Returns the amount taken off amountpaid. */
    private function trimPayments(Transaction $doc, float $newTotal): float
    {
        $excess = round((float) $doc->amountpaid - $newTotal, 2);
        if ($excess <= 0.009) {
            return 0.0;
        }
        $start = $excess;
        $rows = TransactionPayment::where('businessid', $doc->businessid)->where('transid', $doc->transid)->where('status', 'active')
            ->orderByDesc('id')->get();
        foreach ($rows as $pmt) {
            if ($excess <= 0.009) {
                break;
            }
            $this->payments->reverse($pmt, __('Line removed: :v1 refunded', ['v1' => number_format(min($excess, (float) $pmt->amount), 2)]));
            $keep = round((float) $pmt->amount - $excess, 2);
            if ($keep > 0.009) {                                  // part of this payment still covers the new total
                $this->payments->record($doc->fresh(), ['method' => $pmt->method, 'amount' => $keep, 'account_id' => $pmt->account_id,
                    'reference' => $pmt->reference, 'paid_at' => $pmt->paid_at, 'notes' => __('Re-issued after a line was removed (was :v1)', ['v1' => $pmt->receipt_no])]);
                $excess = 0.0;
            } else {
                $excess = round($excess - (float) $pmt->amount, 2);
            }
        }
        if ($excess > 0.009) {                                    // paid before the payment ledger: no rows to reverse
            $fresh = $doc->fresh();
            $fresh->forceFill(['amountpaid' => round((float) $fresh->amountpaid - $excess, 2)])->save();
        }

        return round($start, 2);
    }
}
