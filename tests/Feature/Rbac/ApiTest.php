<?php

use App\Models\Customer;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
});

test('unauthenticated API calls get JSON 401', function () {
    $this->get('/api/v1/me')->assertStatus(401)->assertJsonStructure(['message']);
});

test('/me reports the effective roles and permissions', function () {
    $cashier = memberWithRole($this->biz, 'cashier');

    $this->actingAs($cashier)->get('/api/v1/me')->assertOk()
        ->assertJsonPath('access_source', 'rbac')
        ->assertJsonPath('roles', ['Sales Officer / Cashier'])
        ->assertJsonPath('business.businessid', $this->biz->businessid)
        ->assertJsonFragment(['sales.create']);
});

test('API and web enforce the same permissions', function () {
    $cashier = memberWithRole($this->biz, 'cashier');
    $accountant = memberWithRole($this->biz, 'accountant');

    // expenses
    $this->actingAs($cashier)->get('/api/v1/expenses')->assertStatus(403)->assertJsonPath('required_permission', ['expenses.view']);
    $this->actingAs($cashier)->get(route('expense.index'))->assertForbidden();
    $this->actingAs($accountant)->get('/api/v1/expenses')->assertOk();
    $this->actingAs($accountant)->get(route('expense.index'))->assertOk();

    // sales
    $this->actingAs($cashier)->get('/api/v1/sales')->assertOk();
    $this->actingAs($accountant)->get('/api/v1/sales')->assertOk();
    $this->actingAs(memberWithRole($this->biz, 'inventory_officer'))->get('/api/v1/sales')->assertForbidden();

    // suppliers vs customers
    $this->actingAs($cashier)->post('/api/v1/customers', ['name' => 'Api Cust', 'type' => 'Customer'])->assertCreated()->assertJsonPath('name', 'Api Cust');
    $this->actingAs($cashier)->post('/api/v1/customers', ['name' => 'Api Supp', 'type' => 'Supplier'])->assertForbidden();
    $this->actingAs($cashier)->post('/api/v1/customers', ['type' => 'Customer'])->assertStatus(422);
    expect(Customer::pluck('name')->all())->toBe(['Api Cust']);
});

test('API results are limited to the active business', function () {
    [$otherOwner, $otherBiz] = ownerWithBusiness();
    productFor($this->biz, ['name' => 'Mine']);
    productFor($otherBiz, ['name' => 'Theirs']);

    $res = $this->actingAs($this->owner)->get('/api/v1/products')->assertOk();
    expect(collect($res->json('data'))->pluck('name')->all())->toBe(['Mine']);
});
