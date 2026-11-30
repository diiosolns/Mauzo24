<?php

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
});

test('cashiers only see the navigation they may use', function () {
    $html = $this->actingAs(memberWithRole($this->biz, 'cashier'))->get(route('sales.index'))->assertOk()->getContent();

    expect($html)->toContain(route('sales.index'))
        ->not->toContain(route('expense.index'))
        ->not->toContain(route('employee.index'))
        ->not->toContain(route('roles.index'))
        ->not->toContain(route('banking.index'))
        ->not->toContain(route('billing.index'))
        ->not->toContain('kanban');
});

test('owners see every module including roles and billing', function () {
    $html = $this->actingAs($this->owner)->get(route('sales.index'))->assertOk()->getContent();

    expect($html)->toContain(route('expense.index'))->toContain(route('employee.index'))->toContain(route('roles.index'))
        ->toContain(route('billing.index'))->toContain(route('exports.index'))->not->toContain('kanban');
});

test('action buttons follow permissions', function () {
    \App\Models\Expense::create(['businessid' => $this->biz->businessid, 'category' => 1, 'orderno' => '24000077', 'userid' => $this->owner->id,
        'itemid' => 1, 'expensename' => 'Rent', 'qnty' => 1, 'unit' => '', 'amount' => 100, 'approval' => 'Pending', 'expdate' => now()]);

    $viewer = memberWithRole($this->biz, 'read_only');
    $html = $this->actingAs($viewer)->get(route('expense.index'))->assertOk()->getContent();
    expect($html)->toContain('Rent')->not->toContain(route('expense.approve', 1))->not->toContain('/expense/1/delete');

    $html = $this->actingAs(memberWithRole($this->biz, 'accountant'))->get(route('expense.index'))->getContent();
    expect($html)->toContain('/approve');
});
