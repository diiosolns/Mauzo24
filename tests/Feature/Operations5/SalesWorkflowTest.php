<?php

use App\Models\BankInfo;
use App\Models\Operations\StockMovement;
use App\Models\Operations\TransactionPayment;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Operations\BusinessSettings;
use App\Services\Sales\SalePricing;
use App\Services\Sales\SaleService;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->actingAs($this->owner);
    $this->bid = $this->biz->businessid;
    $this->soda = productFor($this->biz, ['name' => 'Soda', 'qnty' => 20, 'totalprice' => 2000, 'unitprice' => 100, 'selling_price' => 150]);
    $this->rice = productFor($this->biz, ['name' => 'Rice', 'qnty' => 10, 'totalprice' => 5000, 'unitprice' => 500, 'selling_price' => 800]);
    $this->customer = customerFor($this->biz);
    $this->cash = BankInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'bank' => 'Till', 'accno' => 'CASH', 'accname' => 'Cash till',
        'balance' => 0, 'acctype' => 'Cash', 'status' => 'Active', 'kind' => 'cash']);
    $this->sales = app(SaleService::class);
});

test('pricing applies line and invoice discounts and tax (inclusive and exclusive)', function () {
    $r = SalePricing::calculate([['qty' => 2, 'unit_price' => 1180, 'discount' => 0], ['qty' => 1, 'unit_price' => 1180, 'discount' => 180]], 0, true, 18, true);
    expect($r['gross'])->toBe(3540.0)->and($r['discount'])->toBe(180.0)->and($r['total'])->toBe(3360.0)
        ->and($r['tax'])->toBe(512.54)->and($r['revenue'])->toBe(2847.46);

    $ex = SalePricing::calculate([['qty' => 1, 'unit_price' => 1000]], 100, true, 18, false);
    expect($ex['revenue'])->toBe(900.0)->and($ex['tax'])->toBe(162.0)->and($ex['total'])->toBe(1062.0)->and($ex['discount_percent'])->toBe(10.0);

    $exempt = SalePricing::calculate([['qty' => 1, 'unit_price' => 1000, 'tax_exempt' => true]], 0, true, 18, true);
    expect($exempt['tax'])->toBe(0.0)->and($exempt['total'])->toBe(1000.0);
});

test('a POS sale with split payment and change posts stock, cost of goods and money', function () {
    $sale = $this->sales->create($this->bid, [
        'customer_id' => $this->customer->id,
        'items' => [['product_id' => $this->soda->id, 'qty' => 4, 'unit_price' => 150], ['product_id' => $this->rice->id, 'qty' => 1, 'unit_price' => 800, 'discount' => 50]],
        'invoice_discount' => 50,
        'payments' => [['method' => 'mobile_money', 'amount' => 600], ['method' => 'cash', 'amount' => 1000, 'account_id' => $this->cash->id]],  // 300 change
    ], $this->owner);

    expect($sale->status)->toBe('Closed')->and((float) $sale->amounttotal)->toBe(1300.0)->and((float) $sale->discount)->toBe(100.0)
        ->and((float) $sale->amountpaid)->toBe(1300.0)->and($sale->payment)->toBe('Paid')->and($sale->source)->toBe('pos');
    expect((float) $this->soda->fresh()->qnty)->toBe(16.0)->and((float) $this->rice->fresh()->qnty)->toBe(9.0);
    expect(TransactionDetail::where('transid', $sale->transid)->sum('material_cost'))->toEqual(900.0);   // 4×100 + 1×500
    expect(TransactionPayment::where('transid', $sale->transid)->pluck('amount', 'method')->all())->toEqual(['mobile_money' => 600.0, 'cash' => 700.0])
        ->and((float) $this->cash->fresh()->balance)->toBe(700.0);
});

test('credit sales need a customer and respect the credit limit', function () {
    expect(fn () => $this->sales->create($this->bid, ['items' => [['product_id' => $this->soda->id, 'qty' => 1, 'unit_price' => 150]]], $this->owner))
        ->toThrow(RuntimeException::class, 'need a registered customer');

    $this->customer->update(['credit_limit' => 500]);
    $cashier = memberWithRole($this->biz, 'cashier');
    $held = $this->sales->create($this->bid, ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->rice->id, 'qty' => 1, 'unit_price' => 800]]], $cashier);
    expect($held->status)->toBe('Pending')->and($held->remarks)->toContain('credit limit')
        ->and((float) $this->rice->fresh()->qnty)->toBe(10.0);   // no stock until approved

    $approved = $this->sales->approve($held, $this->owner);
    expect($approved->status)->toBe('Closed')->and($approved->approved_by)->toBe($this->owner->id)->and((float) $this->rice->fresh()->qnty)->toBe(9.0);

    app(BusinessSettings::class)->set($this->bid, ['sales.credit_limit_action' => 'block']);
    expect(fn () => $this->sales->create($this->bid, ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->soda->id, 'qty' => 1, 'unit_price' => 150]]], $cashier))
        ->toThrow(RuntimeException::class, 'credit limit');
});

test('large discounts are held for approval and rejection refunds payments', function () {
    app(BusinessSettings::class)->set($this->bid, ['sales.max_discount_percent' => 10]);
    $cashier = memberWithRole($this->biz, 'cashier');
    $held = $this->sales->create($this->bid, ['items' => [['product_id' => $this->soda->id, 'qty' => 2, 'unit_price' => 150, 'discount' => 100]],
        'payments' => [['method' => 'cash', 'amount' => 200, 'account_id' => $this->cash->id]]], $cashier);
    expect($held->status)->toBe('Pending')->and((float) $this->cash->fresh()->balance)->toBe(200.0);

    $this->sales->reject($held, $this->owner, 'Too much discount');
    expect($held->fresh()->status)->toBe('Rejected')->and((float) $this->cash->fresh()->balance)->toBe(0.0)
        ->and((float) $this->soda->fresh()->qnty)->toBe(20.0);
});

test('cancelling a sale returns stock and money and keeps the record', function () {
    $sale = $this->sales->create($this->bid, ['items' => [['product_id' => $this->soda->id, 'qty' => 5, 'unit_price' => 150]],
        'payments' => [['method' => 'cash', 'amount' => 750, 'account_id' => $this->cash->id]]], $this->owner);
    $this->sales->cancel($sale, $this->owner, 'Customer changed mind');

    expect($sale->fresh()->status)->toBe('Cancelled')->and($sale->fresh()->cancel_reason)->toBe('Customer changed mind')
        ->and((float) $this->soda->fresh()->qnty)->toBe(20.0)->and((float) $this->soda->fresh()->totalprice)->toBe(2000.0)
        ->and((float) $this->cash->fresh()->balance)->toBe(0.0)
        ->and(Transaction::where('transid', $sale->transid)->exists())->toBeTrue();
    expect(fn () => $this->sales->cancel($sale->fresh(), $this->owner, 'again'))->toThrow(RuntimeException::class);
});

test('partial returns create a credit note, restock at original cost and refund', function () {
    $sale = $this->sales->create($this->bid, ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->soda->id, 'qty' => 4, 'unit_price' => 150]],
        'payments' => [['method' => 'cash', 'amount' => 600, 'account_id' => $this->cash->id]]], $this->owner);
    $line = TransactionDetail::where('transid', $sale->transid)->first();

    $return = $this->sales->createReturn($sale, [$line->id => 1], $this->owner, 'Broken seal', ['method' => 'cash', 'account_id' => $this->cash->id]);
    expect($return->category)->toBe('Return')->and($return->reference_transid)->toBe($sale->transid)
        ->and((float) $return->amounttotal)->toBe(-150.0)->and((float) $return->amountpaid)->toBe(-150.0)
        ->and((float) $line->fresh()->returned_qty)->toBe(1.0)
        ->and((float) $this->soda->fresh()->qnty)->toBe(17.0)->and((float) $this->cash->fresh()->balance)->toBe(450.0);
    expect(StockMovement::where('reference_id', $return->transid)->value('unit_cost'))->toBe(100.0);

    expect(fn () => $this->sales->createReturn($sale, [$line->id => 4], $this->owner, 'too many'))->toThrow(RuntimeException::class, 'can still be returned');

    // No refund → customer credit reduces what they owe.
    $credit = $this->sales->createReturn($sale, [$line->id => 1], $this->owner, 'Credit');
    expect($this->sales->customerBalance($this->bid, $this->customer->id))->toBe(-150.0);
    expect(fn () => $this->sales->cancel($sale->fresh(), $this->owner, 'x'))->toThrow(RuntimeException::class, 'has returns');
});

test('exchanges apply the return as payment for the new items', function () {
    $sale = $this->sales->create($this->bid, ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->soda->id, 'qty' => 2, 'unit_price' => 150]],
        'payments' => [['method' => 'cash', 'amount' => 300]]], $this->owner);
    $line = TransactionDetail::where('transid', $sale->transid)->first();

    [$return, $new] = $this->sales->exchange($sale, [$line->id => 2], [['product_id' => $this->rice->id, 'qty' => 1, 'unit_price' => 800]],
        [['method' => 'cash', 'amount' => 500]], $this->owner, 'Wanted rice instead');

    expect((float) $return->amounttotal)->toBe(-300.0)->and((float) $return->amountpaid)->toBe(-300.0)
        ->and((float) $new->amounttotal)->toBe(800.0)->and((float) $new->amountpaid)->toBe(800.0)
        ->and($new->reference_transid)->toBe($return->transid)
        ->and((float) $this->soda->fresh()->qnty)->toBe(20.0)->and((float) $this->rice->fresh()->qnty)->toBe(9.0)
        ->and($this->sales->customerBalance($this->bid, $this->customer->id))->toBe(0.0);
});

test('customer payments are allocated to the oldest open invoices', function () {
    $a = $this->sales->create($this->bid, ['customer_id' => $this->customer->id, 'transdate' => now()->subDays(10)->toDateString(), 'items' => [['product_id' => $this->soda->id, 'qty' => 2, 'unit_price' => 150]]], $this->owner);
    $b = $this->sales->create($this->bid, ['customer_id' => $this->customer->id, 'items' => [['product_id' => $this->rice->id, 'qty' => 1, 'unit_price' => 800]]], $this->owner);
    expect($this->sales->customerBalance($this->bid, $this->customer->id))->toBe(1100.0);

    $made = $this->sales->receiveCustomerPayment($this->bid, $this->customer, 500, 'cash', $this->cash->id, 'Receipt 12');
    expect(count($made))->toBe(2)->and((float) $a->fresh()->amountpaid)->toBe(300.0)->and($a->fresh()->payment)->toBe('Paid')
        ->and((float) $b->fresh()->amountpaid)->toBe(200.0)->and($this->sales->customerBalance($this->bid, $this->customer->id))->toBe(600.0)
        ->and((float) $this->cash->fresh()->balance)->toBe(500.0);
    expect(fn () => $this->sales->receiveCustomerPayment($this->bid, $this->customer, 700, 'cash', null, null))->toThrow(RuntimeException::class);
});

test('a sale cannot sell more than is in stock', function () {
    expect(fn () => $this->sales->create($this->bid, ['items' => [['product_id' => $this->rice->id, 'qty' => 11, 'unit_price' => 800]], 'payments' => [['method' => 'cash', 'amount' => 8800]]], $this->owner))
        ->toThrow(\App\Services\Inventory\InsufficientStock::class);
    expect(Transaction::count())->toBe(0)->and(TransactionPayment::count())->toBe(0);   // fully rolled back
});
