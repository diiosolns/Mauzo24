<?php

use App\Models\BankInfo;
use App\Models\Documents\Document;
use App\Models\Documents\DocumentRelation;
use App\Models\Documents\PaymentAllocation;
use App\Models\Operations\PurchaseOrder;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Documents\DocumentNumberer;
use App\Services\Documents\DocumentService;
use App\Services\Documents\SourceDocuments;
use App\Services\Operations\BusinessSettings;
use App\Services\Purchases\PurchaseService;
use App\Services\Sales\SaleService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->bid = $this->biz->businessid;
    $this->soda = productFor($this->biz, ['name' => 'Soda', 'qnty' => 50, 'totalprice' => 5000, 'unitprice' => 100]);
    $this->repair = productFor($this->biz, ['name' => 'Repair', 'cat' => 'Service', 'qnty' => 0, 'totalprice' => 0]);
    $this->customer = customerFor($this->biz);
    $this->docs = app(DocumentService::class);
    $this->source = app(SourceDocuments::class);
    $this->actingAs($this->owner);
});

function quote(array $over = []): Document
{
    $t = test();

    return $t->docs->createDraft($t->bid, $over['type'] ?? 'quotation', array_merge([
        'party_id' => $t->customer->id,
        'lines' => [['product_id' => $t->soda->id, 'qty' => 4, 'unit_price' => 250, 'discount' => 100], ['product_id' => $t->repair->id, 'qty' => 1, 'unit_price' => 1000]],
        'invoice_discount' => 100,
    ], $over), $t->owner);
}

test('numbers are assigned only on issue, unique and sequential per type and year', function () {
    $a = quote();
    expect($a->number)->toBeNull()->and($a->displayNumber())->toBe('DRAFT-'.$a->id);
    $year = now()->format('Y');
    $numbers = collect([$a, quote(), quote()])->map(fn ($d) => $this->docs->issue($d, $this->owner)->number)->all();
    expect($numbers)->toBe(["QT-$year-00001", "QT-$year-00002", "QT-$year-00003"]);
    expect($this->docs->issue(quote(['type' => 'proforma']), $this->owner)->number)->toBe("PI-$year-00001");

    // A prefix change that would re-use a number skips it; the unique index is the final guarantee.
    app(DocumentNumberer::class)->configure($this->bid, 'quotation', 'QT-{YYYY}-', 5, 2, true);
    expect($this->docs->issue(quote(), $this->owner)->number)->toBe("QT-$year-00004");
    expect(fn () => Document::create(['businessid' => $this->bid, 'doc_type' => 'quotation', 'number' => "QT-$year-00001", 'issue_date' => now(), 'public_token' => 'x1']))
        ->toThrow(\Illuminate\Database\QueryException::class);

    // Another business has its own sequence.
    [, $other] = ownerWithBusiness();
    expect(app(DocumentNumberer::class)->next($other->businessid, 'quotation'))->toBe("QT-$year-00001");
});

test('totals are calculated on the server: line and invoice discounts, exclusive tax, exemptions', function () {
    app(BusinessSettings::class)->set($this->bid, ['tax.enabled' => true, 'tax.rate' => 18, 'tax.prices_include_tax' => false]);
    $this->repair->update(['tax_exempt' => true]);
    $d = quote();
    // Soda 4×250 = 1000 − 100 = 900; Repair 1000. Invoice discount 100 spread 900:1000 → 47.37 / 52.63.
    expect($d->subtotal)->toEqual(2000.0)->and($d->discount_total)->toEqual(200.0)
        ->and($d->tax_total)->toEqual(round((900 - 47.37) * 0.18, 2))        // repair is tax exempt
        ->and($d->total)->toEqual(round(1800 + (900 - 47.37) * 0.18, 2));
    expect(fn () => quote(['lines' => [['product_id' => $this->soda->id, 'qty' => 1, 'unit_price' => 100, 'discount' => 150]]]))->toThrow(RuntimeException::class, 'discount is larger');
    expect(fn () => quote(['lines' => [['product_id' => $this->soda->id, 'qty' => -1, 'unit_price' => 100]]]))->toThrow(RuntimeException::class, 'greater than zero');
    expect(fn () => quote(['invoice_discount' => 99999]))->toThrow(RuntimeException::class, 'larger than the total');
    [, $other] = ownerWithBusiness();
    $foreign = productFor($other);
    expect(fn () => quote(['lines' => [['product_id' => $foreign->id, 'qty' => 1, 'unit_price' => 1]]]))->toThrow(RuntimeException::class, 'from this business');
});

test('quotation → proforma → invoice keeps the chain; the invoice posts a credit sale with the same total', function () {
    $q = $this->docs->issue(quote(), $this->owner);
    $pi = $this->docs->convert($q, 'proforma', $this->owner);
    expect($q->fresh()->status)->toBe('converted')->and($pi->status)->toBe('draft')->and($pi->reference)->toBe($q->number);
    expect(fn () => $this->docs->convert($q->fresh(), 'proforma', $this->owner))->toThrow(RuntimeException::class, 'Already converted');
    expect(fn () => $this->docs->convert($pi, 'invoice', $this->owner))->toThrow(RuntimeException::class, 'Issue the proforma');

    $pi = $this->docs->issue($pi, $this->owner);
    $inv = $this->docs->issue($this->docs->convert($pi, 'invoice', $this->owner), $this->owner);
    $sale = Transaction::where('transid', $inv->transid)->firstOrFail();
    expect((float) $sale->amounttotal)->toEqual($inv->total)->and($inv->total)->toEqual($q->total)
        ->and($sale->customerid)->toBe($this->customer->id)->and((float) $sale->amountpaid)->toEqual(0.0)
        ->and((float) $this->soda->fresh()->qnty)->toEqual(46.0);
    expect(DocumentRelation::where('relation', 'converted')->count())->toBe(2)
        ->and($this->docs->paymentState($inv)['state'])->toBe('unpaid');

    // Cancelling a converted draft gives the source its status back.
    $q2 = $this->docs->issue(quote(), $this->owner);
    $draft = $this->docs->convert($q2, 'invoice', $this->owner);
    $this->docs->void($draft, $this->owner, 'Customer changed mind');
    expect($q2->fresh()->status)->toBe('issued')->and($draft->fresh()->status)->toBe('cancelled');
});

test('partial payments produce receipts with allocations; balance, status and overpayment checks', function () {
    $cash = BankInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'bank' => 'Till', 'accno' => '1', 'accname' => 'Till', 'balance' => 0, 'acctype' => 'Cash', 'status' => 'Active', 'kind' => 'cash']);
    $inv = $this->docs->issue(quote(['type' => 'invoice']), $this->owner);
    $r1 = $this->source->recordPayment($inv, ['amount' => 1000, 'method' => 'cash', 'account_id' => $cash->id], $this->owner);
    expect($r1->doc_type)->toBe('payment_receipt')->and($r1->status)->toBe('issued')->and($r1->total)->toEqual(1000.0)
        ->and(PaymentAllocation::where('receipt_document_id', $r1->id)->value('invoice_document_id'))->toBe($inv->id)
        ->and($this->docs->paymentState($inv)['state'])->toBe('partial')
        ->and((float) $cash->fresh()->balance)->toEqual(1000.0);
    expect(fn () => $this->source->recordPayment($inv, ['amount' => $inv->total, 'method' => 'cash'], $this->owner))->toThrow(RuntimeException::class, 'exceeds the balance');
    $this->source->recordPayment($inv, ['amount' => $inv->total - 1000, 'method' => 'mobile_money'], $this->owner);
    expect($this->docs->paymentState($inv))->toMatchArray(['state' => 'paid', 'balance' => 0.0])
        ->and(Transaction::where('transid', $inv->transid)->value('payment'))->toBe('Paid');

    // Voiding a receipt reverses its payment (and the till).
    $this->docs->void($r1, $this->owner, 'Bounced');
    expect($r1->fresh()->status)->toBe('void')->and($this->docs->paymentState($inv)['state'])->toBe('partial')->and((float) $cash->fresh()->balance)->toEqual(0.0);

    // Overdue when unpaid past the due date.
    $late = $this->docs->issue(quote(['type' => 'invoice', 'issue_date' => now()->subDays(40)->toDateString(), 'due_date' => now()->subDays(10)->toDateString()]), $this->owner);
    expect($this->docs->paymentState($late)['state'])->toBe('overdue');
});

test('credit notes: price adjustment settles the invoice, goods return restocks, voiding restores', function () {
    $inv = $this->docs->issue(quote(['type' => 'invoice']), $this->owner);
    $balance = fn () => app(SaleService::class)->customerBalance($this->bid, $this->customer->id);
    $before = $balance();
    $cn = $this->docs->createDraft($this->bid, 'credit_note', ['source_transid' => $inv->transid, 'mode' => 'adjustment',
        'lines' => [['description' => 'Late delivery allowance', 'amount' => 300]], 'notes' => 'Agreed with client'], $this->owner);
    $cn = $this->docs->issue($cn, $this->owner);
    expect($cn->total)->toEqual(300.0)->and($cn->number)->toStartWith('CN-')
        ->and(round($balance(), 2))->toEqual(round($before - 300, 2))
        ->and($this->docs->paymentState($inv)['paid'])->toEqual(300.0)          // credit applied to the invoice
        ->and(DocumentRelation::where('from_document_id', $inv->id)->where('relation', 'credit_note')->exists())->toBeTrue();
    expect(fn () => $this->docs->createDraft($this->bid, 'credit_note', ['source_transid' => $inv->transid, 'mode' => 'adjustment', 'lines' => [['description' => 'x', 'amount' => 999999]]], $this->owner))
        ->toThrow(RuntimeException::class, 'still creditable');

    $line = TransactionDetail::where('transid', $inv->transid)->where('itemid', $this->soda->id)->first();
    $ret = $this->docs->issue($this->docs->createDraft($this->bid, 'credit_note', ['source_transid' => $inv->transid, 'mode' => 'return', 'restock' => true,
        'lines' => [['source_line_id' => $line->id, 'qty' => 2]]], $this->owner), $this->owner);
    expect((float) $this->soda->fresh()->qnty)->toEqual(48.0)->and((float) $line->fresh()->returned_qty)->toEqual(2.0);

    $this->docs->void($ret, $this->owner, 'Entered in error');
    $this->docs->void($cn, $this->owner, 'Entered in error');
    expect((float) $this->soda->fresh()->qnty)->toEqual(46.0)->and((float) $line->fresh()->returned_qty)->toEqual(0.0)
        ->and(round($balance(), 2))->toEqual(round($before, 2))->and($this->docs->paymentState($inv)['paid'])->toEqual(0.0);

    // Issuing a credit note needs sales.refund.
    $cashier = memberWithRole($this->biz, 'cashier');
    $draft = $this->docs->createDraft($this->bid, 'credit_note', ['source_transid' => $inv->transid, 'lines' => [['description' => 'x', 'amount' => 10]]], $cashier);
    expect(fn () => $this->docs->issue($draft, $cashier))->toThrow(RuntimeException::class, 'sales.refund');
});

test('voiding an invoice cancels its sale, returns stock and voids its receipts; issued content is frozen', function () {
    $inv = $this->docs->issue(quote(['type' => 'invoice']), $this->owner);
    $receipt = $this->source->recordPayment($inv, ['amount' => 500, 'method' => 'cash'], $this->owner);
    $snapshot = $inv->fresh()->snapshot;
    $this->biz->update(['name' => 'Renamed Ltd']);
    app(BusinessSettings::class)->set($this->bid, ['documents.footer' => 'New footer']);
    expect($inv->fresh()->snapshot)->toBe($snapshot)->and($inv->fresh()->frozen()['business']['name'])->not->toBe('Renamed Ltd')
        ->and(hash('sha256', $snapshot))->toBe($inv->fresh()->content_hash);
    expect(fn () => $this->docs->updateDraft($inv, ['lines' => []], $this->owner))->toThrow(RuntimeException::class, 'never overwritten');

    $this->docs->void($inv, $this->owner, 'Wrong customer');
    expect($inv->fresh()->status)->toBe('void')->and(Transaction::where('transid', $inv->transid)->value('status'))->toBe('Cancelled')
        ->and((float) $this->soda->fresh()->qnty)->toEqual(50.0)->and($receipt->fresh()->status)->toBe('void');
    expect(fn () => $this->docs->void($inv->fresh(), $this->owner, 'again'))->toThrow(RuntimeException::class, 'already void');
});

test('delivery notes allow partial deliveries up to the quantity sold', function () {
    $inv = $this->docs->issue(quote(['type' => 'invoice']), $this->owner);
    $sale = Transaction::where('transid', $inv->transid)->first();
    $line = TransactionDetail::where('transid', $inv->transid)->where('itemid', $this->soda->id)->first();
    expect(array_keys($this->docs->undelivered($sale)))->toBe([$line->id]);   // services are not delivered
    $dn1 = $this->docs->issue($this->docs->createDraft($this->bid, 'delivery_note', ['source_transid' => $inv->transid, 'lines' => [['source_line_id' => $line->id, 'qty' => 3]]], $this->owner), $this->owner);
    expect(fn () => $this->docs->createDraft($this->bid, 'delivery_note', ['source_transid' => $inv->transid, 'lines' => [['source_line_id' => $line->id, 'qty' => 2]]], $this->owner))
        ->toThrow(RuntimeException::class, 'remain to be delivered');
    $this->docs->markDelivered($dn1, 'Juma (storekeeper)', $this->owner);
    expect($dn1->fresh()->status)->toBe('delivered')->and($this->docs->undelivered($sale)[$line->id]['remaining'])->toEqual(1.0);
});

test('documents from existing records: sale receipt (idempotent), statement, purchase order', function () {
    $sale = app(SaleService::class)->create($this->bid, ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->soda->id, 'qty' => 2, 'unit_price' => 150]],
        'payments' => [['method' => 'cash', 'amount' => 300]]], $this->owner);
    $r = $this->source->fromSale($sale, $this->owner);
    expect($r->doc_type)->toBe('sales_receipt')->and($r->total)->toEqual(300.0)->and($r->lines)->toHaveCount(1)
        ->and($this->source->fromSale($sale, $this->owner)->id)->toBe($r->id);

    $inv = $this->docs->issue(quote(['type' => 'invoice']), $this->owner);
    $st = $this->source->statement($this->bid, $this->customer, CarbonImmutable::now()->subMonth(), CarbonImmutable::now(), $this->owner);
    expect($st->doc_type)->toBe('statement')->and($st->status)->toBe('issued')->and($st->total)->toEqual(round(300 - 300 + $inv->total, 2))
        ->and(collect($st->meta['rows'])->pluck('type')->all())->toContain('Invoice', 'Payment');

    $supplier = customerFor($this->biz, 'Supplier');
    $po = app(PurchaseService::class)->createOrder($this->bid, $supplier->id, [['product_id' => $this->soda->id, 'qty' => 10, 'unit_cost' => 90]], ['submit' => true], $this->owner);
    $po = PurchaseOrder::find($po->id);
    if ($po->status === 'draft') {
        $po = app(PurchaseService::class)->submitOrder($po);
    }
    $doc = $this->source->fromPurchaseOrder($po, $this->owner);
    expect($doc->number)->toBe($po->po_number)->and($doc->party_type)->toBe('supplier')->and($doc->total)->toEqual(900.0)
        ->and($this->source->fromPurchaseOrder($po, $this->owner)->id)->toBe($doc->id);
});
