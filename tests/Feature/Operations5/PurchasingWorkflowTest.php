<?php

use App\Models\BankInfo;
use App\Models\Operations\StockBatch;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Purchases\PurchaseService;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->actingAs($this->owner);
    $this->bid = $this->biz->businessid;
    $this->flour = productFor($this->biz, ['name' => 'Flour', 'qnty' => 0, 'totalprice' => 0, 'unitprice' => 1000]);
    $this->sugar = productFor($this->biz, ['name' => 'Sugar', 'qnty' => 0, 'totalprice' => 0, 'unitprice' => 2000]);
    $this->supplier = customerFor($this->biz, 'Supplier');
    $this->bank = BankInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'bank' => 'CRDB', 'accno' => '01', 'accname' => 'Main',
        'balance' => 100000, 'acctype' => 'Current', 'status' => 'Active', 'kind' => 'bank']);
    $this->svc = app(PurchaseService::class);
});

test('purchase orders are received in partial deliveries, each creating a supplier invoice and stock', function () {
    $po = $this->svc->createOrder($this->bid, $this->supplier->id, [
        ['product_id' => $this->flour->id, 'qty' => 10, 'unit_cost' => 1000], ['product_id' => $this->sugar->id, 'qty' => 5, 'unit_cost' => 2000],
    ], ['expected_date' => now()->addWeek()->toDateString()], $this->owner);
    expect($po->po_number)->toStartWith('PO-')->and($po->status)->toBe('ordered')->and($po->total)->toBe(20000.0);

    [$flourLine, $sugarLine] = $po->lines->all();
    $grn1 = $this->svc->receive($this->bid, $this->supplier->id, [
        ['product_id' => $this->flour->id, 'qty' => 6, 'unit_cost' => 1000, 'purchase_order_line_id' => $flourLine->id, 'batch_no' => 'F-1', 'expiry_date' => '2027-03-01'],
    ], ['supplier_invoice_no' => 'INV-77'], $this->owner, $po);
    expect($po->fresh()->status)->toBe('partially_received')->and((float) $this->flour->fresh()->qnty)->toBe(6.0)
        ->and(StockBatch::where('batch_no', 'F-1')->value('qty_remaining'))->toEqual(6.0);
    $bill1 = Transaction::where('transid', $grn1->transid)->firstOrFail();
    expect($bill1->type)->toBe('Purchase')->and($bill1->category)->toBe('Bill')->and((float) $bill1->amounttotal)->toBe(6000.0)->and($bill1->external_ref)->toBe('INV-77');

    expect(fn () => $this->svc->receive($this->bid, $this->supplier->id, [['product_id' => $this->flour->id, 'qty' => 5, 'unit_cost' => 1000, 'purchase_order_line_id' => $flourLine->id]], [], $this->owner, $po->fresh()))
        ->toThrow(RuntimeException::class, 'still outstanding');

    $this->svc->receive($this->bid, $this->supplier->id, [
        ['product_id' => $this->flour->id, 'qty' => 4, 'unit_cost' => 1100, 'purchase_order_line_id' => $flourLine->id],
        ['product_id' => $this->sugar->id, 'qty' => 5, 'unit_cost' => 2000, 'purchase_order_line_id' => $sugarLine->id],
    ], [], $this->owner, $po->fresh());
    expect($po->fresh()->status)->toBe('received')->and((float) $this->flour->fresh()->totalprice)->toBe(10400.0)
        ->and($this->svc->supplierBalance($this->bid, $this->supplier->id))->toBe(20400.0);
});

test('supplier payments are allocated oldest-first and posted to the bank account', function () {
    $g1 = $this->svc->receive($this->bid, $this->supplier->id, [['product_id' => $this->flour->id, 'qty' => 2, 'unit_cost' => 1000]], ['received_date' => now()->subDays(5)->toDateString()], $this->owner);
    $g2 = $this->svc->receive($this->bid, $this->supplier->id, [['product_id' => $this->sugar->id, 'qty' => 1, 'unit_cost' => 2000]], [], $this->owner);

    $this->svc->paySupplier($this->bid, $this->supplier, 3000, ['method' => 'bank_transfer', 'account_id' => $this->bank->id, 'reference' => 'TT-1']);
    expect((float) Transaction::where('transid', $g1->transid)->value('amountpaid'))->toBe(2000.0)
        ->and(Transaction::where('transid', $g1->transid)->value('payment'))->toBe('Paid')
        ->and((float) Transaction::where('transid', $g2->transid)->value('amountpaid'))->toBe(1000.0)
        ->and((float) $this->bank->fresh()->balance)->toBe(97000.0)
        ->and($this->svc->supplierBalance($this->bid, $this->supplier->id))->toBe(1000.0);
    expect(fn () => $this->svc->paySupplier($this->bid, $this->supplier, 5000, ['method' => 'cash']))->toThrow(RuntimeException::class);
});

test('returns to the supplier take stock out at cost and reduce what is owed', function () {
    $g = $this->svc->receive($this->bid, $this->supplier->id, [['product_id' => $this->flour->id, 'qty' => 10, 'unit_cost' => 1000]], [], $this->owner);
    $bill = Transaction::where('transid', $g->transid)->firstOrFail();
    $line = TransactionDetail::where('transid', $bill->transid)->first();

    $debit = $this->svc->returnToSupplier($bill, [$line->id => 3], $this->owner, 'Torn bags');
    expect($debit->category)->toBe('Return')->and((float) $debit->amounttotal)->toBe(-3000.0)
        ->and((float) $this->flour->fresh()->qnty)->toBe(7.0)->and((float) $this->flour->fresh()->totalprice)->toBe(7000.0)
        ->and($this->svc->supplierBalance($this->bid, $this->supplier->id))->toBe(7000.0);
    expect(fn () => $this->svc->returnToSupplier($bill, [$line->id => 8], $this->owner, 'x'))->toThrow(RuntimeException::class, 'can still be returned');
});

test('a supplier invoice is cancelled only while its stock is still on hand and nothing was paid', function () {
    $g = $this->svc->receive($this->bid, $this->supplier->id, [['product_id' => $this->flour->id, 'qty' => 5, 'unit_cost' => 1000]], [], $this->owner);
    $bill = Transaction::where('transid', $g->transid)->firstOrFail();
    app(\App\Services\Inventory\StockLedger::class)->issue($this->flour->fresh(), 3, 'sale');
    expect(fn () => $this->svc->cancelBill($bill, $this->owner, 'Wrong supplier'))->toThrow(RuntimeException::class, 'already been sold');

    $g2 = $this->svc->receive($this->bid, $this->supplier->id, [['product_id' => $this->sugar->id, 'qty' => 2, 'unit_cost' => 2000]], [], $this->owner);
    $bill2 = Transaction::where('transid', $g2->transid)->firstOrFail();
    $this->svc->cancelBill($bill2, $this->owner, 'Duplicate');
    expect($bill2->fresh()->status)->toBe('Cancelled')->and((float) $this->sugar->fresh()->qnty)->toBe(0.0);
});

test('orders can be cancelled before receipt and closed short after a partial delivery', function () {
    $po = $this->svc->createOrder($this->bid, $this->supplier->id, [['product_id' => $this->flour->id, 'qty' => 10, 'unit_cost' => 1000]], ['submit' => false], $this->owner);
    expect($po->status)->toBe('draft');
    $this->svc->submitOrder($po);
    $this->svc->receive($this->bid, $this->supplier->id, [['product_id' => $this->flour->id, 'qty' => 4, 'unit_cost' => 1000, 'purchase_order_line_id' => $po->lines->first()->id]], [], $this->owner, $po->fresh());
    expect(fn () => $this->svc->cancelOrder($po->fresh(), 'no'))->toThrow(RuntimeException::class);
    expect($this->svc->closeOrder($po->fresh())->status)->toBe('received');

    $other = $this->svc->createOrder($this->bid, $this->supplier->id, [['product_id' => $this->sugar->id, 'qty' => 1, 'unit_cost' => 2000]], [], $this->owner);
    expect($this->svc->cancelOrder($other, 'Not needed')->status)->toBe('cancelled');
    [$otherOwner, $otherBiz] = ownerWithBusiness();
    expect(fn () => $this->svc->createOrder($otherBiz->businessid, $this->supplier->id, [['product_id' => $this->flour->id, 'qty' => 1, 'unit_cost' => 1]], [], $otherOwner))
        ->toThrow(RuntimeException::class, 'Supplier not found');
});
