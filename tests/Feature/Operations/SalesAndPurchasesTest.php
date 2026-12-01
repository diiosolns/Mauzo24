<?php

use App\Models\AuditLog;
use App\Models\Transaction;
use App\Models\TransactionDetail;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->customer = customerFor($this->biz);
    $this->supplier = customerFor($this->biz, 'Supplier');
    // qnty 10, totalprice 1000 => average cost 100
    $this->product = productFor($this->biz, ['qnty' => 10, 'unitprice' => 100, 'totalprice' => 1000]);
});

function salePayload($test, array $overrides = []): array
{
    return array_merge([
        'transdate' => now()->toDateString(),
        'duedate' => now()->toDateString(),
        'customerid' => $test->customer->id,
        'delivery' => 'Done',
        'amounttotal' => 450,
        'amountpaid' => 450,
        'items' => [['itemid' => $test->product->id, 'qnty' => 3, 'total_amount' => 450]],
    ], $overrides);
}

test('a sale records header, lines, profit and decrements stock (legacy arithmetic)', function () {
    $this->actingAs($this->owner)->post(route('sales.store'), salePayload($this))
        ->assertRedirect(route('sales.index'));

    $t = Transaction::where('businessid', $this->biz->businessid)->sole();
    expect($t->type)->toBe('Income')
        ->and($t->category)->toBe('Invoice')
        ->and($t->transid)->toBe('24'.str_pad((string) $t->id, 6, '0', STR_PAD_LEFT));

    $line = TransactionDetail::where('transid', $t->transid)->sole();
    expect($line->type)->toBe('Sale')
        ->and((float) $line->unit_cost)->toBe(150.0)
        ->and((float) $line->material_cost)->toBe(300.0)
        ->and((float) $line->profit_bex)->toBe(150.0);

    $p = $this->product->fresh();
    expect((float) $p->qnty)->toBe(7.0)->and((float) $p->totalprice)->toBe(700.0);
    expect(AuditLog::where('event', 'sale.created')->exists())->toBeTrue();
});

test('a sale with a service line uses the dropdown rate split', function () {
    $service = \App\Models\Dropdown::create(['businessid' => $this->biz->businessid, 'userid' => $this->owner->id, 'keyword' => 'Delivery', 'rate' => 40, 'cat' => 'Source']);

    $this->actingAs($this->owner)->post(route('sales.store'), salePayload($this, [
        'items' => [],
        'amounttotal' => 200, 'amountpaid' => 200,
        'services' => [['serviceid' => $service->id, 'qnty' => 2, 'total_amount' => 200]],
    ]))->assertRedirect(route('sales.index'));

    $line = TransactionDetail::where('type', 'Income')->sole();
    expect((float) $line->profit_bex)->toBe(80.0)->and((float) $line->material_cost)->toBe(120.0);
});

test('overselling is rejected and fully rolled back', function () {
    $this->actingAs($this->owner)->post(route('sales.store'), salePayload($this, [
        'items' => [['itemid' => $this->product->id, 'qnty' => 11, 'total_amount' => 1100]],
    ]))->assertSessionHasErrors('error');

    expect(Transaction::count())->toBe(0)
        ->and(TransactionDetail::count())->toBe(0)
        ->and((float) $this->product->fresh()->qnty)->toBe(10.0);
});

test('a purchase increments stock and value', function () {
    $this->actingAs($this->owner)->post(route('purchases.store'), [
        'transdate' => now()->toDateString(),
        'duedate' => now()->toDateString(),
        'customerid' => $this->supplier->id,
        'delivery' => 'Done',
        'amounttotal' => 500,
        'amountpaid' => 500,
        'items' => [['itemid' => $this->product->id, 'qnty' => 5, 'total_amount' => 500]],
    ])->assertRedirect(route('purchases.index'));

    $t = Transaction::sole();
    expect($t->type)->toBe('Purchase')->and($t->category)->toBe('Bill');
    $p = $this->product->fresh();
    expect((float) $p->qnty)->toBe(15.0)->and((float) $p->totalprice)->toBe(1500.0);
});

test('a purchase without items is a validation error, not a crash', function () {
    $this->actingAs($this->owner)->post(route('purchases.store'), [
        'transdate' => now()->toDateString(), 'duedate' => now()->toDateString(),
        'customerid' => $this->supplier->id, 'delivery' => 'Done', 'amounttotal' => 0, 'amountpaid' => 0,
    ])->assertSessionHasErrors('items');
});

test('quick (easy) sale and purchase keep legacy behaviour', function () {
    $this->actingAs($this->owner)->post(route('sales.store_easy'), [
        'transdate' => now()->toDateString(), 'customerid' => $this->customer->id, 'amounttotal' => 100, 'itemid' => $this->product->id,
    ])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post(route('purchases.store_easy'), [
        'transdate' => now()->toDateString(), 'customerid' => $this->supplier->id, 'amounttotal' => 100, 'itemid' => $this->product->id,
    ])->assertSessionHasNoErrors();

    $sale = TransactionDetail::where('type', 'Sale')->sole();
    expect((float) $sale->profit_bex)->toBe(20.0);
    // Legacy: easy entries do not move stock.
    expect((float) $this->product->fresh()->qnty)->toBe(10.0);
});

test('scan store only accepts Income or Purchase as type', function () {
    $this->actingAs($this->owner)->post(route('transaction.scan_store'), [
        'transdate' => now()->toDateString(), 'customerid' => $this->customer->id, 'type' => 'Gift',
        'amounttotal' => 100, 'amountpaid' => 100,
        'items' => [['itemid' => $this->product->id, 'qnty' => 1, 'price' => 100]],
    ])->assertSessionHasErrors('type');
});

test('scan purchase may exceed current stock (old code wrongly blocked it)', function () {
    $this->actingAs($this->owner)->post(route('transaction.scan_store'), [
        'transdate' => now()->toDateString(), 'customerid' => $this->supplier->id, 'type' => 'Purchase',
        'amounttotal' => 2000, 'amountpaid' => 2000,
        'items' => [['itemid' => $this->product->id, 'qnty' => 20, 'price' => 100]],
    ])->assertSessionHasNoErrors();

    expect((float) $this->product->fresh()->qnty)->toBe(30.0);
});

test('editing a transaction normalises the legacy "Sales" type so it stays on dashboards', function () {
    $this->actingAs($this->owner)->post(route('sales.store'), salePayload($this));
    $t = Transaction::sole();

    $this->actingAs($this->owner)->put(route('transaction.update', $t->transid), [
        'transname' => 'Sales', 'type' => 'Sales', 'payment' => 'Paid', 'amountpaid' => 400,
        'transdate' => now()->toDateString(),
    ])->assertRedirect();

    expect($t->fresh()->type)->toBe('Income')->and((float) $t->fresh()->amountpaid)->toBe(400.0);
});

test('deleting a transaction cancels it: stock comes back and the record is kept (Phase 5)', function () {
    $this->actingAs($this->owner)->post(route('sales.store'), salePayload($this));
    $t = Transaction::sole();
    $stockAfterSale = (float) \App\Models\Product::find(TransactionDetail::first()->itemid)->qnty;

    $this->actingAs($this->owner)->delete(route('transaction.destroy', $t->transid))->assertRedirect(route('transaction.index'));

    expect($t->fresh()->status)->toBe('Cancelled')->and(TransactionDetail::count())->toBeGreaterThan(0)
        ->and(Transaction::countable()->count())->toBe(0)
        ->and((float) \App\Models\Product::find(TransactionDetail::first()->itemid)->qnty)->toBeGreaterThan($stockAfterSale)
        ->and(AuditLog::where('event', 'sale.cancelled')->exists())->toBeTrue();
});

test('deleting a line item recomputes the total', function () {
    $service = \App\Models\Dropdown::create(['businessid' => $this->biz->businessid, 'userid' => $this->owner->id, 'keyword' => 'Fee', 'rate' => 100, 'cat' => 'Source']);
    $this->actingAs($this->owner)->post(route('sales.store'), salePayload($this, [
        'amounttotal' => 500, 'amountpaid' => 500,
        'services' => [['serviceid' => $service->id, 'qnty' => 1, 'total_amount' => 50]],
    ]));
    $serviceLine = TransactionDetail::where('type', 'Income')->sole();

    $this->actingAs($this->owner)->delete(route('transactionitem.destroy', $serviceLine->id))->assertRedirect();

    expect((float) Transaction::sole()->amounttotal)->toBe(450.0);
});

test('database errors are not leaked to the user', function () {
    // Force a DB error after validation: drop a column-length constraint by a too-long delivery value on sqlite is not enforced,
    // so simulate through a failing listener instead.
    Transaction::creating(fn () => throw new \Illuminate\Database\QueryException('sqlite', 'insert into secret_table', [], new \Exception('boom')));

    $response = $this->actingAs($this->owner)->post(route('sales.store'), salePayload($this));

    $response->assertSessionHasErrors('error');
    expect(session('errors')->first('error'))->not->toContain('secret_table');
});
