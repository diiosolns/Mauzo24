<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Operations\DocumentLineRemoval;
use App\Support\Legacy\TransactionTypes;
use Illuminate\Http\Request;
use RuntimeException;

class TransactionDetailController extends Controller
{
    /**
     * Line items have no screen of their own; show the parent transaction.
     * (Views link here with either a line id or a transid.)
     */
    public function show($id)
    {
        return redirect()->route('transaction.show', $this->resolveTransid($id));
    }

    public function edit($id)
    {
        return redirect()->route('transaction.edit', $this->resolveTransid($id));
    }

    private function resolveTransid($id): string
    {
        $businessid = $this->businessId();

        $detail = TransactionDetail::forBusiness($businessid)->find($id);
        if ($detail) {
            return $detail->transid;
        }

        return Transaction::forBusiness($businessid)->where('transid', $id)->firstOrFail()->transid;
    }

    /**
     * Delete one line item and recompute the transaction total atomically.
     * NOTE: legacy behaviour kept - stock is not restored and amountpaid is
     * forced to the new total (both listed in docs/APPROVALS_REQUIRED.md).
     */
    /**
     * Remove one line from a sale or purchase. Stock, totals and payments are corrected in
     * the same database transaction (AP-03); see DocumentLineRemoval.
     */
    public function destroy(Request $request, $id)
    {
        $businessid = $this->businessId();

        $detail = TransactionDetail::forBusiness($businessid)->findOrFail($id);
        // Phase 3: removing a purchase line edits the purchase; removing a sale line reverses part of the sale.
        $this->requirePermission(TransactionTypes::normalise($detail->type) === 'purchase' ? 'purchases.update' : 'sales.refund');

        try {
            $r = app(DocumentLineRemoval::class)->remove($detail, $request->user());
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $msg = __('Line removed. New total: :v1.', ['v1' => number_format($r['new_total'], 2)]);
        if ($r['stock_qty'] > 0) {
            $msg .= ' '.__(':v1 returned to stock.', ['v1' => $r['stock_qty']]);
        } elseif ($r['stock_qty'] < 0) {
            $msg .= ' '.__(':v1 taken out of stock.', ['v1' => -$r['stock_qty']]);
        }
        if ($r['refunded'] > 0) {
            $msg .= ' '.__(':v1 paid above the new total was refunded.', ['v1' => number_format($r['refunded'], 2)]);
        }

        return redirect()->back()->with('success', $msg);
    }
}
