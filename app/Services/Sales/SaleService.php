<?php

namespace App\Services\Sales;

use App\Models\Customer;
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
use App\Services\Operations\BusinessSettings;
use App\Services\Rbac\BusinessAuthorizer;
use App\Support\Legacy\TransactionTypes;
use App\Support\Operations\DocumentStatus;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Sales operations (Phase 5): POS sales, approval, cancellation, returns,
 * exchanges and customer payments. Documents are stored in the legacy
 * `transactions` / `trans_detail` tables so every existing screen, export
 * and the analytics keep working:
 *
 *   sale    type Income, category Invoice, positive amounts
 *   return  type Income, category Return,  negative amounts, reference_transid → original sale
 *
 * Stock goes through StockLedger (reference 'sale' / 'sale_return'), money
 * through DocumentPayments. Everything for one document happens in one
 * database transaction.
 */
class SaleService
{
    public function __construct(
        private StockLedger $stock,
        private DocumentPayments $payments,
        private BusinessSettings $settings,
        private BusinessAuthorizer $authorizer,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array{customer_id?: int|null, location_id?: int|null, items: array<int, array{product_id: int, qty: float, unit_price: float, discount?: float}>,
     *               invoice_discount?: float, payments?: array<int, array{method: string, amount: float, account_id?: int|null, reference?: string|null}>,
     *               due_date?: string|null, transdate?: string|null, remarks?: string|null, source?: string|null, reference_transid?: string|null}  $data
     * @return Transaction status Closed (posted) or Pending (held for approval)
     */
    public function create(string $businessid, array $data, User $user): Transaction
    {
        if (empty($data['items'])) {
            throw new RuntimeException(__('Add at least one item to the sale.'));
        }
        $customerId = (int) ($data['customer_id'] ?? 0);
        $customer = $customerId ? Customer::where('businessid', $businessid)->where('type', 'Customer')->find($customerId) : null;
        if ($customerId && ! $customer) {
            throw new RuntimeException(__('Customer not found.'));
        }

        $products = Product::where('businessid', $businessid)->whereIn('id', collect($data['items'])->pluck('product_id'))->get()->keyBy('id');
        $lines = [];
        foreach (array_values($data['items']) as $i => $item) {
            $product = $products[$item['product_id']] ?? throw new RuntimeException(__('Product not found in this business.'));
            if ((float) $item['qty'] <= 0) {
                throw new RuntimeException(__('Quantity for :v1 must be greater than zero.', ['v1' => $product->name]));
            }
            $lines[$i] = ['qty' => (float) $item['qty'], 'unit_price' => (float) $item['unit_price'], 'discount' => (float) ($item['discount'] ?? 0),
                'tax_exempt' => (bool) $product->tax_exempt, 'product' => $product];
        }
        $s = $this->settings->all($businessid);
        $priced = SalePricing::calculate($lines, (float) ($data['invoice_discount'] ?? 0), (bool) $s['tax.enabled'], (float) $s['tax.rate'], (bool) $s['tax.prices_include_tax']);

        $payments = collect($data['payments'] ?? [])->filter(fn ($p) => (float) ($p['amount'] ?? 0) > 0)->values();
        $paid = round($payments->sum('amount'), 2);
        if ($paid > $priced['total'] + 0.009) {
            // Cash tendered above the total is change handed back; an exchange credit larger than
            // the new sale stays on the customer's account. Neither is a payment.
            $excess = round($paid - $priced['total'], 2);
            foreach (['credit_note', 'cash'] as $method) {
                $payments = $payments->map(function ($p) use (&$excess, $method) {
                    if ($excess > 0 && $p['method'] === $method) {
                        $cut = min($excess, (float) $p['amount']);
                        $p['amount'] = round((float) $p['amount'] - $cut, 2);
                        $excess = round($excess - $cut, 2);
                    }

                    return $p;
                });
            }
            $payments = $payments->filter(fn ($p) => $p['amount'] > 0)->values();
            if ($excess > 0.009) {
                throw new RuntimeException(__('Non-cash payments exceed the sale total.'));
            }
            $paid = round($payments->sum('amount'), 2);
        }
        $credit = round($priced['total'] - $paid, 2);
        if ($credit > 0.009 && ! $customer) {
            throw new RuntimeException(__('Credit sales (not fully paid) need a registered customer.'));
        }

        // Approval rules (users with sales.approve are never held).
        $reasons = [];
        $canApprove = $this->authorizer->has($user, 'sales.approve', $businessid);
        if ($priced['discount_percent'] > (float) $s['sales.max_discount_percent'] + 1e-9) {
            $reasons[] = 'discount of '.$priced['discount_percent'].'% exceeds the '.$s['sales.max_discount_percent'].'% limit';
        }
        if ($credit > 0.009) {
            if ($s['sales.approve_all_credit']) {
                $reasons[] = 'credit sales require approval';
            }
            $limit = $customer?->credit_limit;
            if ($limit !== null && $this->customerBalance($businessid, $customer->id) + $credit > (float) $limit + 0.009) {
                if ($s['sales.credit_limit_action'] === 'block' && ! $canApprove) {
                    throw new RuntimeException(__('This sale would take :v1 over their credit limit of :v2.', ['v1' => $customer->name, 'v2' => number_format((float)$limit)]));
                }
                $reasons[] = 'credit limit of '.number_format((float) $limit).' exceeded';
            }
        }
        $pending = $reasons && ! $canApprove;

        return DB::transaction(function () use ($businessid, $data, $user, $customer, $lines, $priced, $payments, $credit, $pending, $reasons) {
            $transdate = isset($data['transdate']) ? \Carbon\Carbon::parse($data['transdate']) : now();
            $sale = Transaction::create([
                'businessid' => $businessid, 'transid' => TransactionNumber::PLACEHOLDER, 'transname' => 'Sales', 'qnty' => 0, 'unit' => '',
                'amounttotal' => $priced['total'], 'amountpaid' => 0, 'tax' => $priced['tax'], 'discount' => $priced['discount'],
                'itemid' => 0, 'productid' => 0, 'userid' => $user->id, 'customerid' => $customer?->id ?? 0,
                'type' => TransactionTypes::SALE, 'category' => 'Invoice', 'payment' => $credit > 0.009 ? 'Pending' : 'Paid',
                'approval' => $pending ? 'Pending' : 'Accepted', 'delivery' => 'Done',
                'remarks' => trim(($data['remarks'] ?? '').($pending ? ' [Held for approval: '.implode('; ', $reasons).']' : '')) ?: null,
                'status' => $pending ? DocumentStatus::PENDING : DocumentStatus::CLOSED,
                'transdate' => $transdate, 'duedate' => $data['due_date'] ?? ($customer?->payment_terms_days ? $transdate->copy()->addDays((int) $customer->payment_terms_days) : $transdate),
                'source' => $data['source'] ?? 'pos', 'location_id' => $data['location_id'] ?? null,
                'reference_transid' => $data['reference_transid'] ?? null,
                'approved_by' => $pending ? null : $user->id, 'approved_at' => $pending ? null : now(),
            ]);
            TransactionNumber::assign($sale, 'transid');

            foreach ($lines as $i => $l) {
                /** @var Product $product */
                $product = $l['product'];
                $p = $priced['lines'][$i];
                $cost = $product->cat === 'Service' ? 0.0 : round($l['qty'] * StockLedger::averageCost($product), 2);
                TransactionDetail::create([
                    'businessid' => $businessid, 'userid' => $user->id, 'transid' => $sale->transid, 'itemid' => $product->id, 'name' => $product->name,
                    'qnty' => $l['qty'], 'unit_cost' => $l['qty'] > 0 ? round($p['revenue'] / $l['qty'], 4) : 0, 'total_amount' => $p['revenue'],
                    'material_cost' => $cost, 'profit_bex' => round($p['revenue'] - $cost, 2), 'type' => TransactionTypes::DETAIL_PRODUCT_SALE,
                    'status' => 'Active', 'transdate' => $sale->transdate,
                    'unit_price' => $l['unit_price'], 'discount_amount' => $p['discount'], 'tax_amount' => $p['tax'],
                ]);
            }
            if (! $pending) {
                $this->postStock($sale);
            }
            foreach ($payments as $pmt) {
                $this->payments->record($sale, $pmt + ['paid_at' => $sale->transdate]);
            }
            $sale->refresh();
            $this->syncPaymentFlag($sale);
            $this->audit->log($pending ? 'sale.held' : 'sale.created', $sale, new: $sale->only(['transid', 'amounttotal', 'amountpaid', 'discount', 'tax', 'customerid', 'status']),
                meta: $pending ? ['reasons' => $reasons] : []);

            return $sale->fresh();
        });
    }

    public function approve(Transaction $sale, User $user): Transaction
    {
        return DB::transaction(function () use ($sale, $user) {
            $sale = $this->lockDoc($sale);
            if ($sale->status !== DocumentStatus::PENDING) {
                throw new RuntimeException(__('Only sales awaiting approval can be approved.'));
            }
            $this->postStock($sale);
            $sale->forceFill(['status' => DocumentStatus::CLOSED, 'approval' => 'Accepted', 'approved_by' => $user->id, 'approved_at' => now()])->save();
            $this->audit->log('sale.approved', $sale, ['status' => DocumentStatus::PENDING], ['status' => DocumentStatus::CLOSED]);

            return $sale;
        });
    }

    public function reject(Transaction $sale, User $user, string $reason): Transaction
    {
        return DB::transaction(function () use ($sale, $user, $reason) {
            $sale = $this->lockDoc($sale);
            if ($sale->status !== DocumentStatus::PENDING) {
                throw new RuntimeException(__('Only sales awaiting approval can be rejected.'));
            }
            $refunded = $this->payments->reverseAll($sale, 'Sale rejected');
            $sale->forceFill(['status' => DocumentStatus::REJECTED, 'approval' => 'Rejected', 'cancelled_by' => $user->id, 'cancelled_at' => now(), 'cancel_reason' => $reason])->save();
            $this->audit->log('sale.rejected', $sale, ['status' => DocumentStatus::PENDING], ['status' => DocumentStatus::REJECTED], meta: ['reason' => $reason, 'refunded' => $refunded]);

            return $sale;
        });
    }

    /**
     * Cancel a posted sale: stock comes back, payments are reversed (refunded),
     * the document stays with status Cancelled for audit.
     */
    public function cancel(Transaction $sale, User $user, string $reason): Transaction
    {
        return DB::transaction(function () use ($sale, $user, $reason) {
            $sale = $this->lockDoc($sale);
            if (TransactionTypes::normalise($sale->type) !== 'sale' || $sale->category === DocumentStatus::RETURN) {
                throw new RuntimeException(__('Only sales can be cancelled here.'));
            }
            if (! DocumentStatus::isPosted($sale->status)) {
                throw new RuntimeException(__('This sale is not active.'));
            }
            if (Transaction::where('businessid', $sale->businessid)->where('reference_transid', $sale->transid)->where('category', DocumentStatus::RETURN)
                ->whereNotIn('status', [DocumentStatus::CANCELLED, DocumentStatus::REJECTED])->exists()) {
                throw new RuntimeException(__('This sale has returns; process remaining items as a return instead of cancelling.'));
            }
            $this->restock($sale, 'Sale #'.$sale->transid.' cancelled');
            $refunded = $this->payments->reverseAll($sale, 'Sale cancelled');
            $sale->forceFill(['status' => DocumentStatus::CANCELLED, 'cancelled_by' => $user->id, 'cancelled_at' => now(), 'cancel_reason' => $reason])->save();
            $this->audit->log('sale.cancelled', $sale, ['status' => DocumentStatus::CLOSED], ['status' => DocumentStatus::CANCELLED], meta: ['reason' => $reason, 'refunded' => $refunded]);

            return $sale;
        });
    }

    /**
     * Return goods from a posted sale (credit note).
     *
     * @param  array<int|string, float>  $quantities  trans_detail id => qty returned
     * @param  array{method: string, account_id?: int|null, amount?: float|null}|null  $refund  null = keep as customer credit
     */
    public function createReturn(Transaction $sale, array $quantities, User $user, string $reason, ?array $refund = null, bool $restock = true): Transaction
    {
        return DB::transaction(function () use ($sale, $quantities, $user, $reason, $refund, $restock) {
            $sale = $this->lockDoc($sale);
            if (TransactionTypes::normalise($sale->type) !== 'sale' || $sale->category === DocumentStatus::RETURN || ! DocumentStatus::isPosted($sale->status)) {
                throw new RuntimeException(__('Returns can only be made against an active sale.'));
            }
            $lines = TransactionDetail::where('businessid', $sale->businessid)->where('transid', $sale->transid)->lockForUpdate()->get()->keyBy('id');
            $picked = [];
            foreach ($quantities as $lineId => $qty) {
                $qty = round((float) $qty, 4);
                if ($qty <= 0) {
                    continue;
                }
                $line = $lines[$lineId] ?? throw new RuntimeException(__('Line not found on this sale.'));
                $available = (float) $line->qnty - (float) $line->returned_qty;
                if ($qty > $available + 1e-9) {
                    throw new RuntimeException(__('Only :v1 of :v2 can still be returned.', ['v1' => $available, 'v2' => $line->name]));
                }
                $picked[] = [$line, $qty];
            }
            if (! $picked) {
                throw new RuntimeException(__('Choose at least one item to return.'));
            }

            $return = Transaction::create([
                'businessid' => $sale->businessid, 'transid' => TransactionNumber::PLACEHOLDER, 'transname' => 'Sales return', 'qnty' => 0, 'unit' => '',
                'amounttotal' => 0, 'amountpaid' => 0, 'tax' => 0, 'discount' => 0, 'itemid' => 0, 'productid' => 0, 'userid' => $user->id,
                'customerid' => $sale->customerid, 'type' => TransactionTypes::SALE, 'category' => DocumentStatus::RETURN, 'payment' => 'Paid',
                'approval' => 'Accepted', 'delivery' => 'Done', 'remarks' => $reason, 'status' => DocumentStatus::CLOSED,
                'transdate' => now(), 'duedate' => now(), 'source' => 'return', 'reference_transid' => $sale->transid, 'location_id' => $sale->location_id,
                'approved_by' => $user->id, 'approved_at' => now(),
            ]);
            TransactionNumber::assign($return, 'transid');

            $total = 0.0;
            $tax = 0.0;
            foreach ($picked as [$line, $qty]) {
                $share = $qty / (float) $line->qnty;
                $revenue = round((float) $line->total_amount * $share, 2);
                $lineTax = round((float) $line->tax_amount * $share, 2);
                $cost = round((float) $line->material_cost * $share, 2);
                TransactionDetail::create([
                    'businessid' => $sale->businessid, 'userid' => $user->id, 'transid' => $return->transid, 'itemid' => $line->itemid, 'name' => $line->name,
                    'qnty' => -$qty, 'unit_cost' => $line->unit_cost, 'total_amount' => -$revenue, 'material_cost' => -$cost, 'profit_bex' => -round($revenue - $cost, 2),
                    // Keep product vs service classification explicit on the credit note.
                    'type' => (in_array($line->type, ['Sale', 'Sales', 'sale', 'sales'], true) || $sale->category !== 'Invoice') ? TransactionTypes::DETAIL_PRODUCT_SALE : TransactionTypes::DETAIL_SERVICE,
                    'status' => 'Active', 'transdate' => $return->transdate, 'unit_price' => $line->unit_price,
                    'discount_amount' => $line->discount_amount ? -round((float) $line->discount_amount * $share, 2) : null, 'tax_amount' => -$lineTax,
                    'reference_line_id' => $line->id,
                ]);
                $line->forceFill(['returned_qty' => round((float) $line->returned_qty + $qty, 4)])->save();
                $product = Product::where('businessid', $sale->businessid)->find($line->itemid);
                if ($restock && $product && $product->cat !== 'Service') {
                    $unitCost = $qty > 0 ? $cost / $qty : 0;
                    $this->stock->receive($product, $qty, $unitCost, 'sale_return', 'sale_return', $return->transid,
                        ['location_id' => $sale->location_id, 'note' => 'Return from sale #'.$sale->transid]);
                } elseif (! $restock && $product && $product->cat !== 'Service') {
                    // Damaged on return: comes back and is written off in one auditable pair.
                    $unitCost = $qty > 0 ? $cost / $qty : 0;
                    $this->stock->receive($product, $qty, $unitCost, 'sale_return', 'sale_return', $return->transid, ['note' => 'Return from sale #'.$sale->transid]);
                    $this->stock->issue($product, $qty, 'damaged', 'sale_return', $return->transid, ['note' => 'Returned damaged', 'unit_cost' => $unitCost]);
                }
                $total += $revenue + $lineTax;
                $tax += $lineTax;
            }
            $return->forceFill(['amounttotal' => -round($total, 2), 'tax' => -round($tax, 2)])->save();

            if ($refund) {
                $amount = round(min((float) ($refund['amount'] ?? $total), $total), 2);
                if ($amount > 0) {
                    $this->payments->record($return, ['method' => $refund['method'], 'amount' => $amount, 'account_id' => $refund['account_id'] ?? null, 'notes' => 'Refund']);
                }
            }
            $return->refresh();
            $this->audit->log('sale.returned', $return, new: ['original' => $sale->transid, 'amount' => $return->amounttotal, 'refunded' => -(float) $return->amountpaid], meta: ['reason' => $reason]);

            return $return;
        });
    }

    /**
     * Price adjustment credit note (no goods move): reduces what the customer
     * owes on a posted sale. Amounts include tax; tax is split in the same
     * proportion as on the original sale.
     *
     * @param  array<int, array{description: string, amount: float}>  $lines
     */
    public function createAdjustment(Transaction $sale, array $lines, User $user, string $reason): Transaction
    {
        return DB::transaction(function () use ($sale, $lines, $user, $reason) {
            $sale = $this->lockDoc($sale);
            if (TransactionTypes::normalise($sale->type) !== 'sale' || $sale->category === DocumentStatus::RETURN || ! DocumentStatus::isPosted($sale->status)) {
                throw new RuntimeException(__('Credit notes can only be issued against an active sale.'));
            }
            $lines = array_values(array_filter($lines, fn ($l) => round((float) ($l['amount'] ?? 0), 2) > 0));
            if (! $lines) {
                throw new RuntimeException(__('Enter at least one credit amount.'));
            }
            $total = round(array_sum(array_map(fn ($l) => (float) $l['amount'], $lines)), 2);
            $credited = $this->creditedAmount($sale);
            if ($total > round((float) $sale->amounttotal - $credited, 2) + 0.009) {
                throw new RuntimeException(__('Credit of :v1 is more than the :v2 still creditable on #:v3.', ['v1' => number_format($total,2), 'v2' => number_format(max(0,(float)$sale->amounttotal-$credited),2), 'v3' => $sale->transid]));
            }
            $taxShare = (float) $sale->amounttotal > 0 ? (float) $sale->tax / (float) $sale->amounttotal : 0.0;

            $return = Transaction::create([
                'businessid' => $sale->businessid, 'transid' => TransactionNumber::PLACEHOLDER, 'transname' => 'Credit note', 'qnty' => 0, 'unit' => '',
                'amounttotal' => -$total, 'amountpaid' => 0, 'tax' => -round($total * $taxShare, 2), 'discount' => 0, 'itemid' => 0, 'productid' => 0, 'userid' => $user->id,
                'customerid' => $sale->customerid, 'type' => TransactionTypes::SALE, 'category' => DocumentStatus::RETURN, 'payment' => 'Paid',
                'approval' => 'Accepted', 'delivery' => 'Done', 'remarks' => $reason, 'status' => DocumentStatus::CLOSED,
                'transdate' => now(), 'duedate' => now(), 'source' => 'adjustment', 'reference_transid' => $sale->transid, 'location_id' => $sale->location_id,
                'approved_by' => $user->id, 'approved_at' => now(),
            ]);
            TransactionNumber::assign($return, 'transid');
            foreach ($lines as $l) {
                $amount = round((float) $l['amount'], 2);
                $lineTax = round($amount * $taxShare, 2);
                TransactionDetail::create([
                    'businessid' => $sale->businessid, 'userid' => $user->id, 'transid' => $return->transid, 'itemid' => 0, 'name' => mb_substr((string) $l['description'], 0, 100),
                    'qnty' => -1, 'unit_cost' => round($amount - $lineTax, 2), 'total_amount' => -round($amount - $lineTax, 2), 'material_cost' => 0, 'profit_bex' => -round($amount - $lineTax, 2),
                    'type' => TransactionTypes::DETAIL_SERVICE, 'status' => 'Active', 'transdate' => $return->transdate,
                    'unit_price' => $amount, 'tax_amount' => -$lineTax,
                ]);
            }
            $this->audit->log('sale.credit_adjustment', $return, new: ['original' => $sale->transid, 'amount' => -$total], meta: ['reason' => $reason]);

            return $return->fresh();
        });
    }

    /**
     * Apply the unused value of a credit note (Return) to the balance of a sale,
     * like an exchange does: a credit_note payment on the sale and the matching
     * application on the credit note. Returns the amount applied.
     */
    public function applyCredit(Transaction $return, Transaction $sale): float
    {
        return DB::transaction(function () use ($return, $sale) {
            $return = $this->lockDoc($return);
            $sale = $this->lockDoc($sale);
            $available = round(-(float) $return->amounttotal + (float) $return->amountpaid, 2);   // amountpaid is ≤ 0 on returns
            $due = round((float) $sale->amounttotal - (float) $sale->amountpaid, 2);
            $apply = round(min($available, $due), 2);
            if ($apply <= 0.009 || ! DocumentStatus::isPosted($sale->status)) {
                return 0.0;
            }
            $this->payments->record($sale, ['method' => 'credit_note', 'amount' => $apply, 'reference' => $return->transid, 'notes' => 'Credit note applied']);
            $this->payments->record($return, ['method' => 'credit_note', 'amount' => $apply, 'reference' => $sale->transid, 'notes' => 'Applied to #'.$sale->transid]);
            $this->syncPaymentFlag($sale->fresh());

            return $apply;
        });
    }

    /**
     * Cancel a credit note (Return): credit applied to the original sale is
     * withdrawn, refunds are reversed, returned goods leave stock again and the
     * returned quantities on the sale lines are released. Kept with status Cancelled.
     */
    public function cancelCredit(Transaction $return, User $user, string $reason): Transaction
    {
        return DB::transaction(function () use ($return, $user, $reason) {
            $return = $this->lockDoc($return);
            if ($return->category !== DocumentStatus::RETURN || TransactionTypes::normalise($return->type) !== 'sale') {
                throw new RuntimeException(__('Only sales credit notes can be cancelled here.'));
            }
            if (! DocumentStatus::isPosted($return->status)) {
                throw new RuntimeException(__('This credit note is not active.'));
            }
            // Credit applied to other sales (exchange or invoice settlement).
            TransactionPayment::where('businessid', $return->businessid)->where('method', 'credit_note')->where('reference', $return->transid)
                ->where('status', 'active')->where('transid', '!=', $return->transid)->get()
                ->each(function ($p) use ($reason) {
                    $this->payments->reverse($p, 'Credit note cancelled: '.$reason);
                    if ($sale = Transaction::where('businessid', $p->businessid)->where('transid', $p->transid)->first()) {
                        $this->syncPaymentFlag($sale->fresh());
                    }
                });
            $this->payments->reverseAll($return, 'Credit note cancelled: '.$reason);
            if (StockMovement::where('businessid', $return->businessid)->where('reference_type', 'sale_return')->where('reference_id', $return->transid)->exists()) {
                $this->stock->reverse($return->businessid, 'sale_return', $return->transid, 'Credit note #'.$return->transid.' cancelled');
            }
            foreach (TransactionDetail::where('businessid', $return->businessid)->where('transid', $return->transid)->whereNotNull('reference_line_id')->get() as $line) {
                $orig = TransactionDetail::where('businessid', $return->businessid)->whereKey($line->reference_line_id)->lockForUpdate()->first();
                if ($orig) {
                    $orig->forceFill(['returned_qty' => max(0, round((float) $orig->returned_qty + (float) $line->qnty, 4))])->save();   // line qnty is negative
                }
            }
            $return->forceFill(['status' => DocumentStatus::CANCELLED, 'cancelled_by' => $user->id, 'cancelled_at' => now(), 'cancel_reason' => $reason])->save();
            $this->audit->log('sale.credit_cancelled', $return, ['status' => DocumentStatus::CLOSED], ['status' => DocumentStatus::CANCELLED], meta: ['reason' => $reason]);

            return $return;
        });
    }

    /** Total already credited (returns + adjustments, not cancelled) against a sale. */
    public function creditedAmount(Transaction $sale): float
    {
        return round(-(float) Transaction::where('businessid', $sale->businessid)->where('reference_transid', $sale->transid)->where('category', DocumentStatus::RETURN)
            ->whereNotIn('status', [DocumentStatus::CANCELLED, DocumentStatus::REJECTED, 'Reversed', 'Void'])->sum('amounttotal'), 2);
    }

    /**
     * Exchange = return + new sale; the return value pays for the new sale first
     * (credit note), the customer pays any difference.
     *
     * @return array{0: Transaction, 1: Transaction} [return, new sale]
     */
    public function exchange(Transaction $sale, array $returnQuantities, array $newItems, array $extraPayments, User $user, string $reason): array
    {
        return DB::transaction(function () use ($sale, $returnQuantities, $newItems, $extraPayments, $user, $reason) {
            $return = $this->createReturn($sale, $returnQuantities, $user, 'Exchange: '.$reason);
            $credit = round(-(float) $return->amounttotal, 2);
            $new = $this->create($sale->businessid, [
                'customer_id' => $sale->customerid ?: null, 'location_id' => $sale->location_id, 'items' => $newItems,
                'source' => 'exchange', 'reference_transid' => $return->transid, 'remarks' => 'Exchange for return #'.$return->transid,
                'payments' => array_merge([['method' => 'credit_note', 'amount' => $credit, 'reference' => $return->transid]], $extraPayments),
            ], $user);
            $applied = round((float) TransactionPayment::where('businessid', $sale->businessid)->where('transid', $new->transid)
                ->where('method', 'credit_note')->where('status', 'active')->sum('amount'), 2);
            if ($applied > 0) {
                $this->payments->record($return, ['method' => 'credit_note', 'amount' => $applied, 'reference' => $new->transid, 'notes' => 'Applied to exchange sale']);
            }

            return [$return->fresh(), $new->fresh()];
        });
    }

    /**
     * Receive a customer payment and allocate it to open invoices, oldest first.
     *
     * @return array<int, TransactionPayment>
     */
    public function receiveCustomerPayment(string $businessid, Customer $customer, float $amount, string $method, ?int $accountId, ?string $reference, ?array $invoiceTransids = null): array
    {
        if ($amount <= 0) {
            throw new RuntimeException(__('Amount must be greater than zero.'));
        }

        return DB::transaction(function () use ($businessid, $customer, $amount, $method, $accountId, $reference, $invoiceTransids) {
            $open = $this->openInvoices($businessid, $customer->id)
                ->when($invoiceTransids, fn ($c) => $c->whereIn('transid', $invoiceTransids));
            $outstanding = round($open->sum(fn ($i) => (float) $i->amounttotal - (float) $i->amountpaid), 2);
            if ($amount > $outstanding + 0.009) {
                throw new RuntimeException(__('Payment of :v1 is more than the :v2 owed on the selected invoices.', ['v1' => number_format($amount,2), 'v2' => number_format($outstanding,2)]));
            }
            $left = round($amount, 2);
            $made = [];
            foreach ($open as $invoice) {
                if ($left <= 0) {
                    break;
                }
                $due = round((float) $invoice->amounttotal - (float) $invoice->amountpaid, 2);
                $part = min($due, $left);
                $made[] = $this->payments->record($invoice, ['method' => $method, 'amount' => $part, 'account_id' => $accountId, 'reference' => $reference]);
                $this->syncPaymentFlag($invoice->fresh());
                $left = round($left - $part, 2);
            }

            return $made;
        });
    }

    /** Sale invoices with a balance (posted, oldest due first). */
    public function openInvoices(string $businessid, int $customerId)
    {
        return Transaction::where('businessid', $businessid)->where('customerid', $customerId)
            ->whereIn('type', TransactionTypes::SALE_ALIASES)->where(fn ($q) => $q->whereNull('category')->orWhere('category', '!=', DocumentStatus::RETURN))
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', [DocumentStatus::PENDING, DocumentStatus::CANCELLED, DocumentStatus::REJECTED, 'Reversed', 'Void', 'Deleted']))
            ->whereColumn('amounttotal', '>', 'amountpaid')
            ->orderByRaw('COALESCE(duedate, transdate)')->orderBy('id')->get();
    }

    /** What the customer owes: unpaid invoices minus unrefunded credit notes. */
    public function customerBalance(string $businessid, int $customerId): float
    {
        return round((float) Transaction::where('businessid', $businessid)->where('customerid', $customerId)
            ->whereIn('type', TransactionTypes::SALE_ALIASES)
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', [DocumentStatus::PENDING, DocumentStatus::CANCELLED, DocumentStatus::REJECTED, 'Reversed', 'Void', 'Deleted']))
            ->selectRaw('COALESCE(SUM(amounttotal - amountpaid), 0) AS b')->value('b'), 2);
    }

    // ───────────────────────── internals ─────────────────────────

    /** Issue stock for every stock line and store the real cost of goods. */
    private function postStock(Transaction $sale): void
    {
        foreach (TransactionDetail::where('businessid', $sale->businessid)->where('transid', $sale->transid)->get() as $line) {
            $product = Product::where('businessid', $sale->businessid)->find($line->itemid);
            if (! $product || $product->cat === 'Service' || (float) $line->qnty <= 0) {
                continue;
            }
            $m = $this->stock->issue($product, (float) $line->qnty, 'sale', 'sale', $sale->transid, ['location_id' => $sale->location_id]);
            $cost = round(-$m->total_cost, 2);
            $line->forceFill(['material_cost' => $cost, 'profit_bex' => round((float) $line->total_amount - $cost, 2)])->save();
        }
    }

    /** Put stock back for a cancelled sale (ledger reversal, or line-based for pre-ledger sales). */
    private function restock(Transaction $sale, string $note): void
    {
        $hasLedger = StockMovement::where('businessid', $sale->businessid)->where('reference_type', 'sale')->where('reference_id', $sale->transid)->exists();
        if ($hasLedger) {
            $this->stock->reverse($sale->businessid, 'sale', $sale->transid, $note);

            return;
        }
        foreach (TransactionDetail::where('businessid', $sale->businessid)->where('transid', $sale->transid)->get() as $line) {
            $product = Product::where('businessid', $sale->businessid)->find($line->itemid);
            if (! $product || $product->cat === 'Service' || ! in_array($line->type, ['Sale', 'Sales', 'Income'], true) || (float) $line->qnty <= 0) {
                continue;
            }
            $unitCost = (float) $line->qnty > 0 ? (float) $line->material_cost / (float) $line->qnty : StockLedger::averageCost($product);
            $this->stock->receive($product, (float) $line->qnty, $unitCost, 'reversal', 'sale_reversal', $sale->transid, ['note' => $note]);
        }
    }

    private function syncPaymentFlag(Transaction $doc): void
    {
        $flag = (float) $doc->amountpaid + 0.009 >= (float) $doc->amounttotal ? 'Paid' : 'Pending';
        if ($doc->payment !== $flag) {
            $doc->forceFill(['payment' => $flag])->save();
        }
    }

    private function lockDoc(Transaction $doc): Transaction
    {
        return Transaction::where('businessid', $doc->businessid)->whereKey($doc->id)->lockForUpdate()->firstOrFail();
    }
}
