<?php

use App\Models\Expense;
use App\Models\Transaction;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->product = productFor($this->biz, ['name' => 'Kettle', 'type' => 'Appliances', 'qnty' => 10, 'unitprice' => 1000, 'totalprice' => 10000]);
    $this->customer = customerFor($this->biz);
});

function recordSale($test, array $override = []): void
{
    $test->actingAs($test->owner)->post(route('sales.store'), array_merge([
        'transdate' => now()->toDateString(), 'duedate' => now()->toDateString(), 'customerid' => $test->customer->id, 'delivery' => 'Done',
        'amounttotal' => 3000, 'amountpaid' => 3000, 'payment_method' => 'cash',
        'items' => [['itemid' => $test->product->id, 'qnty' => 2, 'total_amount' => 3000]],
    ], $override))->assertRedirect(route('sales.index'));
}

test('owners get the analytics dashboard with formatted KPIs, charts, insights and recent transactions', function () {
    recordSale($this);

    $this->actingAs($this->owner)->get(route('dashboard'))->assertOk()
        ->assertViewIs('backend.analytics.dashboard')
        ->assertSee('Total sales')->assertSee('TZS 3,000')          // revenue
        ->assertSee('Gross profit')->assertSee('TZS 1,000')          // 3000 − 2 × 1000 average cost
        ->assertSee('Est. operating profit')->assertSee('Inventory value')->assertSee('TZS 8,000')
        ->assertSee('Sales trend')->assertSee('Top customers')->assertSee($this->customer->name)
        ->assertSee('Recent transactions')->assertSee('Low-stock alerts')->assertSee('Upcoming financial obligations')
        ->assertSee('id="m24dFilters"', false)->assertSee(route('sales.add'), false);
});

test('the dashboard responds to filters in the query string', function () {
    recordSale($this);
    Transaction::query()->update(['transdate' => now()->subMonths(2)]);

    $this->actingAs($this->owner)->get(route('dashboard'))->assertOk()->assertSee('No transactions match these filters');
    $this->actingAs($this->owner)->get(route('dashboard', ['period' => 'last_90_days']))->assertOk()->assertSee('TZS 3,000');
    $this->actingAs($this->owner)->get(route('dashboard', ['period' => 'custom', 'from' => now()->subMonths(3)->toDateString(), 'to' => now()->toDateString(), 'category' => 'Appliances']))
        ->assertOk()->assertSee('Category: Appliances')->assertSee('TZS 3,000');
    $this->actingAs($this->owner)->get(route('dashboard', ['period' => 'custom', 'from' => '2026-05-01', 'to' => '2026-01-01']))
        ->assertOk()->assertSee('This month'); // invalid range falls back safely
});

test('the JSON endpoint and the API return the same payload and permissions', function () {
    recordSale($this);
    $web = $this->actingAs($this->owner)->getJson(route('dashboard.data', ['sections' => 'kpis']))->assertOk()->json();
    $api = $this->actingAs($this->owner)->getJson('/api/v1/analytics?sections=kpis')->assertOk()->json();

    expect($web['kpis']['total_revenue'])->toEqual(3000)->and($api['kpis'])->toEqual($web['kpis'])
        ->and($api)->not->toHaveKey('charts')->and($api['can']['sales'])->toBeTrue();

    $trend = $this->actingAs($this->owner)->getJson(route('dashboard.trend', ['granularity' => 'week']))->assertOk()->json();
    expect($trend['granularity'])->toBe('week')->and(array_sum($trend['revenue']))->toEqual(3000);
});

test('users without analytics.view keep their role dashboard and cannot reach analytics data', function () {
    $cashier = memberWithRole($this->biz, 'cashier'); // dashboard.view only
    $this->actingAs($cashier)->get(route('dashboard'))->assertOk()->assertViewIs('backend.worker.dashboard');
    $this->actingAs($cashier)->getJson(route('dashboard.data'))->assertForbidden();
    $this->actingAs($cashier)->getJson('/api/v1/analytics')->assertForbidden();
    $this->actingAs($cashier)->getJson(route('dashboard.customers'))->assertForbidden();
});

test('sections follow module permissions: no expenses, purchases or inventory without their view permission', function () {
    recordSale($this);
    Expense::create(['businessid' => $this->biz->businessid, 'category' => 1, 'orderno' => '24770001', 'userid' => $this->owner->id, 'itemid' => 1,
        'expensename' => 'Rent', 'qnty' => 1, 'unit' => '', 'amount' => 500, 'approval' => 'Accepted', 'expdate' => now()]);
    $analyst = memberWithRole($this->biz, []);
    assignRole($analyst, $this->biz, customRole($this->biz, ['dashboard.view', 'analytics.view', 'sales.view']));

    $json = $this->actingAs($analyst)->getJson(route('dashboard.data'))->assertOk()->json();
    expect($json['kpis']['total_revenue'])->toEqual(3000)
        ->and($json['kpis']['operating_expenses'])->toBeNull()
        ->and($json['kpis']['operating_profit'])->toBeNull()
        ->and($json['kpis']['purchases'])->toBeNull()
        ->and($json['kpis']['inventory_value'])->toBeNull()
        ->and($json['charts']['trend'])->not->toHaveKey('expenses')
        ->and($json['charts']['inventory_movement'])->toBeNull()
        ->and($json['insights']['low_stock'])->toBeNull()
        ->and($json['insights']['expense_spikes'])->toBeNull();

    $this->actingAs($analyst)->get(route('dashboard'))->assertOk()
        ->assertSee('data-kpi="sales_revenue"', false)->assertDontSee('data-kpi="operating_expenses"', false)->assertDontSee('data-kpi="inventory_value"', false)
        ->assertDontSee('data-kpi="purchases"', false)->assertDontSee('data-kpi="operating_profit"', false)->assertDontSee('Record expense');
    $this->actingAs($analyst)->getJson(route('dashboard.trend'))->assertOk()->assertJsonMissingPath('expenses');
});

test('another business cannot be analysed without access, and customers search stays inside the business', function () {
    [$otherOwner, $otherBiz] = ownerWithBusiness();
    customerFor($otherBiz);

    $this->actingAs($this->owner)->get(route('dashboard', ['business' => $otherBiz->businessid]))->assertForbidden();
    $this->actingAs($this->owner)->getJson(route('dashboard.data', ['business' => $otherBiz->businessid]))->assertForbidden();
    $this->actingAs($this->owner)->getJson('/api/v1/analytics?business='.$otherBiz->businessid)->assertForbidden();
    $this->actingAs($this->owner)->getJson(route('dashboard.customers', ['business' => $otherBiz->businessid]))->assertForbidden();

    $results = $this->actingAs($this->owner)->getJson(route('dashboard.customers', ['q' => '']))->assertOk()->json('results');
    expect(collect($results)->pluck('id')->all())->toBe([$this->customer->id]);

    // A platform owner gets no business analytics either.
    $root = platformUser('super_admin');
    $this->actingAs($root)->getJson('/api/v1/analytics?business='.$this->biz->businessid)->assertForbidden();
});

test('a user with several businesses can compare them and analyse each one', function () {
    [$owner2, $biz2] = ownerWithBusiness();
    \App\Models\BusinessMembership::create(['businessid' => $biz2->businessid, 'user_id' => $this->owner->id, 'role' => 'Worker', 'source' => 'created']);
    assignRole($this->owner, $biz2, systemRole('manager'));
    recordSale($this);

    $json = $this->actingAs($this->owner)->getJson(route('dashboard.data', ['sections' => 'charts']))->assertOk()->json();
    expect(collect($json['charts']['comparison'])->pluck('revenue', 'businessid')->all())
        ->toEqual([$this->biz->businessid => 3000, $biz2->businessid => 0]);

    $this->actingAs($this->owner)->get(route('dashboard', ['business' => $biz2->businessid]))->assertOk()
        ->assertSee('your active business is different')->assertDontSee('class="m24d-actions', false);
});

test('charts are locked when the plan does not include analytics, but KPIs remain', function () {
    seedPlans();
    activePaidSubscription($this->biz, 'basic');
    \App\Models\Platform\SubscriptionPlanFeature::whereHas('plan', fn ($q) => $q->where('code', 'basic'))->where('feature_key', 'module.analytics')
        ->update(['enabled' => false]);
    app(\App\Services\Subscriptions\FeatureGate::class)->forget();

    $this->actingAs($this->owner)->get(route('dashboard'))->assertOk()
        ->assertSee('not included in your current plan')->assertSee('Total sales')->assertDontSee('id="chTrend"', false);
    expect($this->actingAs($this->owner)->getJson(route('dashboard.data', ['sections' => 'charts']))->json('charts'))->toBe(['locked' => true]);
});

test('cached dashboards refresh as soon as the business data changes', function () {
    config(['analytics.cache_minutes' => 10]);
    recordSale($this);
    expect($this->actingAs($this->owner)->getJson(route('dashboard.data', ['sections' => 'kpis']))->json('kpis.total_revenue'))->toEqual(3000);

    recordSale($this, ['amounttotal' => 1500, 'amountpaid' => 0, 'payment_method' => 'credit', 'items' => [['itemid' => $this->product->id, 'qnty' => 1, 'total_amount' => 1500]]]);
    $k = $this->actingAs($this->owner)->getJson(route('dashboard.data', ['sections' => 'kpis']))->json('kpis');
    expect($k['total_revenue'])->toEqual(4500)->and($k['receivables'])->toEqual(1500);

    $sale = Transaction::where('amountpaid', 0)->firstOrFail();
    $this->actingAs($this->owner)->delete(route('transaction.destroy', $sale->transid));
    expect($this->actingAs($this->owner)->getJson(route('dashboard.data', ['sections' => 'kpis']))->json('kpis.total_revenue'))->toEqual(3000);
});

test('payment method and reorder level are captured by the forms and validated', function () {
    recordSale($this, ['payment_method' => 'mobile_money']);
    expect(Transaction::latest('id')->value('payment_method'))->toBe('mobile_money');

    $this->actingAs($this->owner)->post(route('sales.store'), [
        'transdate' => now()->toDateString(), 'duedate' => now()->toDateString(), 'customerid' => $this->customer->id, 'delivery' => 'Done',
        'amounttotal' => 10, 'amountpaid' => 10, 'payment_method' => 'bitcoin', 'items' => [['itemid' => $this->product->id, 'qnty' => 1, 'total_amount' => 10]],
    ])->assertSessionHasErrors('payment_method');

    $this->actingAs($this->owner)->get(route('sales.add'))->assertOk()->assertSee('name="payment_method"', false)->assertSee('Mobile money');
    $this->actingAs($this->owner)->get(route('product.edit', $this->product->id))->assertOk()->assertSee('name="reorder_level"', false);
    $this->actingAs($this->owner)->put(route('product.update', $this->product->id), [
        'name' => 'Kettle', 'type' => 'Appliances', 'cat' => 'Item', 'qnty' => 8, 'unitprice' => 1000, 'totalprice' => 8000, 'reorder_level' => 9,
    ])->assertRedirect(route('product.index'));
    expect((float) $this->product->fresh()->reorder_level)->toBe(9.0);
    $this->actingAs($this->owner)->get(route('dashboard'))->assertSee('Kettle'); // now a low-stock alert (8 ≤ 9)
});
