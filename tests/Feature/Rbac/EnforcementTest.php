<?php

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Transaction;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
});

function saleFor($biz, $user, string $type = 'Income'): Transaction
{
    return Transaction::create(['businessid' => $biz->businessid, 'transid' => (string) random_int(24000000, 24999999), 'transname' => $type === 'Income' ? 'Sales' : 'Purchases',
        'unit' => '', 'itemid' => 0, 'productid' => 0, 'userid' => $user->id, 'category' => 'Invoice', 'type' => $type, 'transdate' => now()]);
}

function expenseFor($biz, $user, string $approval = 'Pending'): Expense
{
    return Expense::create(['businessid' => $biz->businessid, 'category' => 1, 'orderno' => (string) random_int(24000000, 24999999), 'userid' => $user->id,
        'itemid' => 1, 'expensename' => 'Rent', 'qnty' => 1, 'unit' => '', 'amount' => 100, 'approval' => $approval, 'expdate' => now()]);
}

test('missing permissions are rejected on every module', function () {
    $cashier = memberWithRole($this->biz, 'cashier');

    foreach (['expense.index', 'banking.index', 'wakala.transactions', 'asset.index', 'employee.index', 'roles.index', 'billing.index', 'exports.index'] as $route) {
        $this->actingAs($cashier)->get(route($route))->assertForbidden();
    }
    foreach (['sales.index', 'sales.add', 'customer.index', 'product.index'] as $route) {
        $this->actingAs($cashier)->get(route($route))->assertOk();
    }
    $this->actingAs($cashier)->post(route('expense.store'), ['category' => 1, 'expensename' => 'X', 'qnty' => 1, 'amount' => 5, 'date' => now()->toDateString()])->assertForbidden();
    expect(Expense::count())->toBe(0);
});

test('sale and purchase deletion use type-specific permissions', function () {
    $purchaser = memberWithRole($this->biz, 'purchasing_officer');
    $sale = saleFor($this->biz, $this->owner);
    $purchase = saleFor($this->biz, $this->owner, 'Purchase');

    $this->actingAs($purchaser)->delete(route('transaction.destroy', $sale->transid))->assertForbidden();
    expect(Transaction::whereKey($sale->id)->exists())->toBeTrue();

    $role = customRole($this->biz, ['sales.view', 'sales.delete']);
    $seller = memberWithRole($this->biz, []);
    assignRole($seller, $this->biz, $role);
    $this->actingAs($seller)->delete(route('transaction.destroy', $purchase->transid))->assertForbidden();
    expect(Transaction::whereKey($purchase->id)->exists())->toBeTrue();
});

test('supplier management needs suppliers.manage, customers need customers.manage', function () {
    $cashier = memberWithRole($this->biz, 'cashier');
    $this->actingAs($cashier)->post(route('customer.store'), ['name' => 'Supp', 'type' => 'Supplier'])->assertForbidden();
    $this->actingAs($cashier)->post(route('customer.store'), ['name' => 'Cust', 'type' => 'Customer'])->assertRedirect(route('customer.index'));
    expect(Customer::pluck('name')->all())->toBe(['Cust']);
});

test('expense approval: unapproved recorders create pending expenses; approvers approve others only', function () {
    $clerk = memberWithRole($this->biz, []);
    assignRole($clerk, $this->biz, customRole($this->biz, ['expenses.view', 'expenses.create']));
    $accountant = memberWithRole($this->biz, 'accountant');

    $this->actingAs($clerk)->post(route('expense.store'), ['category' => 1, 'expensename' => 'Fuel', 'qnty' => 1, 'amount' => 50, 'date' => now()->toDateString()])
        ->assertRedirect(route('expense.index'));
    $expense = Expense::firstOrFail();
    expect($expense->approval)->toBe('Pending');

    $this->actingAs($clerk)->post(route('expense.approve', $expense->id))->assertForbidden();
    $this->actingAs($accountant)->post(route('expense.approve', $expense->id))->assertRedirect();
    expect($expense->fresh()->approval)->toBe('Accepted');

    $own = expenseFor($this->biz, $accountant);
    $this->actingAs($accountant)->post(route('expense.approve', $own->id))->assertSessionHas('error');
    expect($own->fresh()->approval)->toBe('Pending');

    $this->actingAs($accountant)->post(route('expense.store'), ['category' => 1, 'expensename' => 'Water', 'qnty' => 1, 'amount' => 70, 'date' => now()->toDateString()]);
    expect(Expense::where('expensename', 'Water')->value('approval'))->toBe('Accepted');
});

test('users without dashboard.view are sent to their first permitted page', function () {
    $user = memberWithRole($this->biz, []);
    assignRole($user, $this->biz, customRole($this->biz, ['expenses.view']));

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('expense.index'));
});

test('exports need reports.export and the module view permission and are formula-safe', function () {
    expenseFor($this->biz, $this->owner, 'Accepted')->update(['expensename' => '=HYPERLINK("x")']);

    $res = $this->actingAs($this->owner)->get(route('exports.download', 'expenses'));
    $res->assertOk();
    expect($res->streamedContent())->toContain("'=HYPERLINK");

    $exporter = memberWithRole($this->biz, []);
    assignRole($exporter, $this->biz, customRole($this->biz, ['reports.export', 'sales.view']));
    $this->actingAs($exporter)->get(route('exports.download', 'sales'))->assertOk();
    $this->actingAs($exporter)->get(route('exports.download', 'expenses'))->assertForbidden();

    $this->actingAs(memberWithRole($this->biz, 'cashier'))->get(route('exports.download', 'sales'))->assertForbidden();
});

test('revoking a role removes access immediately', function () {
    $user = memberWithRole($this->biz, 'accountant');
    $this->actingAs($user)->get(route('expense.index'))->assertOk();

    $this->actingAs($this->owner)->delete(route('employee.roles.revoke', [$user->id, systemRole('accountant')->id]))->assertSessionHas('success');
    $this->actingAs($user->fresh())->get(route('expense.index'))->assertForbidden();
    // No role left: still RBAC-managed, so legacy (full) access does NOT come back.
    $this->actingAs($user->fresh())->get(route('sales.index'))->assertForbidden();
    expect(authorizer()->effective($user->fresh(), $this->biz->businessid)->source)->toBe('rbac');
    expect(\App\Models\Rbac\PermissionChange::where('action', 'revoked')->where('subject_id', $user->id)->exists())->toBeTrue();
});

test('platform administrators get no business transaction access', function () {
    $admin = platformUser('super_admin');
    $admin->update(['businessid' => $this->biz->businessid]);

    expect(authorizer()->effective($admin->fresh(), $this->biz->businessid)->keys)->toBe([]);
    $this->actingAs($admin->fresh())->get(route('sales.index'))->assertStatus(403);
});
