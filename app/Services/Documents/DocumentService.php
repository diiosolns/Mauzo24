<?php

namespace App\Services\Documents;

use App\Contracts\Documents\Fiscalizer;
use App\Models\Customer;
use App\Models\Documents\Document;
use App\Models\Documents\DocumentEvent;
use App\Models\Documents\DocumentLine;
use App\Models\Documents\DocumentRelation;
use App\Models\Documents\DocumentTemplate;
use App\Models\Documents\PaymentAllocation;
use App\Models\Operations\TransactionPayment;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\DocumentPayments;
use App\Services\Operations\BusinessSettings;
use App\Services\Rbac\BusinessAuthorizer;
use App\Services\Sales\SalePricing;
use App\Services\Sales\SaleService;
use App\Support\Legacy\TransactionTypes;
use App\Support\Operations\DocumentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Document lifecycle: drafts (create / edit / duplicate / convert), issue
 * (number, posting, fiscal hook, frozen snapshot), void, and history.
 *
 * Money is always recalculated here on the server (SalePricing); amounts
 * typed in the browser are only a preview. Invoices and credit notes are
 * posted through SaleService, so stock, receivables, payments and the
 * dashboard stay consistent with every other sale.
 */
class DocumentService
{
    /** Types whose lines are typed in by the user (drafts). */
    public const DRAFT_TYPES = ['quotation', 'proforma', 'invoice', 'credit_note', 'delivery_note'];

    /** Types that can be duplicated into a new draft of the same type. */
    public const DUPLICABLE = ['quotation', 'proforma', 'invoice'];

    public function __construct(
        private DocumentNumberer $numbers,
        private BusinessSettings $settings,
        private DocumentBranding $branding,
        private SaleService $sales,
        private DocumentPayments $payments,
        private BusinessAuthorizer $authorizer,
        private AuditLogger $audit,
        private Fiscalizer $fiscal,
    ) {}

    // ───────────────────────── drafts ─────────────────────────

    /**
     * @param  array{party_id?: int, issue_date?: string, due_date?: string|null, valid_until?: string|null, currency?: string, language?: string,
     *               template_id?: int|null, reference?: string|null, notes?: string|null, terms?: string|null, footer?: string|null,
     *               invoice_discount?: float, source_transid?: string, mode?: string, restock?: bool,
     *               lines: array<int, array{product_id?: int|null, description?: string, unit?: string|null, qty: float, unit_price?: float, discount?: float, source_line_id?: int|null, amount?: float}>}  $data
     */
    public function createDraft(string $businessid, string $type, array $data, User $user): Document
    {
        if (! in_array($type, self::DRAFT_TYPES, true)) {
            throw new RuntimeException(__('This document type is generated from existing records, not typed in.'));
        }

        return DB::transaction(function () use ($businessid, $type, $data, $user) {
            $doc = new Document(['businessid' => $businessid, 'doc_type' => $type, 'status' => 'draft', 'public_token' => Str::random(48),
                'created_by' => $user->id, 'issue_date' => now()->toDateString()]);
            $this->fill($doc, $data, $user);
            $this->event($doc, 'created', null, 'draft', $user);
            $this->audit->log('document.created', $doc, new: ['type' => $type, 'total' => $doc->total], businessid: $businessid);

            return $doc->fresh('lines');
        });
    }

    public function updateDraft(Document $doc, array $data, User $user): Document
    {
        return DB::transaction(function () use ($doc, $data, $user) {
            $doc = $this->lock($doc);
            if (! $doc->isDraft()) {
                throw new RuntimeException(__('Only drafts can be edited. Issued documents are never overwritten: void it, or issue a credit note.'));
            }
            $old = ['total' => $doc->total, 'lines' => $doc->lines()->count()];
            $this->fill($doc, $data, $user);
            $this->event($doc, 'updated', 'draft', 'draft', $user, ['total' => [$old['total'], $doc->total]]);

            return $doc->fresh('lines');
        });
    }

    /** Validate and store header + lines, recalculating every amount. */
    private function fill(Document $doc, array $data, User $user): void
    {
        $bid = $doc->businessid;
        $type = $doc->doc_type;
        $s = $this->settings->all($bid);
        $meta = $doc->meta ?? [];

        // Source sale (credit notes, delivery notes).
        $sale = null;
        if (in_array($type, ['credit_note', 'delivery_note'], true)) {
            $transid = $data['source_transid'] ?? $doc->source_id;
            $sale = $transid ? Transaction::where('businessid', $bid)->where('transid', $transid)->first() : null;
            if (! $sale || TransactionTypes::normalise($sale->type) !== 'sale' || $sale->category === DocumentStatus::RETURN || ! DocumentStatus::isPosted($sale->status)) {
                throw new RuntimeException(__('Choose an active sale or invoice for this :v1.', ['v1' => str_replace('_',' ',$type)]));
            }
            $doc->source_type = 'sale';
            $doc->source_id = $sale->transid;
            $data['party_id'] = $sale->customerid ?: ($data['party_id'] ?? null);
        }

        // Party.
        $partyType = config('documents.types.'.$type.'.party');
        $partyId = (int) ($data['party_id'] ?? $doc->party_id ?? 0);
        $party = $partyId ? Customer::where('businessid', $bid)->where('type', $partyType === 'supplier' ? 'Supplier' : 'Customer')->find($partyId) : null;
        if (! $party && ! ($type === 'delivery_note' && $sale) && ! ($type === 'credit_note' && $sale && ! $sale->customerid)) {
            throw new RuntimeException(__('Choose a :v1.', ['v1' => ($partyType==='supplier'?'supplier':'customer')]));
        }
        if ($type === 'credit_note' && $sale && ! $sale->customerid) {
            throw new RuntimeException(__('Credit notes need a sale made to a registered customer.'));
        }

        // Template.
        if (! empty($data['template_id']) && ! DocumentTemplate::availableTo($bid)->whereKey($data['template_id'])->exists()) {
            throw new RuntimeException(__('Template not found.'));
        }

        $issue = CarbonImmutable::parse($data['issue_date'] ?? $doc->issue_date ?? now());
        $terms = $party?->payment_terms_days ?? $s['documents.payment_terms_days'];
        $doc->fill([
            'party_type' => $partyType, 'party_id' => $party?->id, 'issue_date' => $issue->toDateString(),
            'due_date' => in_array($type, ['invoice', 'proforma'], true) ? ($data['due_date'] ?? null ?: $issue->addDays((int) $terms)->toDateString()) : null,
            'valid_until' => $type === 'quotation' ? ($data['valid_until'] ?? null ?: $issue->addDays((int) $s['documents.quote_validity_days'])->toDateString()) : null,
            'currency' => $data['currency'] ?? $doc->currency ?? $s['documents.currency'],
            'language' => array_key_exists($data['language'] ?? '', config('documents.languages')) ? $data['language'] : ($doc->language ?? $s['documents.language']),
            'template_id' => $data['template_id'] ?? null ?: null,
            'reference' => $data['reference'] ?? null, 'notes' => $data['notes'] ?? null,
            'terms' => array_key_exists('terms', $data) ? $data['terms'] : ($doc->exists ? $doc->terms : ($type === 'delivery_note' ? null : $s['documents.terms'])),
            'footer' => array_key_exists('footer', $data) ? $data['footer'] : ($doc->exists ? $doc->footer : $s['documents.footer']),
            'tax_enabled' => (bool) $s['tax.enabled'], 'tax_name' => $s['tax.name'], 'tax_rate' => (float) $s['tax.rate'],
            'prices_include_tax' => (bool) $s['tax.prices_include_tax'], 'updated_by' => $user->id,
        ]);

        $lines = match ($type) {
            'credit_note' => $this->creditLines($doc, $sale, $data, $meta),
            'delivery_note' => $this->deliveryLines($doc, $sale, $data),
            default => $this->pricedLines($doc, $data),
        };
        $doc->meta = $meta ?: null;
        $doc->save();

        DocumentLine::where('document_id', $doc->id)->delete();
        foreach ($lines as $i => $l) {
            DocumentLine::create($l + ['document_id' => $doc->id, 'businessid' => $bid, 'sort' => $i]);
        }
    }

    /** Quotation / proforma / invoice lines: products or services from the catalogue, priced by SalePricing. */
    private function pricedLines(Document $doc, array $data): array
    {
        $raw = array_values(array_filter($data['lines'] ?? [], fn ($l) => ! empty($l['product_id']) || (float) ($l['qty'] ?? 0) > 0));
        if (! $raw) {
            throw new RuntimeException(__('Add at least one item.'));
        }
        $products = Product::where('businessid', $doc->businessid)->whereIn('id', collect($raw)->pluck('product_id')->filter())->get()->keyBy('id');
        $calc = [];
        foreach ($raw as $i => $l) {
            $product = $products[$l['product_id'] ?? 0] ?? throw new RuntimeException(__('Line :v1: choose a product or service from this business.', ['v1' => ($i+1)]));
            $qty = round((float) ($l['qty'] ?? 0), 4);
            $price = round((float) ($l['unit_price'] ?? 0), 2);
            $discount = round((float) ($l['discount'] ?? 0), 2);
            if ($qty <= 0) {
                throw new RuntimeException(__('Line :v1: quantity must be greater than zero.', ['v1' => ($i+1)]));
            }
            if ($price < 0 || $discount < 0) {
                throw new RuntimeException(__('Line :v1: prices and discounts cannot be negative.', ['v1' => ($i+1)]));
            }
            if ($discount > round($qty * $price, 2) + 0.009) {
                throw new RuntimeException(__('Line :v1: the discount is larger than the line amount.', ['v1' => ($i+1)]));
            }
            $calc[$i] = ['qty' => $qty, 'unit_price' => $price, 'discount' => $discount, 'tax_exempt' => (bool) $product->tax_exempt, 'product' => $product,
                'description' => trim((string) ($l['description'] ?? '')) ?: $product->name, 'unit' => ($l['unit'] ?? null) ?: $product->unit];
        }
        $invoiceDiscount = round((float) ($data['invoice_discount'] ?? 0), 2);
        if ($invoiceDiscount < 0) {
            throw new RuntimeException(__('The invoice discount cannot be negative.'));
        }
        $p = SalePricing::calculate($calc, $invoiceDiscount, $doc->tax_enabled, $doc->tax_rate, $doc->prices_include_tax);
        if ($invoiceDiscount > 0 && round($p['discount'] - array_sum(array_column($calc, 'discount')), 2) + 0.009 < $invoiceDiscount) {
            throw new RuntimeException(__('The invoice discount is larger than the total.'));
        }
        $doc->fill(['subtotal' => $p['gross'], 'invoice_discount' => $invoiceDiscount, 'discount_total' => $p['discount'], 'tax_total' => $p['tax'], 'total' => $p['total']]);

        return array_map(fn ($i) => [
            'product_id' => $calc[$i]['product']->id, 'description' => mb_substr($calc[$i]['description'], 0, 255), 'unit' => $calc[$i]['unit'],
            'qty' => $calc[$i]['qty'], 'unit_price' => $calc[$i]['unit_price'], 'discount' => $calc[$i]['discount'],
            'discount_share' => round($p['lines'][$i]['discount'] - $calc[$i]['discount'], 2), 'tax_exempt' => $calc[$i]['tax_exempt'],
            'tax_amount' => $p['lines'][$i]['tax'], 'net_amount' => $p['lines'][$i]['revenue'], 'total' => $p['lines'][$i]['total'],
        ], array_keys($calc));
    }

    /**
     * Credit note lines.
     *   mode=return      goods returned: lines of the original sale (source_line_id + qty), valued like SaleService::createReturn
     *   mode=adjustment  price adjustment / allowance: description + amount (tax inclusive), no goods move
     */
    private function creditLines(Document $doc, Transaction $sale, array $data, array &$meta): array
    {
        $mode = ($data['mode'] ?? $meta['mode'] ?? 'adjustment') === 'return' ? 'return' : 'adjustment';
        $meta = ['mode' => $mode, 'restock' => (bool) ($data['restock'] ?? $meta['restock'] ?? true), 'against' => $sale->transid];
        $taxShare = (float) $sale->amounttotal > 0 ? (float) $sale->tax / (float) $sale->amounttotal : 0.0;
        $out = [];
        if ($mode === 'return') {
            $saleLines = TransactionDetail::where('businessid', $sale->businessid)->where('transid', $sale->transid)->get()->keyBy('id');
            foreach ($data['lines'] ?? [] as $l) {
                $qty = round((float) ($l['qty'] ?? 0), 4);
                if ($qty <= 0) {
                    continue;
                }
                $line = $saleLines[$l['source_line_id'] ?? 0] ?? throw new RuntimeException(__('Returned item is not on sale #:v1.', ['v1' => $sale->transid]));
                $available = round((float) $line->qnty - (float) $line->returned_qty, 4);
                if ($qty > $available + 1e-9) {
                    throw new RuntimeException(__('Only :v1 of :v2 can still be returned.', ['v1' => $available, 'v2' => $line->name]));
                }
                $share = $qty / (float) $line->qnty;
                $net = round((float) $line->total_amount * $share, 2);
                $tax = round((float) $line->tax_amount * $share, 2);
                $out[] = ['product_id' => $line->itemid ?: null, 'description' => $line->name, 'unit' => null, 'qty' => $qty,
                    'unit_price' => round(($net + $tax) / $qty, 2), 'discount' => 0, 'discount_share' => 0, 'tax_exempt' => $tax == 0.0,
                    'tax_amount' => $tax, 'net_amount' => $net, 'total' => round($net + $tax, 2), 'source_line_id' => $line->id];
            }
        } else {
            foreach ($data['lines'] ?? [] as $i => $l) {
                $amount = round((float) ($l['amount'] ?? $l['unit_price'] ?? 0), 2);
                if ($amount <= 0 && trim((string) ($l['description'] ?? '')) === '') {
                    continue;
                }
                if ($amount <= 0) {
                    throw new RuntimeException(__('Line :v1: the credit amount must be greater than zero.', ['v1' => ($i+1)]));
                }
                $tax = round($amount * $taxShare, 2);
                $out[] = ['product_id' => null, 'description' => mb_substr(trim((string) ($l['description'] ?? '')) ?: 'Price adjustment', 0, 255), 'unit' => null, 'qty' => 1,
                    'unit_price' => $amount, 'discount' => 0, 'discount_share' => 0, 'tax_exempt' => $tax == 0.0, 'tax_amount' => $tax,
                    'net_amount' => round($amount - $tax, 2), 'total' => $amount];
            }
        }
        if (! $out) {
            throw new RuntimeException($mode === 'return' ? 'Choose at least one returned item.' : 'Enter at least one credit amount.');
        }
        $total = round(array_sum(array_column($out, 'total')), 2);
        $creditable = round((float) $sale->amounttotal - $this->sales->creditedAmount($sale), 2);
        if ($total > $creditable + 0.009) {
            throw new RuntimeException(__('The credit of :v1 is more than the :v2 still creditable on #:v3.', ['v1' => number_format($total,2), 'v2' => number_format(max(0,$creditable),2), 'v3' => $sale->transid]));
        }
        $doc->fill(['subtotal' => $total, 'invoice_discount' => 0, 'discount_total' => 0, 'tax_total' => round(array_sum(array_column($out, 'tax_amount')), 2), 'total' => $total,
            'tax_enabled' => (float) $sale->tax != 0.0]);

        return $out;
    }

    /** Delivery note lines: goods of the sale still to be delivered (no prices). */
    private function deliveryLines(Document $doc, Transaction $sale, array $data): array
    {
        $remaining = $this->undelivered($sale, $doc->id);
        $out = [];
        foreach ($data['lines'] ?? [] as $l) {
            $qty = round((float) ($l['qty'] ?? 0), 4);
            if ($qty <= 0) {
                continue;
            }
            $r = $remaining[$l['source_line_id'] ?? 0] ?? throw new RuntimeException(__('Item is not a deliverable line of sale #:v1.', ['v1' => $sale->transid]));
            if ($qty > $r['remaining'] + 1e-9) {
                throw new RuntimeException(__('Only :v1 of :v2 remain to be delivered.', ['v1' => rtrim(rtrim(number_format($r['remaining'],4,'.',''),'0'),'.'), 'v2' => $r['name']]));
            }
            $out[] = ['product_id' => $r['product_id'], 'description' => $r['name'], 'unit' => $r['unit'], 'qty' => $qty, 'unit_price' => 0, 'discount' => 0,
                'discount_share' => 0, 'tax_exempt' => true, 'tax_amount' => 0, 'net_amount' => 0, 'total' => 0, 'source_line_id' => $r['line_id']];
        }
        if (! $out) {
            throw new RuntimeException(__('Enter the quantity delivered for at least one item.'));
        }
        $doc->fill(['subtotal' => 0, 'invoice_discount' => 0, 'discount_total' => 0, 'tax_total' => 0, 'total' => 0]);

        return $out;
    }

    /**
     * Quantity of each goods line of a sale not yet on a (non-void) delivery note.
     *
     * @return array<int, array{line_id: int, product_id: int|null, name: string, unit: string|null, ordered: float, delivered: float, remaining: float}>
     */
    public function undelivered(Transaction $sale, ?int $exceptDocumentId = null): array
    {
        $lines = TransactionDetail::where('businessid', $sale->businessid)->where('transid', $sale->transid)->get();
        $products = Product::where('businessid', $sale->businessid)->whereIn('id', $lines->pluck('itemid'))->get()->keyBy('id');
        $delivered = DocumentLine::query()->join('documents as d', 'd.id', '=', 'document_lines.document_id')
            ->where('d.businessid', $sale->businessid)->where('d.doc_type', 'delivery_note')->where('d.source_id', $sale->transid)
            ->whereNotIn('d.status', ['void', 'cancelled'])->when($exceptDocumentId, fn ($q) => $q->where('d.id', '!=', $exceptDocumentId))
            ->groupBy('document_lines.source_line_id')->selectRaw('document_lines.source_line_id AS l, SUM(document_lines.qty) AS q')->pluck('q', 'l');
        $out = [];
        foreach ($lines as $line) {
            $product = $products[$line->itemid] ?? null;
            if ($product && $product->cat === 'Service') {
                continue;
            }
            $ordered = round((float) $line->qnty - (float) $line->returned_qty, 4);
            $done = round((float) ($delivered[$line->id] ?? 0), 4);
            $out[$line->id] = ['line_id' => $line->id, 'product_id' => $product?->id, 'name' => $line->name, 'unit' => $product?->unit,
                'ordered' => $ordered, 'delivered' => $done, 'remaining' => max(0.0, round($ordered - $done, 4))];
        }

        return $out;
    }

    // ───────────────────────── issue ─────────────────────────

    public function issue(Document $doc, User $user): Document
    {
        return DB::transaction(function () use ($doc, $user) {
            $doc = $this->lock($doc);
            if (! $doc->isDraft()) {
                throw new RuntimeException(__('Only drafts can be issued.'));
            }
            if (! in_array($doc->doc_type, self::DRAFT_TYPES, true)) {
                throw new RuntimeException(__('This document type is issued from its source record.'));
            }
            if ($doc->doc_type === 'credit_note' && ! $this->authorizer->has($user, 'sales.refund', $doc->businessid)) {
                throw new RuntimeException(__('Issuing a credit note needs the "Reverse / remove lines from a recorded sale" permission (sales.refund).'));
            }
            // Re-validate against current stock / balances / tax settings before posting.
            $this->fill($doc, $this->dataFrom($doc), $user);
            $doc->refresh();

            $number = $this->numbers->next($doc->businessid, $doc->doc_type, $doc->issue_date);
            $doc->number = $number;

            if ($doc->doc_type === 'invoice') {
                $sale = $this->sales->create($doc->businessid, [
                    'customer_id' => $doc->party_id,
                    'items' => $doc->lines->map(fn ($l) => ['product_id' => $l->product_id, 'qty' => $l->qty, 'unit_price' => $l->unit_price, 'discount' => $l->discount])->all(),
                    'invoice_discount' => $doc->invoice_discount, 'due_date' => $doc->due_date?->toDateString(), 'transdate' => $doc->issue_date->toDateString().' '.now()->format('H:i:s'),
                    'remarks' => 'Invoice '.$number.($doc->reference ? ' · Ref '.$doc->reference : ''), 'source' => 'document',
                ], $user);
                if (abs((float) $sale->amounttotal - $doc->total) > 0.01) {
                    throw new RuntimeException(__('Invoice total does not match the posted sale (:v1 vs :v2). Nothing was saved.', ['v1' => $sale->amounttotal, 'v2' => $doc->total]));
                }
                $doc->transid = $sale->transid;
            } elseif ($doc->doc_type === 'credit_note') {
                $sale = Transaction::where('businessid', $doc->businessid)->where('transid', $doc->source_id)->firstOrFail();
                $reason = trim('Credit note '.$number.($doc->notes ? ': '.$doc->notes : ''));
                $meta = $doc->meta ?? [];
                $credit = ($meta['mode'] ?? 'adjustment') === 'return'
                    ? $this->sales->createReturn($sale, $doc->lines->mapWithKeys(fn ($l) => [$l->source_line_id => $l->qty])->all(), $user, $reason, null, (bool) ($meta['restock'] ?? true))
                    : $this->sales->createAdjustment($sale, $doc->lines->map(fn ($l) => ['description' => $l->description, 'amount' => $l->total])->all(), $user, $reason);
                $applied = $this->sales->applyCredit($credit, $sale);
                $credit->refresh();
                $doc->transid = $credit->transid;
                $doc->fill(['total' => round(-(float) $credit->amounttotal, 2), 'subtotal' => round(-(float) $credit->amounttotal, 2), 'tax_total' => round(-(float) $credit->tax, 2)]);
                $doc->meta = $meta + ['applied' => $applied];
                $this->relateToSource($doc, $sale, 'credit_note', $user);
            } elseif ($doc->doc_type === 'delivery_note') {
                $sale = Transaction::where('businessid', $doc->businessid)->where('transid', $doc->source_id)->firstOrFail();
                $this->relateToSource($doc, $sale, 'delivery_note', $user);
            }

            return $this->finishIssue($doc, $user);
        });
    }

    /** Number already set; fiscal hook, snapshot, status, history. */
    public function finishIssue(Document $doc, User $user): Document
    {
        if (! $doc->number) {
            $doc->number = $this->numbers->next($doc->businessid, $doc->doc_type, $doc->issue_date);
        }
        $doc->fill(['status' => 'issued', 'issued_at' => now(), 'issued_by' => $user->id]);
        $doc->save();

        if ($this->fiscal->supports($doc)) {
            $r = $this->fiscal->fiscalize($doc);
            $doc->fill(['fiscal_status' => $r->status, 'fiscal_reference' => $r->reference,
                'fiscal_payload' => json_encode($r->payload + ['verification_url' => $r->verificationUrl, 'error' => $r->error])]);
        }
        $snapshot = app(DocumentPayload::class)->build($doc->fresh('lines'), $user);
        $json = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $doc->forceFill(['snapshot' => $json, 'content_hash' => hash('sha256', $json)])->save();
        $this->event($doc, 'issued', 'draft', 'issued', $user, ['number' => $doc->number, 'total' => $doc->total, 'transid' => $doc->transid]);
        $this->audit->log('document.issued', $doc, ['status' => 'draft'], ['status' => 'issued', 'number' => $doc->number, 'total' => $doc->total], businessid: $doc->businessid);

        return $doc->fresh('lines');
    }

    /** Rebuild the draft input from stored lines (used to re-validate at issue time). */
    private function dataFrom(Document $doc): array
    {
        return [
            'party_id' => $doc->party_id, 'issue_date' => $doc->issue_date?->toDateString(), 'due_date' => $doc->due_date?->toDateString(),
            'valid_until' => $doc->valid_until?->toDateString(), 'currency' => $doc->currency, 'language' => $doc->language, 'template_id' => $doc->template_id,
            'reference' => $doc->reference, 'notes' => $doc->notes, 'terms' => $doc->terms, 'footer' => $doc->footer, 'invoice_discount' => $doc->invoice_discount,
            'source_transid' => $doc->source_id, 'mode' => $doc->meta['mode'] ?? null, 'restock' => $doc->meta['restock'] ?? true,
            'lines' => $doc->lines()->get()->map(fn ($l) => ['product_id' => $l->product_id, 'description' => $l->description, 'unit' => $l->unit, 'qty' => $l->qty,
                'unit_price' => $l->unit_price, 'discount' => $l->discount, 'source_line_id' => $l->source_line_id, 'amount' => $l->total])->all(),
        ];
    }

    // ───────────────────────── void ─────────────────────────

    public function void(Document $doc, User $user, string $reason): Document
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException(__('Give a reason.'));
        }

        return DB::transaction(function () use ($doc, $user, $reason) {
            $doc = $this->lock($doc);
            if ($doc->isVoid()) {
                throw new RuntimeException(__('This document is already :v1.', ['v1' => $doc->status]));
            }
            $from = $doc->status;
            if ($doc->isDraft()) {
                $doc->fill(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $user->id, 'cancel_reason' => $reason])->save();
                $this->event($doc, 'cancelled', $from, 'cancelled', $user, ['reason' => $reason]);
                $this->releaseConversion($doc, $user);

                return $doc;
            }

            $txn = $doc->transaction();
            switch ($doc->doc_type) {
                case 'invoice':
                case 'sales_receipt':
                    if ($txn && $txn->status === DocumentStatus::PENDING) {
                        $this->sales->reject($txn, $user, 'Document '.$doc->number.' voided: '.$reason);
                    } elseif ($txn && DocumentStatus::isPosted($txn->status)) {
                        $this->sales->cancel($txn, $user, 'Document '.$doc->number.' voided: '.$reason);
                    }
                    // Receipts of the payments reversed with the sale.
                    $receiptIds = PaymentAllocation::where('businessid', $doc->businessid)->where('transid', $doc->transid)->pluck('receipt_document_id')->filter()->unique();
                    foreach (Document::whereIn('id', $receiptIds)->where('status', 'issued')->get() as $receipt) {
                        $this->markVoid($receipt, $user, 'Sale '.$doc->number.' voided');
                    }
                    break;
                case 'credit_note':
                    if ($txn && DocumentStatus::isPosted($txn->status)) {
                        $this->sales->cancelCredit($txn, $user, 'Document '.$doc->number.' voided: '.$reason);
                    }
                    break;
                case 'payment_receipt':
                    foreach (PaymentAllocation::where('receipt_document_id', $doc->id)->get() as $a) {
                        $payment = TransactionPayment::where('businessid', $doc->businessid)->find($a->transaction_payment_id);
                        if ($payment && $payment->status === 'active') {
                            $this->payments->reverse($payment, 'Receipt '.$doc->number.' voided: '.$reason);
                            $this->syncPaymentFlag($a->transid, $doc->businessid);
                        }
                    }
                    break;
            }
            $this->markVoid($doc, $user, $reason, $from);
            $this->releaseConversion($doc, $user);

            return $doc->fresh();
        });
    }

    private function markVoid(Document $doc, User $user, string $reason, ?string $from = null): void
    {
        $from ??= $doc->status;
        $doc->fill(['status' => 'void', 'cancelled_at' => now(), 'cancelled_by' => $user->id, 'cancel_reason' => mb_substr($reason, 0, 500)])->save();
        $this->event($doc, 'voided', $from, 'void', $user, ['reason' => $reason]);
        $this->audit->log('document.voided', $doc, ['status' => $from], ['status' => 'void'], meta: ['reason' => $reason], businessid: $doc->businessid);
    }

    /** A cancelled / voided conversion gives the source quotation or proforma back its "issued" status. */
    private function releaseConversion(Document $doc, User $user): void
    {
        foreach (DocumentRelation::where('to_document_id', $doc->id)->where('relation', 'converted')->get() as $rel) {
            $src = Document::find($rel->from_document_id);
            if (! $src || $src->status !== 'converted') {
                continue;
            }
            $live = DocumentRelation::where('from_document_id', $src->id)->where('relation', 'converted')
                ->whereHas('to', fn ($q) => $q->whereNotIn('status', ['void', 'cancelled']))->exists();
            if (! $live) {
                $src->update(['status' => 'issued']);
                $this->event($src, 'reopened', 'converted', 'issued', $user, ['because' => $doc->displayNumber().' was '.$doc->status]);
            }
        }
    }

    /**
     * Keep an issued invoice / receipt / credit note in step with its sale when
     * the sale was cancelled or rejected elsewhere (legacy screens, approvals).
     */
    public function sync(Document $doc, ?User $user = null): Document
    {
        if (! in_array($doc->doc_type, ['invoice', 'sales_receipt', 'credit_note'], true) || ! $doc->isIssued() || ! $doc->transid) {
            return $doc;
        }
        $txn = $doc->transaction();
        if ($txn && in_array($txn->status, [DocumentStatus::CANCELLED, DocumentStatus::REJECTED, 'Reversed', 'Void', 'Deleted'], true)) {
            DB::transaction(function () use ($doc, $txn, $user) {
                $doc->fill(['status' => 'void', 'cancelled_at' => $txn->cancelled_at ?? now(), 'cancelled_by' => $txn->cancelled_by, 'cancel_reason' => 'Linked sale #'.$txn->transid.' is '.$txn->status])->save();
                DocumentEvent::create(['businessid' => $doc->businessid, 'document_id' => $doc->id, 'event' => 'voided', 'from_status' => 'issued', 'to_status' => 'void',
                    'user_id' => $user?->id, 'meta' => ['reason' => 'Linked sale #'.$txn->transid.' is '.$txn->status]]);
            });
        }

        return $doc;
    }

    /** Confirm a delivery note was handed over (who received it). */
    public function markDelivered(Document $doc, string $receivedBy, User $user): Document
    {
        return DB::transaction(function () use ($doc, $receivedBy, $user) {
            $doc = $this->lock($doc);
            if ($doc->doc_type !== 'delivery_note' || $doc->status !== 'issued') {
                throw new RuntimeException(__('Only issued delivery notes can be marked as delivered.'));
            }
            $receivedBy = trim($receivedBy);
            if ($receivedBy === '') {
                throw new RuntimeException(__('Enter who received the goods.'));
            }
            $doc->fill(['status' => 'delivered', 'received_by' => mb_substr($receivedBy, 0, 150), 'delivered_at' => now()])->save();
            $this->event($doc, 'delivered', 'issued', 'delivered', $user, ['received_by' => $receivedBy]);

            return $doc;
        });
    }

    // ───────────────────────── duplicate / convert ─────────────────────────

    public function duplicate(Document $doc, User $user): Document
    {
        if (! in_array($doc->doc_type, self::DUPLICABLE, true)) {
            throw new RuntimeException(__('Only quotations, proforma invoices and invoices can be duplicated.'));
        }

        return DB::transaction(function () use ($doc, $user) {
            $copy = $this->createDraft($doc->businessid, $doc->doc_type, $this->copyData($doc), $user);
            $this->relate($doc, $copy, 'duplicated', $user);
            $this->event($copy, 'duplicated', null, 'draft', $user, ['from' => $doc->displayNumber()]);

            return $copy;
        });
    }

    public function convert(Document $doc, string $target, User $user): Document
    {
        return DB::transaction(function () use ($doc, $target, $user) {
            $doc = $this->lock($doc);
            if (! in_array($target, (array) $doc->typeConfig('convert'), true)) {
                throw new RuntimeException(__('A :v1 cannot be converted to a :v2.', ['v1' => str_replace('_',' ',$doc->doc_type), 'v2' => str_replace('_',' ',$target)]));
            }
            if (! in_array($doc->status, ['issued', 'converted'], true)) {
                throw new RuntimeException(__('Issue the :v1 before converting it.', ['v1' => str_replace('_',' ',$doc->doc_type)]));
            }
            $existing = DocumentRelation::where('from_document_id', $doc->id)->where('relation', 'converted')
                ->whereHas('to', fn ($q) => $q->where('doc_type', $target)->whereNotIn('status', ['void', 'cancelled']))->with('to')->first();
            if ($existing) {
                throw new RuntimeException(__('Already converted to :v1.', ['v1' => $existing->to->displayNumber()]));
            }
            $data = $this->copyData($doc);
            $data['reference'] = $doc->reference ?: $doc->number;
            $new = $this->createDraft($doc->businessid, $target, $data, $user);
            $this->relate($doc, $new, 'converted', $user);
            $from = $doc->status;
            $doc->update(['status' => 'converted']);
            $this->event($doc, 'converted', $from, 'converted', $user, ['to' => $target, 'document_id' => $new->id]);
            $this->event($new, 'converted_from', null, 'draft', $user, ['from' => $doc->number]);

            return $new;
        });
    }

    private function copyData(Document $doc): array
    {
        return [
            'party_id' => $doc->party_id, 'currency' => $doc->currency, 'language' => $doc->language, 'template_id' => $doc->template_id,
            'reference' => $doc->reference, 'notes' => $doc->notes, 'terms' => $doc->terms, 'footer' => $doc->footer, 'invoice_discount' => $doc->invoice_discount,
            'lines' => $doc->lines()->get()->map(fn ($l) => ['product_id' => $l->product_id, 'description' => $l->description, 'unit' => $l->unit,
                'qty' => $l->qty, 'unit_price' => $l->unit_price, 'discount' => $l->discount])->all(),
        ];
    }

    // ───────────────────────── helpers ─────────────────────────

    public function relate(Document $from, Document $to, string $relation, ?User $user = null): void
    {
        DocumentRelation::firstOrCreate(['from_document_id' => $from->id, 'to_document_id' => $to->id, 'relation' => $relation],
            ['businessid' => $from->businessid, 'created_by' => $user?->id]);
    }

    /** Link a credit / delivery note to the invoice or sales receipt document of its sale (if one exists). */
    private function relateToSource(Document $doc, Transaction $sale, string $relation, User $user): void
    {
        $src = Document::where('businessid', $doc->businessid)->where('transid', $sale->transid)->whereIn('doc_type', ['invoice', 'sales_receipt'])
            ->whereNotIn('status', ['void', 'cancelled'])->first();
        if ($src) {
            $this->relate($src, $doc, $relation, $user);
        }
    }

    public function event(Document $doc, string $event, ?string $from, ?string $to, ?User $user, array $meta = []): DocumentEvent
    {
        return DocumentEvent::create(['businessid' => $doc->businessid, 'document_id' => $doc->id, 'event' => $event, 'from_status' => $from, 'to_status' => $to,
            'user_id' => $user?->id, 'meta' => $meta ?: null, 'ip' => request()?->ip()]);
    }

    public function syncPaymentFlag(string $transid, string $businessid): void
    {
        $t = Transaction::where('businessid', $businessid)->where('transid', $transid)->first();
        if ($t && $t->category !== DocumentStatus::RETURN) {
            $flag = (float) $t->amountpaid + 0.009 >= (float) $t->amounttotal ? 'Paid' : 'Pending';
            if ($t->payment !== $flag) {
                $t->forceFill(['payment' => $flag])->save();
            }
        }
    }

    private function lock(Document $doc): Document
    {
        return Document::where('businessid', $doc->businessid)->whereKey($doc->id)->lockForUpdate()->firstOrFail();
    }

    /**
     * Live payment position of an invoice / sales receipt / credit note from its
     * transaction (payments recorded anywhere in the system count).
     *
     * @return array{total: float, paid: float, balance: float, state: string, awaiting_approval: bool}|null
     */
    public function paymentState(Document $doc): ?array
    {
        if (! in_array($doc->doc_type, ['invoice', 'sales_receipt', 'credit_note'], true) || ! $doc->transid) {
            return null;
        }
        $t = $doc->transaction();
        if (! $t) {
            return null;
        }
        if ($doc->doc_type === 'credit_note') {
            $total = round(-(float) $t->amounttotal, 2);
            $used = round(-(float) $t->amountpaid, 2);

            return ['total' => $total, 'paid' => $used, 'balance' => round($total - $used, 2), 'state' => $total - $used > 0.009 ? 'credit_available' : 'applied', 'awaiting_approval' => false];
        }
        $total = round((float) $t->amounttotal, 2);
        $paid = round((float) $t->amountpaid, 2);
        $balance = round($total - $paid, 2);
        $state = $balance <= 0.009 ? 'paid' : ($paid > 0.009 ? 'partial' : 'unpaid');
        if ($state !== 'paid' && $doc->due_date && $doc->due_date->lt(now()->startOfDay())) {
            $state = 'overdue';
        }

        return ['total' => $total, 'paid' => $paid, 'balance' => max(0.0, $balance), 'state' => $state, 'awaiting_approval' => $t->status === DocumentStatus::PENDING];
    }
}
