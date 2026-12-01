<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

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
    public function destroy($id)
    {
        $businessid = $this->businessId();

        $detail = TransactionDetail::forBusiness($businessid)->findOrFail($id);
        // Phase 3: removing a purchase line edits the purchase; removing a sale line reverses part of the sale.
        $this->requirePermission(\App\Support\Legacy\TransactionTypes::normalise($detail->type) === 'purchase' ? 'purchases.update' : 'sales.refund');
        $transid = $detail->transid;

        $newTotal = DB::transaction(function () use ($detail, $businessid, $transid) {
            $detail->delete();

            $newTotal = TransactionDetail::forBusiness($businessid)
                ->where('transid', $transid)
                ->sum('total_amount');

            Transaction::forBusiness($businessid)
                ->where('transid', $transid)
                ->update([
                    'amounttotal' => $newTotal,
                    'amountpaid' => $newTotal,
                ]);

            return $newTotal;
        });

        app(AuditLogger::class)->log('transaction.line_deleted', $detail, $detail->toArray(), ['transid' => $transid, 'new_total' => $newTotal]);

        return redirect()
            ->back()
            ->with('success', __('Item deleted and total updated successfully.'));
    }
}
