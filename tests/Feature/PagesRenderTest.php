<?php

/*
 * Smoke tests: the existing Blade screens still render for each role after the
 * Phase 1 changes (middleware, scoping, controller fixes).
 */

dataset('owner pages', [
    'dashboard' => ['dashboard'],
    'dash2' => ['dashboard.dash2'],
    'sales' => ['sales.index'],
    'sales add' => ['sales.add'],
    'purchases' => ['purchases.index'],
    'purchases add' => ['purchases.add'],
    'transactions' => ['transaction.index'],
    'scan' => ['transaction.scan'],
    'products' => ['product.index'],
    'product add' => ['product.add'],
    'expenses' => ['expense.index'],
    'expense add' => ['expense.add'],
    'banking' => ['banking.index'],
    'bank accounts' => ['banking.info'],
    'wakala' => ['wakala.transactions'],
    'wakala agents' => ['wakala.info'],
    'assets' => ['asset.index'],
    'customers' => ['customer.index'],
    'services' => ['service.index'],
    'businesses' => ['business.index'],
    'employees' => ['employee.index'],
    'employee add' => ['employee.add'],
]);

test('owner screens render', function (string $route) {
    [$owner] = ownerWithBusiness();

    $this->actingAs($owner)->get(route($route))->assertOk();
})->with('owner pages');

test('worker and worker2 dashboards render', function (string $role) {
    [, $biz] = ownerWithBusiness();
    $worker = employeeOf($biz, $role);

    $this->actingAs($worker)->get(route('dashboard'))->assertOk();
})->with(['Worker', 'Worker2']);

test('filters render', function (string $route) {
    [$owner] = ownerWithBusiness();

    $this->actingAs($owner)->post(route($route), ['period' => 'CM'])->assertOk();
})->with(['sales.filter', 'purchases.filter', 'transaction.filter', 'expense.filter', 'wakala.filter', 'asset.filter', 'dashboard.filter']);

test('expense filter by date uses the expdate column (was a non-existent column)', function () {
    [$owner] = ownerWithBusiness();

    $this->actingAs($owner)->post(route('expense.filter'), ['transdate' => now()->toDateString()])->assertOk();
});

test('analytics renders on MySQL/MariaDB', function () {
    if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
        $this->markTestSkipped('analytics uses MySQL DATE_FORMAT/YEAR');
    }
    [$owner] = ownerWithBusiness();

    $this->actingAs($owner)->get(route('dashboard.analytics'))->assertOk();
});

test('route list compiles (route:cache was broken by a missing controller)', function () {
    expect(\Illuminate\Support\Facades\Artisan::call('route:list', ['--json' => true]))->toBe(0);
});
