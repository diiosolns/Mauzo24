<?php

namespace App\Services\Purchases;

use App\Models\Customer;
use App\Models\Operations\GoodsReceipt;
use App\Models\Operations\GoodsReceiptLine;
use App\Models\Operations\PurchaseOrder;
use App\Models\Operations\PurchaseOrderLine;
use App\Models\Operations\StockMovement;
use App\Models\Operations\TransactionPayment;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\DocumentPayments;
use App\Services\Finance\TransactionNumber;
use App\Services\Inventory\StockLedger;
use App\Services\Operations\DocumentNumbers;
use App\Support\Legacy\TransactionTypes;
use App\Support\Operations\DocumentStatus;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Purchasing (Phase 5): purchase orders → goods receipts (partial deliveries)
 * → supplier invoices (legacy purchase documents, so reports and analytics
 * keep working) → supplier payments, returns to supplier and payables.
 *
 *   supplier invoice  type Purchase, category Bill,   positive, external_ref = supplier's invoice no.
 *   debit note        type Purchase, category Return, negative, reference_transid → invoice
 */
class PurchaseService
{
    public function __construct(
        private StockLedger $stock,
        private DocumentPayments $payments,
        private DocumentNumbers $numbers,
        private AuditLogger $audit,
    ) {}

    public function supplier(string $businessid, int $supplierId): Customer
    {
        return Customer::where('businessid', $businessid)->where('type', 'Supplier')->find($supplierId)
            ?? throw new RuntimeException(__('Supplier not found.'));
    }

    /**
     * @param  array<int, array{product_id: int, qty: float, unit_cost: float}>  $lines
     */
    public function createOrder(string $businessid, int $supplierId, array $lines, array $meta, User $user): PurchaseOrder
    {
        $supplier = $this->supplier($businessid, $supplierId);
        if (! $lines) {
            throw new RuntimeException(__('Add at least one product to the order.'));
        }
        $products = Product::where('businessid', $businessid)->whereIn('id', collect($lines)->pluck('product_id'))->get()->keyBy('id');

        return DB::transaction(function () use ($businessid, $supplier, $lines, $meta, $user, $products) {
            $po = PurchaseOrder::create([
                'businessid' => $businessid, 'po_number' => DocumentNumbers::placeholder(), 'supplier_id' => $supplier->id,
                'location_id' => $meta['location_id'] ?? null, 'status' => ($meta['submit'] ?? true) ? 'ordered' : 'draft',
                'order_date' => $meta['order_date'] ?? now()->toDateString(), 'expected_date' => $meta['expected_date'] ?? null,
                'notes' => $meta['notes'] ?? null, 'user_id' => $user->id, 'ordered_at' => ($meta['submit'] ?? true) ? now() : null,
            ]);
            $this->numbers->assign($po, 'po_number', 'PO');
            $total = 0.0;
            foreach ($lines as $l) {
                $product = $products[$l['product_id']] ?? throw new RuntimeException(__('Product not found in this business.'));
                if ((float) $l['qty'] <= 0 || (float) $l['unit_cost'] < 0) {
                    throw new RuntimeException("Enter a positive quantity and cost for {$product->name}.");
                }
                PurchaseOrderLine::create(['purchase_order_id' => $po->id, 'product_id' => $product->id, 'description' => $product->name,
                    'qty_ordered' => (float) $l['qty'], 'unit_cost' => (float) $l['unit_cost']]);
                $total += (float) $l['qty'] * (float) $l['unit_cost'];
            }
            $po->update(['total' => round($total, 2)]);
            $this->audit->log('purchase_order.created', $po, new: $po->only(['po_number', 'supplier_id', 'status', 'total']));

            return $po->fresh('lines');
        });
    }

    public function submitOrder(PurchaseOrder $po): PurchaseOrder
    {
        if ($po->status !== 'draft') {
            throw new RuntimeException(__('Only draft orders can be submitted.'));
        }
        $po->update(['status' => 'ordered', 'ordered_at' => now()]);
        $this->audit->log('purchase_order.ordered', $po);

        return $po;
    }

    public function cancelOrder(PurchaseOrder $po, string $reason): PurchaseOrder
    {
        if (! in_array($po->status, ['draft', 'ordered'], true) || $po->lines()->where('qty_received', '>', 0)->exists()) {
            throw new RuntimeException(__('Orders with received goods cannot be cancelled; close the remaining quantity instead.'));
        }
        $po->update(['status' => 'cancelled', 'cancelled_at' => now(), 'notes' => trim(($po->notes ? $po->notes."\n" : '').'Cancelled: '.$reason)]);
        $this->audit->log('purchase_order.cancelled', $po, meta: ['reason' => $reason]);

        return $po;
    }

    /** Stop expecting the rest of a partially received order. */
    public function closeOrder(PurchaseOrder $po): PurchaseOrder
    {
        if ($po->status !== 'partially_received') {
            throw new RuntimeException(__('Only partially received orders can be closed.'));
        }
        $po->update(['status' => 'received']);
        $this->audit->log('purchase_order.closed_short', $po);

        return $po;
    }

    /**
     * Receive goods (against an order or directly) → stock in + supplier invoice.
     *
     * @param  array<int, array{product_id: int, qty: float, unit_cost: float, purchase_order_line_id?: int|null, batch_no?: string|null, expiry_date?: string|null}>  $lines
     * @param  array{supplier_invoice_no?: string|null, received_date?: string|null, due_date?: string|null, location_id?: int|null, notes?: string|null, payment?: array|null}  $meta
     */
    public function receive(string $businessid, int $supplierId, array $lines, array $meta, User $user, ?PurchaseOrder $po = null): GoodsReceipt
    {
        $supplier = $this->supplier($businessid, $supplierId);
        $lines = array_values(array_filter($lines, fn ($l) => (float) ($l['qty'] ?? 0) > 0));
        if (! $lines) {
            throw new RuntimeException(__('Enter the quantity received for at least one product.'));
        }

        return DB::transaction(function () use ($businessid, $supplier, $lines, $meta, $user, $po) {
            if ($po) {
                $po = PurchaseOrder::where('businessid', $businessid)->whereKey($po->id)->lockForUpdate()->firstOrFail();
                if (! in_array($po->status, ['ordered', 'partially_received'], true)) {
                    throw new RuntimeException(__('Goods can only be received against an open (ordered) purchase order.'));
                }
                if ((int) $po->supplier_id !== $supplier->id) {
                    throw new RuntimeException(__('The supplier does not match the purchase order.'));
                }
            }
            // A full timestamp (like sales), so date-range filters behave the same on every database.
            $received = isset($meta['received_date']) ? \Carbon\Carbon::parse($meta['received_date'])->setTimeFrom(now()) : now();
            $grn = GoodsReceipt::create([
                'businessid' => $businessid, 'grn_number' => DocumentNumbers::placeholder(), 'purchase_order_id' => $po?->id, 'supplier_id' => $supplier->id,
                'location_id' => $meta['location_id'] ?? $po?->location_id, 'supplier_invoice_no' => $meta['supplier_invoice_no'] ?? null,
                'received_date' => $received, 'notes' => $meta['notes'] ?? null, 'user_id' => $user->id,
            ]);
            $this->numbers->assign($grn, 'grn_number', 'GRN');

            $bill = Transaction::create([
                'businessid' => $businessid, 'transid' => TransactionNumber::PLACEHOLDER, 'transname' => 'Purchases', 'qnty' => 0, 'unit' => '',
                'amounttotal' => 0, 'amountpaid' => 0, 'tax' => 0, 'itemid' => 0, 'productid' => 0, 'userid' => $user->id, 'customerid' => $supplier->id,
                'type' => TransactionTypes::PURCHASE, 'category' => 'Bill', 'payment' => 'Pending', 'approval' => 'Accepted', 'delivery' => 'Done',
                'remarks' => trim('Goods received '.$grn->grn_number.($po ? ' against '.$po->po_number : '').(! empty($meta['notes']) ? ' · '.$meta['notes'] : '')),
                'status' => DocumentStatus::CLOSED, 'transdate' => $received,
                'duedate' => $meta['due_date'] ?? ($supplier->payment_terms_days ? \Carbon\Carbon::parse($received)->addDays((int) $supplier->payment_terms_days)->toDateString() : $received),
                'source' => $po ? 'purchase_order' : 'goods_receipt', 'external_ref' => $meta['supplier_invoice_no'] ?? null,
                'location_id' => $grn->location_id, 'approved_by' => $user->id, 'approved_at' => now(),
            ]);
            TransactionNumber::assign($bill, 'transid');

            $total = 0.0;
            foreach ($lines as $l) {
                $product = Product::where('businessid', $businessid)->find($l['product_id']) ?? throw new RuntimeException(__('Product not found in this business.'));
                $qty = round((float) $l['qty'], 4);
                $cost = round((float) $l['unit_cost'], 4);
                $poLine = null;
                if ($po) {
                    $poLine = PurchaseOrderLine::where('purchase_order_id', $po->id)->where('id', $l['purchase_order_line_id'] ?? 0)->lockForUpdate()->first();
                    if (! $poLine || (int) $poLine->product_id !== (int) $product->id) {
                        throw new RuntimeException("{$product->name} is not on purchase order {$po->po_number}.");
                    }
                    if ($qty > $poLine->outstanding() + 1e-9) {
                        throw new RuntimeException("Only {$poLine->outstanding()} of {$product->name} is still outstanding on {$po->po_number}.");
                    }
                    $poLine->update(['qty_received' => round((float) $poLine->qty_received + $qty, 4)]);
                }
                GoodsReceiptLine::create(['goods_receipt_id' => $grn->id, 'purchase_order_line_id' => $poLine?->id, 'product_id' => $product->id,
                    'qty' => $qty, 'unit_cost' => $cost, 'batch_no' => $l['batch_no'] ?? null, 'expiry_date' => $l['expiry_date'] ?? null]);
                $lineTotal = round($qty * $cost, 2);
                TransactionDetail::create(['businessid' => $businessid, 'userid' => $user->id, 'transid' => $bill->transid, 'itemid' => $product->id,
                    'name' => $product->name, 'qnty' => $qty, 'unit_cost' => $cost, 'total_amount' => $lineTotal, 'material_cost' => $lineTotal, 'profit_bex' => 0,
                    'type' => TransactionTypes::DETAIL_PURCHASE, 'status' => 'Active', 'transdate' => $received, 'unit_price' => $cost]);
                if ($product->cat !== 'Service') {
                    $this->stock->receive($product, $qty, $cost, 'purchase', 'purchase', $bill->transid, [
                        'location_id' => $grn->location_id, 'batch_no' => $l['batch_no'] ?? null, 'expiry_date' => $l['expiry_date'] ?? null,
                        'note' => $grn->grn_number.($po ? ' · '.$po->po_number : ''),
                    ]);
                }
                $total += $lineTotal;
            }
            $bill->update(['amounttotal' => round($total, 2)]);
            $grn->update(['transid' => $bill->transid, 'total' => round($total, 2)]);

            if ($po) {
                $open = PurchaseOrderLine::where('purchase_order_id', $po->id)->get()->contains(fn ($pl) => $pl->outstanding() > 1e-9);
                $po->update(['status' => $open ? 'partially_received' : 'received']);
            }
            if (! empty($meta['payment']['amount'])) {
                $this->payments->record($bill->fresh(), $meta['payment']);
                $this->syncFlag($bill->fresh());
            }
            $this->audit->log('goods.received', $grn, new: ['grn' => $grn->grn_number, 'bill' => $bill->transid, 'total' => $total, 'po' => $po?->po_number]);

            return $grn->fresh(['lines', 'supplier']);
        });
    }

    /** Pay one supplier invoice. */
    public function payBill(Transaction $bill, array $payment): TransactionPayment
    {
        return DB::transaction(function () use ($bill, $payment) {
            if (TransactionTypes::normalise($bill->type) !== 'purchase' || $bill->category === DocumentStatus::RETURN || ! DocumentStatus::isPosted($bill->status)) {
                throw new RuntimeException(__('Payments can only be made against an active supplier invoice.'));
            }
            $pmt = $this->payments->record($bill, $payment);
            $this->syncFlag($bill->fresh());

            return $pmt;
        });
    }

    /** Pay a supplier and allocate to their oldest open invoices. */
    public function paySupplier(string $businessid, Customer $supplier, float $amount, array $payment): array
    {
        return DB::transaction(function () use ($businessid, $supplier, $amount, $payment) {
            $open = $this->openBills($businessid, $supplier->id);
            $owed = round($open->sum(fn ($b) => (float) $b->amounttotal - (float) $b->amountpaid), 2);
            if ($amount <= 0 || $amount > $owed + 0.009) {
                throw new RuntimeException(__('Enter an amount up to the :v1 owed to :v2.', ['v1' => number_format($owed,2), 'v2' => $supplier->name]));
            }
            $left = round($amount, 2);
            $made = [];
            foreach ($open as $bill) {
                if ($left <= 0) {
                    break;
                }
                $part = min(round((float) $bill->amounttotal - (float) $bill->amountpaid, 2), $left);
                $made[] = $this->payBill($bill, $payment + ['amount' => $part]);
                $left = round($left - $part, 2);
            }

            return $made;
        });
    }

    /**
     * Return goods to the supplier (debit note): stock out at the original cost.
     *
     * @param  array<int|string, float>  $quantities  trans_detail id => qty
     * @param  array{method: string, account_id?: int|null}|null  $refund  money received back; null = credit with the supplier
     */
    public function returnToSupplier(Transaction $bill, array $quantities, User $user, string $reason, ?array $refund = null): Transaction
    {
        return DB::transaction(function () use ($bill, $quantities, $user, $reason, $refund) {
            $bill = Transaction::where('businessid', $bill->businessid)->whereKey($bill->id)->lockForUpdate()->firstOrFail();
            if (TransactionTypes::normalise($bill->type) !== 'purchase' || $bill->category === DocumentStatus::RETURN || ! DocumentStatus::isPosted($bill->status)) {
                throw new RuntimeException(__('Returns can only be made against an active supplier invoice.'));
            }
            $lines = TransactionDetail::where('businessid', $bill->businessid)->where('transid', $bill->transid)->lockForUpdate()->get()->keyBy('id');
            $debit = Transaction::create([
                'businessid' => $bill->businessid, 'transid' => TransactionNumber::PLACEHOLDER, 'transname' => 'Purchase return', 'qnty' => 0, 'unit' => '',
                'amounttotal' => 0, 'amountpaid' => 0, 'tax' => 0, 'itemid' => 0, 'productid' => 0, 'userid' => $user->id, 'customerid' => $bill->customerid,
                'type' => TransactionTypes::PURCHASE, 'category' => DocumentStatus::RETURN, 'payment' => 'Paid', 'approval' => 'Accepted', 'delivery' => 'Done',
                'remarks' => $reason, 'status' => DocumentStatus::CLOSED, 'transdate' => now(), 'duedate' => now(), 'source' => 'purchase_return',
                'reference_transid' => $bill->transid, 'location_id' => $bill->location_id, 'approved_by' => $user->id, 'approved_at' => now(),
            ]);
            TransactionNumber::assign($debit, 'transid');
            $total = 0.0;
            foreach ($quantities as $lineId => $qty) {
                $qty = round((float) $qty, 4);
                if ($qty <= 0) {
                    continue;
                }
                $line = $lines[$lineId] ?? throw new RuntimeException(__('Line not found on this invoice.'));
                $available = (float) $line->qnty - (float) $line->returned_qty;
                if ($qty > $available + 1e-9) {
                    throw new RuntimeException(__('Only :v1 of :v2 can still be returned.', ['v1' => $available, 'v2' => $line->name]));
                }
                $unitCost = (float) $line->qnty > 0 ? (float) $line->total_amount / (float) $line->qnty : 0;
                $amount = round($qty * $unitCost, 2);
                TransactionDetail::create(['businessid' => $bill->businessid, 'userid' => $user->id, 'transid' => $debit->transid, 'itemid' => $line->itemid,
                    'name' => $line->name, 'qnty' => -$qty, 'unit_cost' => $unitCost, 'total_amount' => -$amount, 'material_cost' => -$amount, 'profit_bex' => 0,
                    'type' => $line->type, 'status' => 'Active', 'transdate' => $debit->transdate, 'reference_line_id' => $line->id]);
                $line->forceFill(['returned_qty' => round((float) $line->returned_qty + $qty, 4)])->save();
                $product = Product::where('businessid', $bill->businessid)->find($line->itemid);
                if ($product && $product->cat !== 'Service') {
                    $this->stock->issue($product, $qty, 'purchase_return', 'purchase_return', $debit->transid,
                        ['unit_cost' => $unitCost, 'location_id' => $bill->location_id, 'note' => 'Returned to supplier · #'.$bill->transid]);
                }
                $total += $amount;
            }
            if ($total <= 0) {
                throw new RuntimeException(__('Choose at least one item to return.'));
            }
            $debit->update(['amounttotal' => -round($total, 2)]);
            if ($refund) {
                $this->payments->record($debit->fresh(), ['method' => $refund['method'], 'amount' => $total, 'account_id' => $refund['account_id'] ?? null, 'notes' => 'Refund from supplier']);
            }
            $this->audit->log('purchase.returned', $debit, new: ['bill' => $bill->transid, 'amount' => -$total], meta: ['reason' => $reason]);

            return $debit->fresh();
        });
    }

    /** Cancel a supplier invoice that has no payments or returns: stock goes back out. */
    public function cancelBill(Transaction $bill, User $user, string $reason): Transaction
    {
        return DB::transaction(function () use ($bill, $user, $reason) {
            $bill = Transaction::where('businessid', $bill->businessid)->whereKey($bill->id)->lockForUpdate()->firstOrFail();
            if (! DocumentStatus::isPosted($bill->status) || $bill->category === DocumentStatus::RETURN) {
                throw new RuntimeException(__('This invoice is not active.'));
            }
            if (TransactionPayment::where('businessid', $bill->businessid)->where('transid', $bill->transid)->where('status', 'active')->exists()
                || Transaction::where('businessid', $bill->businessid)->where('reference_transid', $bill->transid)->where('status', DocumentStatus::CLOSED)->exists()) {
                throw new RuntimeException(__('Reverse the payments and returns on this invoice before cancelling it.'));
            }
            if (StockMovement::where('businessid', $bill->businessid)->where('reference_type', 'purchase')->where('reference_id', $bill->transid)->exists()) {
                // Taking received stock back out must not make stock negative.
                foreach (StockMovement::where('businessid', $bill->businessid)->where('reference_type', 'purchase')->where('reference_id', $bill->transid)->get() as $m) {
                    $p = Product::find($m->product_id);
                    if ($p && (float) $p->qnty + 1e-9 < $m->quantity) {
                        throw new RuntimeException(__(':v1 from this invoice has already been sold or used; record a return to supplier instead.', ['v1' => $p->name]));
                    }
                }
                $this->stock->reverse($bill->businessid, 'purchase', $bill->transid, 'Supplier invoice #'.$bill->transid.' cancelled');
            }
            GoodsReceipt::where('businessid', $bill->businessid)->where('transid', $bill->transid)->get()->each(function ($grn) {
                foreach ($grn->lines as $gl) {
                    if ($gl->purchase_order_line_id) {
                        PurchaseOrderLine::whereKey($gl->purchase_order_line_id)->decrement('qty_received', (float) $gl->qty);
                    }
                }
                if ($grn->purchase_order_id) {
                    $po = PurchaseOrder::find($grn->purchase_order_id);
                    $any = $po->lines()->where('qty_received', '>', 0)->exists();
                    $po->update(['status' => $any ? 'partially_received' : 'ordered']);
                }
            });
            $bill->forceFill(['status' => DocumentStatus::CANCELLED, 'cancelled_by' => $user->id, 'cancelled_at' => now(), 'cancel_reason' => $reason])->save();
            $this->audit->log('purchase.cancelled', $bill, meta: ['reason' => $reason]);

            return $bill;
        });
    }

    public function openBills(string $businessid, int $supplierId)
    {
        return Transaction::where('businessid', $businessid)->where('customerid', $supplierId)
            ->whereIn('type', TransactionTypes::PURCHASE_ALIASES)->where(fn ($q) => $q->whereNull('category')->orWhere('category', '!=', DocumentStatus::RETURN))
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', [DocumentStatus::PENDING, DocumentStatus::CANCELLED, DocumentStatus::REJECTED, 'Reversed', 'Void', 'Deleted']))
            ->whereColumn('amounttotal', '>', 'amountpaid')->orderByRaw('COALESCE(duedate, transdate)')->orderBy('id')->get();
    }

    /** What the business owes the supplier (unpaid invoices minus unrefunded debit notes). */
    public function supplierBalance(string $businessid, int $supplierId): float
    {
        return round((float) Transaction::where('businessid', $businessid)->where('customerid', $supplierId)
            ->whereIn('type', TransactionTypes::PURCHASE_ALIASES)
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', [DocumentStatus::PENDING, DocumentStatus::CANCELLED, DocumentStatus::REJECTED, 'Reversed', 'Void', 'Deleted']))
            ->selectRaw('COALESCE(SUM(amounttotal - amountpaid), 0) AS b')->value('b'), 2);
    }

    private function syncFlag(Transaction $doc): void
    {
        $flag = (float) $doc->amountpaid + 0.009 >= (float) $doc->amounttotal ? 'Paid' : 'Pending';
        if ($doc->payment !== $flag) {
            $doc->forceFill(['payment' => $flag])->save();
        }
    }
}
