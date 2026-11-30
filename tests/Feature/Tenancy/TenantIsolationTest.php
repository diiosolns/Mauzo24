<?php

use App\Models\Asset;
use App\Models\BankInfo;
use App\Models\BankTrans;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\WakalaInfo;
use App\Models\WakalaTrans;

beforeEach(function () {
    [$this->ownerA, $this->bizA] = ownerWithBusiness();
    [$this->ownerB, $this->bizB] = ownerWithBusiness();
    $this->productA = productFor($this->bizA, ['qnty' => 10]);
    $this->customerA = customerFor($this->bizA);
    $this->customerB = customerFor($this->bizB);
});

test('another business cannot sell (and decrement) our products', function () {
    $this->actingAs($this->ownerB)->post(route('sales.store'), [
        'transdate' => now()->toDateString(),
        'duedate' => now()->toDateString(),
        'customerid' => $this->customerB->id,
        'delivery' => 'Done',
        'amounttotal' => 500,
        'amountpaid' => 500,
        'items' => [['itemid' => $this->productA->id, 'qnty' => 5, 'total_amount' => 500]],
    ])->assertSessionHasErrors('items.0.itemid');

    expect((float) $this->productA->fresh()->qnty)->toBe(10.0)
        ->and(Transaction::where('businessid', $this->bizB->businessid)->count())->toBe(0);
});

test('another business customer id cannot be attached to our sale', function () {
    $this->actingAs($this->ownerB)->post(route('sales.store_easy'), [
        'transdate' => now()->toDateString(),
        'customerid' => $this->customerA->id,
        'amounttotal' => 100,
        'itemid' => productFor($this->bizB)->id,
    ])->assertSessionHasErrors('customerid');
});

test('product pages are scoped', function () {
    $this->actingAs($this->ownerB)->get(route('product.edit', $this->productA->id))->assertNotFound();
    $this->actingAs($this->ownerB)->delete(route('product.destroy', $this->productA->id))->assertNotFound();
    expect(Product::find($this->productA->id))->not->toBeNull();
});

test('customer details are scoped', function () {
    $this->actingAs($this->ownerB)->get(route('customer.show', $this->customerA->id))->assertNotFound();
    $this->actingAs($this->ownerB)->delete(route('customer.destroy', $this->customerA->id))->assertNotFound();
    $this->actingAs($this->ownerB)->put(route('customer.update', $this->customerA->id), ['name' => 'Hacked', 'type' => 'Customer']);
    expect(Customer::find($this->customerA->id)->name)->not->toBe('Hacked');
});

test('bank accounts and bank transactions are scoped', function () {
    $account = BankInfo::create(['businessid' => $this->bizA->businessid, 'userid' => $this->ownerA->id, 'bank' => 'CRDB', 'accno' => '1', 'accname' => 'A', 'balance' => 1000, 'acctype' => 'Current', 'status' => 'Active']);
    $trans = BankTrans::create(['businessid' => $this->bizA->businessid, 'userid' => $this->ownerA->id, 'accid' => $account->id, 'amount' => 100, 'type' => 'Deposite', 'transdate' => now()->toDateString()]);

    // Update someone else's balance
    $this->actingAs($this->ownerB)->put(route('banking.info.update', $account->id), [
        'bank' => 'X', 'accno' => '1', 'accname' => 'X', 'balance' => 999999, 'acctype' => 'Current',
    ]);
    // Withdraw from someone else's account
    $this->actingAs($this->ownerB)->post(route('banking.transaction.add'), [
        'transdate' => now()->toDateString(), 'accid' => $account->id, 'amount' => 500, 'type' => 'Withdraw',
    ])->assertSessionHasErrors('accid');
    // Delete someone else's transaction
    $this->actingAs($this->ownerB)->delete(route('banking.transaction.destroy', $trans->id))->assertNotFound();
    $this->actingAs($this->ownerB)->delete(route('banking.info.destroy', $account->id));

    expect((float) $account->fresh()->balance)->toBe(1000.0)
        ->and(BankTrans::find($trans->id))->not->toBeNull()
        ->and(BankInfo::find($account->id))->not->toBeNull();
});

test('wakala agents and transactions are scoped', function () {
    $agent = WakalaInfo::create(['businessid' => $this->bizA->businessid, 'userid' => $this->ownerA->id, 'operator' => 'M-Pesa', 'agentno' => '1', 'agentname' => 'A', 'capital' => 1000, 'balance' => 1000, 'service' => 'M-Pesa', 'status' => 'Active']);
    $trans = WakalaTrans::create(['businessid' => $this->bizA->businessid, 'userid' => $this->ownerA->id, 'agentid' => $agent->id, 'service' => 'M-Pesa', 'amount' => 100, 'type' => 'Cash-In', 'transdate' => now()->toDateString()]);

    $this->actingAs($this->ownerB)->delete(route('wakala.transaction.destroy', $trans->id))->assertNotFound();
    $this->actingAs($this->ownerB)->put(route('wakala.info.capital', $agent->id), ['type' => 'Float', 'amount' => 500, 'action' => 'reduce']);
    $this->actingAs($this->ownerB)->post(route('wakala.transaction.add'), [
        'transdate' => now()->toDateString(), 'agentid' => $agent->id, 'amount' => 10, 'type' => 'Cash-Out',
    ])->assertSessionHasErrors('agentid');

    expect(WakalaTrans::find($trans->id))->not->toBeNull()
        ->and((float) $agent->fresh()->balance)->toBe(1000.0)
        ->and((float) $agent->fresh()->capital)->toBe(1000.0);
});

test('assets and expenses are scoped', function () {
    $asset = Asset::create(['businessid' => $this->bizA->businessid, 'userid' => $this->ownerA->id, 'name' => 'Fridge', 'buying_price' => '500', 'current_value' => '500', 'acquired_date' => '2025-01-01', 'condition' => 'New', 'working_status' => 'Working', 'need_repair' => 'No', 'qnty' => 1]);
    $expense = Expense::create(['businessid' => $this->bizA->businessid, 'category' => 1, 'orderno' => '24000001', 'userid' => $this->ownerA->id, 'itemid' => 1, 'expensename' => 'Rent', 'qnty' => 1, 'unit' => '', 'amount' => 100, 'expdate' => now()]);

    $this->actingAs($this->ownerB)->delete(route('asset.destroy', $asset->id))->assertNotFound();
    $this->actingAs($this->ownerB)->get(route('expense.edit', $expense->id))->assertNotFound();
    $this->actingAs($this->ownerB)->delete(route('expense.destroy', $expense->id))->assertNotFound();

    expect(Asset::find($asset->id))->not->toBeNull()->and(Expense::find($expense->id))->not->toBeNull();
});

test('transactions are scoped', function () {
    $t = Transaction::create(['businessid' => $this->bizA->businessid, 'transid' => '24999999', 'transname' => 'Sales', 'unit' => '', 'itemid' => 0, 'productid' => 0, 'userid' => $this->ownerA->id, 'category' => 'Invoice', 'type' => 'Income', 'transdate' => now()]);

    $this->actingAs($this->ownerB)->get(route('transaction.show', $t->transid))->assertNotFound();
    $this->actingAs($this->ownerB)->delete(route('transaction.destroy', $t->transid))->assertNotFound();
    expect(Transaction::find($t->id))->not->toBeNull();
});

test('only the owner can update or delete a business', function () {
    $this->actingAs($this->ownerB)->put(route('business.update', $this->bizA->id), [
        'name' => 'Hacked', 'country' => 'TZ', 'city' => 'X', 'street' => 'X', 'currency' => 'TZS',
    ])->assertForbidden();
    $this->actingAs($this->ownerB)->delete(route('business.destroy', $this->bizA->id))->assertForbidden();

    // A worker inside business A is not the owner either.
    $worker = employeeOf($this->bizA);
    $this->actingAs($worker)->delete(route('business.destroy', $this->bizA->id))->assertForbidden();

    expect(Business::find($this->bizA->id)->name)->not->toBe('Hacked');
});

test('listings only show the active business data', function () {
    productFor($this->bizB, ['name' => 'B-ONLY-PRODUCT']);

    $this->actingAs($this->ownerA)->get(route('product.index'))
        ->assertOk()
        ->assertSee($this->productA->name)
        ->assertDontSee('B-ONLY-PRODUCT');
});
