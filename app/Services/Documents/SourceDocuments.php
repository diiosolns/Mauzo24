<?php

namespace App\Services\Documents;

use App\Models\Customer;
use App\Models\Documents\Document;
use App\Models\Documents\DocumentLine;
use App\Models\Documents\PaymentAllocation;
use App\Models\Operations\PurchaseOrder;
use App\Models\Operations\TransactionPayment;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Services\Finance\DocumentPayments;
use App\Services\Operations\BusinessSettings;
use App\Services\Sales\CustomerStatement;
use App\Support\Legacy\TransactionTypes;
use App\Support\Operations\DocumentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Documents generated from records that already exist — the record is the
 * source of truth and is reused, never re-keyed:
 *
 *   sale (transactions)            → invoice / sales receipt / credit note
 *   transaction_payments           → payment receipt (+ payment_allocations)
 *   customer ledger                → statement of account
 *   purchase_orders                → supplier purchase order
 *
 * They are issued immediately (number + frozen snapshot).
 */
class SourceDocuments
{
    public function __construct(
        private DocumentService $documents,
        private DocumentPayments $payments,
        private BusinessSettings $settings,
        private CustomerStatement $statements,
    ) {}

    private function base(string $businessid, string $type, User $user, array $attrs): Document
    {
        $s = $this->settings->all($businessid);

        return new Document($attrs + [
            'businessid' => $businessid, 'doc_type' => $type, 'status' => 'draft', 'public_token' => Str::random(48), 'created_by' => $user->id,
            'issue_date' => now()->toDateString(), 'currency' => $s['documents.currency'], 'language' => $s['documents.language'],
            'footer' => $s['documents.footer'], 'tax_enabled' => (bool) $s['tax.enabled'], 'tax_name' => $s['tax.name'], 'tax_rate' => (float) $s['tax.rate'],
            'prices_include_tax' => (bool) $s['tax.prices_include_tax'],
        ]);
    }

    // ───────────────────────── sales ─────────────────────────

    /**
     * The invoice / sales receipt / credit note document of an existing sale.
     * Returns the existing document when there is one (idempotent).
     */
    public function fromSale(Transaction $sale, User $user, ?string $type = null): Document
    {
        if (TransactionTypes::normalise($sale->type) !== 'sale') {
            throw new RuntimeException(__('Not a sale.'));
        }
        if (! DocumentStatus::isPosted($sale->status)) {
            throw new RuntimeException(__('Sale #:v1 is :v2; documents are only produced for posted sales.', ['v1' => $sale->transid, 'v2' => strtolower((string)$sale->status)]));
        }
        $isReturn = $sale->category === DocumentStatus::RETURN;
        $type = $isReturn ? 'credit_note' : ($type ?? ((float) $sale->amountpaid + 0.009 >= (float) $sale->amounttotal ? 'sales_receipt' : 'invoice'));
        if (! in_array($type, ['invoice', 'sales_receipt', 'credit_note'], true)) {
            throw new RuntimeException(__('Unsupported document type.'));
        }

        return DB::transaction(function () use ($sale, $user, $type, $isReturn) {
            $existing = Document::where('businessid', $sale->businessid)->where('transid', $sale->transid)->where('doc_type', $type)
                ->whereNotIn('status', ['void', 'cancelled'])->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }
            $sign = $isReturn ? -1 : 1;
            $customer = $sale->customerid ? Customer::where('businessid', $sale->businessid)->find($sale->customerid) : null;
            $doc = $this->base($sale->businessid, $type, $user, [
                'party_type' => 'customer', 'party_id' => $customer?->id, 'issue_date' => CarbonImmutable::parse($sale->transdate)->toDateString(),
                'due_date' => $type === 'invoice' && $sale->duedate ? CarbonImmutable::parse($sale->duedate)->toDateString() : null,
                'transid' => $sale->transid, 'source_type' => 'sale', 'source_id' => $sale->reference_transid ?: $sale->transid,
                'reference' => $isReturn ? $sale->reference_transid : null, 'notes' => $isReturn ? $sale->remarks : null,
                'tax_enabled' => (float) $sale->tax != 0.0,
                'meta' => $isReturn ? ['mode' => $sale->source === 'adjustment' ? 'adjustment' : 'return', 'against' => $sale->reference_transid] : null,
            ]);
            $lines = TransactionDetail::where('businessid', $sale->businessid)->where('transid', $sale->transid)->orderBy('id')->get();
            $products = Product::where('businessid', $sale->businessid)->whereIn('id', $lines->pluck('itemid'))->get()->keyBy('id');
            $gross = 0.0;
            $disc = 0.0;
            $rows = [];
            foreach ($lines as $l) {
                $qty = round(abs((float) $l->qnty), 4);
                $net = round($sign * (float) $l->total_amount, 2);
                $tax = round($sign * (float) $l->tax_amount, 2);
                $discount = round(abs((float) $l->discount_amount), 2);
                // Phase 5 lines store the price before discount; legacy lines only the line amount.
                $price = $l->unit_price !== null ? round((float) $l->unit_price, 2) : ($qty > 0 ? round(($doc->prices_include_tax ? $net + $tax : $net) / $qty, 2) : 0.0);
                $gross += round($qty * $price, 2);
                $disc += $discount;
                $rows[] = ['product_id' => $l->itemid ?: null, 'description' => $l->name, 'unit' => $products[$l->itemid]->unit ?? null, 'qty' => $qty, 'unit_price' => $price,
                    'discount' => $discount, 'discount_share' => 0, 'tax_exempt' => $tax == 0.0, 'tax_amount' => $tax, 'net_amount' => $net,
                    'total' => round($net + $tax, 2), 'source_line_id' => $l->id];
            }
            $total = round($sign * (float) $sale->amounttotal, 2);
            $doc->fill(['subtotal' => round($gross, 2) ?: $total, 'discount_total' => round((float) ($sale->discount ?? $disc), 2), 'invoice_discount' => 0,
                'tax_total' => round($sign * (float) $sale->tax, 2), 'total' => $total]);
            $doc->save();
            foreach ($rows as $i => $r) {
                DocumentLine::create($r + ['document_id' => $doc->id, 'businessid' => $doc->businessid, 'sort' => $i]);
            }
            $this->documents->event($doc, 'created', null, 'draft', $user, ['from_sale' => $sale->transid]);
            if ($isReturn && $sale->reference_transid) {
                $src = Document::where('businessid', $sale->businessid)->where('transid', $sale->reference_transid)->whereIn('doc_type', ['invoice', 'sales_receipt'])
                    ->whereNotIn('status', ['void', 'cancelled'])->first();
                if ($src) {
                    $this->documents->relate($src, $doc, 'credit_note', $user);
                }
            }

            return $this->documents->finishIssue($doc, $user);
        });
    }

    // ───────────────────────── payments ─────────────────────────

    /**
     * Record a payment on an issued invoice and issue its payment receipt.
     *
     * @param  array{amount: float, method: string, account_id?: int|null, reference?: string|null, paid_at?: string|null}  $payment
     */
    public function recordPayment(Document $invoice, array $payment, User $user): Document
    {
        if (! in_array($invoice->doc_type, ['invoice', 'sales_receipt'], true) || ! $invoice->isIssued() || ! $invoice->transid) {
            throw new RuntimeException(__('Payments are recorded against issued invoices.'));
        }

        return DB::transaction(function () use ($invoice, $payment, $user) {
            $sale = Transaction::where('businessid', $invoice->businessid)->where('transid', $invoice->transid)->lockForUpdate()->firstOrFail();
            if ($sale->status === DocumentStatus::PENDING) {
                throw new RuntimeException(__('This invoice is awaiting approval; payments can be recorded once it is approved.'));
            }
            if (! DocumentStatus::isPosted($sale->status)) {
                throw new RuntimeException(__('The sale of this invoice is :v1.', ['v1' => strtolower((string)$sale->status)]));
            }
            $amount = round((float) $payment['amount'], 2);
            if ($amount <= 0) {
                throw new RuntimeException(__('Enter an amount greater than zero.'));
            }
            $row = $this->payments->record($sale, ['method' => $payment['method'], 'amount' => $amount, 'account_id' => $payment['account_id'] ?? null,
                'reference' => $payment['reference'] ?? null, 'paid_at' => $payment['paid_at'] ?? now()]);
            $this->documents->syncPaymentFlag($sale->transid, $sale->businessid);
            $this->documents->event($invoice, 'payment_recorded', $invoice->status, $invoice->status, $user, ['amount' => $amount, 'receipt_no' => $row->receipt_no]);

            return $this->receiptFor([$row], $user);
        });
    }

    /**
     * Issue one payment receipt covering existing payments (one customer).
     * Payments already on a receipt are not receipted twice: when all of them
     * belong to the same receipt, that receipt is returned.
     *
     * @param  array<int, TransactionPayment>  $payments
     */
    public function receiptFor(array $payments, User $user): Document
    {
        $payments = collect($payments)->filter();
        if ($payments->isEmpty()) {
            throw new RuntimeException(__('No payments to receipt.'));
        }
        $bid = $payments->first()->businessid;
        if ($payments->contains(fn ($p) => $p->businessid !== $bid || $p->direction !== 'in' || $p->status !== 'active' || $p->method === 'credit_note')) {
            throw new RuntimeException(__('Receipts are issued for active payments received from customers.'));
        }

        return DB::transaction(function () use ($payments, $bid, $user) {
            $allocated = PaymentAllocation::whereIn('transaction_payment_id', $payments->pluck('id'))->get();
            if ($allocated->isNotEmpty()) {
                if ($allocated->count() === $payments->count() && $allocated->pluck('receipt_document_id')->unique()->count() === 1) {
                    return Document::findOrFail($allocated->first()->receipt_document_id);
                }
                throw new RuntimeException(__('Some of these payments already have a receipt.'));
            }
            $sales = Transaction::where('businessid', $bid)->whereIn('transid', $payments->pluck('transid'))->get()->keyBy('transid');
            $customerIds = $sales->pluck('customerid')->filter()->unique();
            if ($customerIds->count() > 1) {
                throw new RuntimeException(__('A receipt covers payments from one customer.'));
            }
            $first = $payments->sortBy('paid_at')->first();
            $total = round($payments->sum('amount'), 2);
            $methods = $payments->pluck('method')->unique()->values();
            $invoiceDocs = Document::where('businessid', $bid)->whereIn('transid', $payments->pluck('transid'))->whereIn('doc_type', ['invoice', 'sales_receipt'])
                ->whereNotIn('status', ['void', 'cancelled'])->get()->keyBy('transid');

            $doc = $this->base($bid, 'payment_receipt', $user, [
                'party_type' => 'customer', 'party_id' => $customerIds->first(), 'issue_date' => CarbonImmutable::parse($first->paid_at ?? now())->toDateString(),
                'source_type' => 'payment', 'source_id' => (string) $first->id, 'reference' => $payments->pluck('reference')->filter()->unique()->implode(', ') ?: null,
                'subtotal' => $total, 'total' => $total, 'amount_paid' => $total, 'tax_enabled' => false,
                'meta' => [
                    'method' => $methods->count() === 1 ? $methods->first() : 'mixed',
                    'methods' => $methods->all(),
                    'payments' => $payments->map(fn ($p) => ['receipt_no' => $p->receipt_no, 'transid' => $p->transid, 'invoice' => $invoiceDocs[$p->transid]->number ?? null,
                        'method' => $p->method, 'amount' => (float) $p->amount, 'reference' => $p->reference, 'paid_at' => optional($p->paid_at)->toDateTimeString()])->values()->all(),
                    'balance_after' => $sales->map(fn ($s) => ['transid' => $s->transid, 'invoice' => $invoiceDocs[$s->transid]->number ?? null,
                        'total' => (float) $s->amounttotal, 'balance' => round((float) $s->amounttotal - (float) $s->amountpaid, 2)])->values()->all(),
                ],
            ]);
            $doc->save();
            foreach ($payments as $p) {
                PaymentAllocation::create(['businessid' => $bid, 'receipt_document_id' => $doc->id, 'transaction_payment_id' => $p->id,
                    'invoice_document_id' => $invoiceDocs[$p->transid]->id ?? null, 'transid' => $p->transid, 'amount' => (float) $p->amount]);
                if (isset($invoiceDocs[$p->transid])) {
                    $this->documents->relate($invoiceDocs[$p->transid], $doc, 'receipt', $user);
                }
            }
            $this->documents->event($doc, 'created', null, 'draft', $user, ['payments' => $payments->pluck('receipt_no')->all()]);

            return $this->documents->finishIssue($doc, $user);
        });
    }

    // ───────────────────────── statements ─────────────────────────

    public function statement(string $businessid, Customer $customer, CarbonImmutable $from, CarbonImmutable $to, User $user): Document
    {
        if ($customer->businessid !== $businessid || $customer->type !== 'Customer') {
            throw new RuntimeException(__('Customer not found.'));
        }
        $st = $this->statements->build($businessid, $customer, $from->startOfDay(), $to->endOfDay());
        $debits = round($st['rows']->sum('debit'), 2);
        $credits = round($st['rows']->sum('credit'), 2);

        return DB::transaction(function () use ($businessid, $customer, $st, $debits, $credits, $user) {
            $doc = $this->base($businessid, 'statement', $user, [
                'party_type' => 'customer', 'party_id' => $customer->id, 'period_from' => $st['from']->toDateString(), 'period_to' => $st['to']->toDateString(),
                'subtotal' => $debits, 'discount_total' => 0, 'tax_total' => 0, 'total' => $st['closing'], 'tax_enabled' => false,
                'meta' => [
                    'opening' => $st['opening'], 'closing' => $st['closing'], 'debits' => $debits, 'credits' => $credits,
                    'rows' => $st['rows']->map(fn ($r) => ['date' => $r['date']->toDateString(), 'type' => $r['type'], 'ref' => $r['ref'],
                        'debit' => round($r['debit'], 2), 'credit' => round($r['credit'], 2), 'balance' => $r['balance']])->all(),
                ],
            ]);
            $doc->save();
            $this->documents->event($doc, 'created', null, 'draft', $user, ['period' => [$st['from']->toDateString(), $st['to']->toDateString()]]);

            return $this->documents->finishIssue($doc, $user);
        });
    }

    // ───────────────────────── purchase orders ─────────────────────────

    /** The printable purchase order of a Phase 5 purchase order (numbered with the PO number). */
    public function fromPurchaseOrder(PurchaseOrder $po, User $user): Document
    {
        if (in_array($po->status, ['draft', 'cancelled'], true)) {
            throw new RuntimeException($po->status === 'draft' ? 'Submit the purchase order before sending it to the supplier.' : 'This purchase order is cancelled.');
        }

        return DB::transaction(function () use ($po, $user) {
            $existing = Document::where('businessid', $po->businessid)->where('doc_type', 'purchase_order')->where('source_type', 'purchase_order')
                ->where('source_id', (string) $po->id)->whereNotIn('status', ['void', 'cancelled'])->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }
            $po->load('lines');
            $products = Product::where('businessid', $po->businessid)->whereIn('id', $po->lines->pluck('product_id'))->get()->keyBy('id');
            $total = round($po->lines->sum(fn ($l) => $l->qty_ordered * $l->unit_cost), 2);
            $revision = Document::where('businessid', $po->businessid)->where('doc_type', 'purchase_order')->where('source_id', (string) $po->id)->count();
            $doc = $this->base($po->businessid, 'purchase_order', $user, [
                'number' => $po->po_number.($revision ? '-R'.($revision + 1) : ''), 'party_type' => 'supplier', 'party_id' => $po->supplier_id,
                'issue_date' => ($po->order_date ?? now())->toDateString(), 'source_type' => 'purchase_order', 'source_id' => (string) $po->id,
                'notes' => $po->notes, 'subtotal' => $total, 'total' => $total, 'tax_enabled' => false,
                'terms' => 'Please quote our order number on your delivery note and invoice.',
                'meta' => ['expected_date' => optional($po->expected_date)->toDateString(), 'po_status' => $po->status],
            ]);
            $doc->save();
            foreach ($po->lines as $i => $l) {
                $lineTotal = round($l->qty_ordered * $l->unit_cost, 2);
                DocumentLine::create(['document_id' => $doc->id, 'businessid' => $doc->businessid, 'product_id' => $l->product_id,
                    'description' => $l->description ?: ($products[$l->product_id]->name ?? 'Item'), 'unit' => $products[$l->product_id]->unit ?? null,
                    'qty' => $l->qty_ordered, 'unit_price' => $l->unit_cost, 'discount' => 0, 'discount_share' => 0, 'tax_exempt' => true, 'tax_amount' => 0,
                    'net_amount' => $lineTotal, 'total' => $lineTotal, 'source_line_id' => $l->id, 'sort' => $i]);
            }
            $this->documents->event($doc, 'created', null, 'draft', $user, ['purchase_order' => $po->po_number]);

            return $this->documents->finishIssue($doc, $user);
        });
    }
}
