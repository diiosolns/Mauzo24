<?php

/*
 * AP-03: removing a line from a sale or purchase reverses its stock and keeps payments right.
 */

use App\Models\AuditLog;
use App\Models\BankInfo;
use App\Models\Operations\StockMovement;
use App\Models\Operations\TransactionPayment;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Inventory\StockLedger;
use App\Services\Operations\BusinessSettings;
use App\Services\Purchases\PurchaseService;
use App\Services\Sales\SaleService;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->bid = $this->biz->businessid;
    $this->till = BankInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'bank' => 'Cash', 'accno' => 'T1', 'accname' => 'Till',
        'balance' => 0, 'acctype' => 'Cash', 'status' => 'Active', 'kind' => 'cash']);
    $this->sugar = productFor($this->biz, ['name' => 'Sugar', 'qnty' => 50, 'unitprice' => 2000, 'totalprice' => 100000, 'selling_price' => 3000]);
    $this->rice = productFor($this->biz, ['name' => 'Rice', 'qnty' => 20, 'unitprice' => 10000, 'totalprice' => 200000, 'selling_price' => 15000]);
    app(StockLedger::class)->recordOpening($this->sugar, $this->owner->id);
    app(StockLedger::class)->recordOpening($this->rice, $this->owner->id);
});

function saleOf(array $items, float $paid, $test): Transaction
{
    return app(SaleService::class)->create($test->bid, [
        'customer_id' => customerFor($test->biz)->id,
        'items' => array_map(fn ($i) => ['product_id' => $i[0]->id, 'qty' => $i[1], 'unit_price' => $i[2]], $items),
        'payments' => $paid > 0 ? [['method' => 'cash', 'amount' => $paid, 'account_id' => $test->till->id]] : [],
    ], $test->owner);
}

test('removing a sale line puts its stock back at cost and keeps a partial payment', function () {
    $sale = saleOf([[$this->sugar, 10, 3000], [$this->rice, 2, 15000]], 20000, $this);   // total 60,000; 20,000 paid
    expect((float) $this->sugar->fresh()->qnty)->toBe(40.0)->and((float) $this->sugar->fresh()->totalprice)->toBe(80000.0);

    $line = TransactionDetail::where('transid', $sale->transid)->where('itemid', $this->sugar->id)->sole();
    $this->actingAs($this->owner)->delete(route('transactionitem.destroy', $line->id))->assertSessionHas('success');

    $sale->refresh();
    expect((float) $sale->amounttotal)->toBe(30000.0)
        ->and((float) $sale->amountpaid)->toBe(20000.0)                     // kept: not more than the new total (old code forced 30,000)
        ->and($sale->payment)->toBe('Pending')
        ->and((float) $this->sugar->fresh()->qnty)->toBe(50.0)
        ->and((float) $this->sugar->fresh()->totalprice)->toBe(100000.0)     // back at the cost it left with
        ->and((float) $this->rice->fresh()->qnty)->toBe(18.0)
        ->and(StockMovement::where('product_id', $this->sugar->id)->where('reference_type', 'sale_line_removed')->value('quantity'))->toEqual(10)
        ->and((float) $this->till->fresh()->balance)->toBe(20000.0)
        ->and(AuditLog::where('event', 'transaction.line_deleted')->latest('id')->first()->new_values)->toMatchArray(['old_total' => 60000, 'new_total' => 30000, 'stock_qty' => 10]);
});

test('when the payment exceeds the new total, the excess is refunded through the account', function () {
    $sale = saleOf([[$this->sugar, 10, 3000], [$this->rice, 2, 15000]], 60000, $this);   // fully paid
    $line = TransactionDetail::where('transid', $sale->transid)->where('itemid', $this->rice->id)->sole();
    $this->actingAs($this->owner)->delete(route('transactionitem.destroy', $line->id))->assertSessionHas('success');

    $sale->refresh();
    $active = TransactionPayment::where('transid', $sale->transid)->where('status', 'active')->get();
    expect((float) $sale->amounttotal)->toBe(30000.0)->and((float) $sale->amountpaid)->toBe(30000.0)->and($sale->payment)->toBe('Paid')
        ->and($active)->toHaveCount(1)->and((float) $active[0]->amount)->toBe(30000.0)
        ->and(TransactionPayment::where('transid', $sale->transid)->where('status', 'reversed')->count())->toBe(1)
        ->and((float) $this->till->fresh()->balance)->toBe(30000.0)          // 30,000 paid back out of the till
        ->and((float) $this->rice->fresh()->qnty)->toBe(20.0);
    expect(session('success'))->toContain('30,000.00 paid above the new total was refunded');
});

test('removing a purchase line takes its goods out at the line cost, never below zero stock', function () {
    $supplier = customerFor($this->biz, 'Supplier');
    $grn = app(PurchaseService::class)->receive($this->bid, $supplier->id, [
        ['product_id' => $this->sugar->id, 'qty' => 10, 'unit_cost' => 2200], ['product_id' => $this->rice->id, 'qty' => 5, 'unit_cost' => 11000],
    ], [], $this->owner);
    $bill = Transaction::where('businessid', $this->bid)->where('category', 'Bill')->latest('id')->firstOrFail();
    expect((float) $this->sugar->fresh()->qnty)->toBe(60.0)->and((float) $bill->amounttotal)->toBe(77000.0);

    $line = TransactionDetail::where('transid', $bill->transid)->where('itemid', $this->sugar->id)->sole();
    $this->actingAs($this->owner)->delete(route('transactionitem.destroy', $line->id))->assertSessionHas('success');
    expect((float) $bill->fresh()->amounttotal)->toBe(55000.0)
        ->and((float) $this->sugar->fresh()->qnty)->toBe(50.0)
        ->and((float) $this->sugar->fresh()->totalprice)->toBe(100000.0);    // 122,000 − 10 × 2,200

    // Most of the rice was already sold: only what is left can come out (floored at zero).
    saleOf([[$this->rice, 23, 15000]], 0, $this);
    expect((float) $this->rice->fresh()->qnty)->toBe(2.0);
    $riceLine = TransactionDetail::where('transid', $bill->transid)->where('itemid', $this->rice->id)->sole();
    TransactionDetail::create($riceLine->replicate()->fill(['name' => 'Extra', 'itemid' => 0, 'qnty' => 1, 'total_amount' => 0, 'material_cost' => 0])->toArray());
    $this->delete(route('transactionitem.destroy', $riceLine->id))->assertSessionHas('success');
    expect((float) $this->rice->fresh()->qnty)->toBe(0.0)
        ->and(StockMovement::where('product_id', $this->rice->id)->where('reference_type', 'purchase_line_removed')->value('quantity'))->toEqual(-2);
});

test('lines cannot be removed when it would hide stock or money effects', function () {
    $sale = saleOf([[$this->sugar, 1, 3000]], 3000, $this);
    $only = TransactionDetail::where('transid', $sale->transid)->sole();
    $this->actingAs($this->owner)->delete(route('transactionitem.destroy', $only->id))->assertSessionHas('error');
    expect(TransactionDetail::whereKey($only->id)->exists())->toBeTrue();
    expect(session('error'))->toContain('only line');

    $sale2 = saleOf([[$this->sugar, 4, 3000], [$this->rice, 1, 15000]], 0, $this);
    $sugarLine = TransactionDetail::where('transid', $sale2->transid)->where('itemid', $this->sugar->id)->sole();
    app(SaleService::class)->createReturn($sale2, [$sugarLine->id => 1], $this->owner, 'Broken');
    $this->delete(route('transactionitem.destroy', $sugarLine->id))->assertSessionHas('error');
    expect(session('error'))->toContain('already returned')->and(TransactionDetail::whereKey($sugarLine->id)->exists())->toBeTrue();
});

test('lines of a cancelled sale cannot be removed and another business cannot touch them', function () {
    $sale = saleOf([[$this->sugar, 2, 3000], [$this->rice, 1, 15000]], 0, $this);
    app(SaleService::class)->cancel($sale, $this->owner, 'Mistake');
    $stock = (float) $this->sugar->fresh()->qnty;
    $line = TransactionDetail::where('transid', $sale->transid)->where('itemid', $this->sugar->id)->sole();
    $this->actingAs($this->owner)->delete(route('transactionitem.destroy', $line->id))->assertSessionHas('error');
    expect((float) $this->sugar->fresh()->qnty)->toBe($stock);               // no double reversal

    [$otherOwner] = ownerWithBusiness();
    $this->actingAs($otherOwner)->delete(route('transactionitem.destroy', $line->id))->assertNotFound();
});

test('negative stock allowed: a purchase line comes out in full', function () {
    app(BusinessSettings::class)->set($this->bid, ['stock.allow_negative' => true]);
    $supplier = customerFor($this->biz, 'Supplier');
    app(PurchaseService::class)->receive($this->bid, $supplier->id, [
        ['product_id' => $this->rice->id, 'qty' => 5, 'unit_cost' => 11000], ['product_id' => $this->sugar->id, 'qty' => 1, 'unit_cost' => 2000],
    ], [], $this->owner);
    saleOf([[$this->rice, 25, 15000]], 0, $this);
    $bill = Transaction::where('businessid', $this->bid)->where('category', 'Bill')->latest('id')->firstOrFail();
    $line = TransactionDetail::where('transid', $bill->transid)->where('itemid', $this->rice->id)->sole();
    $this->actingAs($this->owner)->delete(route('transactionitem.destroy', $line->id))->assertSessionHas('success');
    expect((float) $this->rice->fresh()->qnty)->toBe(-5.0);
});
