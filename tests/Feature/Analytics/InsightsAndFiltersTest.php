<?php

use App\Models\Dropdown;
use App\Models\Expense;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Analytics\AnalyticsFilter;
use App\Services\Analytics\BusinessInsights;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-06-15 12:00:00');
    \Carbon\Carbon::setTestNow('2026-06-15 12:00:00');
    [$this->owner, $this->biz] = ownerWithBusiness();
});

afterEach(function () {
    CarbonImmutable::setTestNow();
    \Carbon\Carbon::setTestNow();
});

function filterFor($test, array $q = []): AnalyticsFilter
{
    return AnalyticsFilter::fromRequest(Request::create('/dashboard', 'GET', $q), $test->owner, $test->biz->businessid);
}

function saleOn($test, string $date, float $amount, ?int $productId = null, ?float $paid = null, ?string $due = null): void
{
    $transid = (string) random_int(25000000, 25999999);
    Transaction::create(['businessid' => $test->biz->businessid, 'transid' => $transid, 'transname' => 'Sales', 'unit' => '', 'itemid' => 0, 'productid' => 0,
        'userid' => $test->owner->id, 'customerid' => 0, 'category' => 'Invoice', 'type' => 'Income', 'amounttotal' => $amount, 'amountpaid' => $paid ?? $amount,
        'transdate' => $date, 'duedate' => $due ?? $date, 'status' => 'Closed']);
    TransactionDetail::create(['businessid' => $test->biz->businessid, 'userid' => $test->owner->id, 'transid' => $transid, 'itemid' => $productId ?? 0, 'name' => 'Item',
        'qnty' => 1, 'unit_cost' => $amount, 'total_amount' => $amount, 'material_cost' => $amount / 2, 'profit_bex' => $amount / 2, 'type' => 'Sale', 'status' => 'Active', 'transdate' => $date]);
}

test('period presets resolve to the right ranges and previous periods have equal length', function () {
    $now = CarbonImmutable::parse('2026-06-15 12:00:00');
    $range = fn ($p) => array_map(fn ($d) => $d->format('Y-m-d H:i:s'), AnalyticsFilter::range($p, $now));

    expect($range('today'))->toBe(['2026-06-15 00:00:00', '2026-06-15 23:59:59'])
        ->and($range('this_week'))->toBe(['2026-06-15 00:00:00', '2026-06-15 23:59:59']) // Monday
        ->and($range('last_month'))->toBe(['2026-05-01 00:00:00', '2026-05-31 23:59:59'])
        ->and($range('this_quarter'))->toBe(['2026-04-01 00:00:00', '2026-06-15 23:59:59'])
        ->and($range('last_year'))->toBe(['2025-01-01 00:00:00', '2025-12-31 23:59:59']);

    $f = filterFor($this, ['period' => 'last_7_days']);
    $p = $f->previous();
    expect($p->to->lt($f->from))->toBeTrue()->and((int) $p->from->diffInSeconds($p->to))->toBe((int) $f->from->diffInSeconds($f->to))
        ->and($f->granularity)->toBe('day')
        ->and(filterFor($this, ['period' => 'this_year'])->granularity)->toBe('week')
        ->and(filterFor($this, ['period' => 'last_year'])->granularity)->toBe('month')
        ->and(filterFor($this, ['period' => 'nonsense', 'type' => 'x', 'payment_status' => 'y', 'customer' => 'abc'])->toQuery())
        ->toBe(['business' => $this->biz->businessid, 'period' => 'this_month', 'granularity' => 'day']);
});

test('low stock respects per-product reorder levels; services are never stock', function () {
    productFor($this->biz, ['name' => 'Flour', 'qnty' => 3]);              // ≤ default 5
    productFor($this->biz, ['name' => 'Salt', 'qnty' => 8, 'reorder_level' => 10]);
    productFor($this->biz, ['name' => 'Tea', 'qnty' => 8]);
    productFor($this->biz, ['name' => 'Repair service', 'cat' => 'Service', 'qnty' => 0]);
    productFor($this->biz, ['name' => 'Empty', 'qnty' => 0]);

    $low = app(BusinessInsights::class)->lowStock(filterFor($this));
    expect($low['count'])->toBe(3)->and(collect($low['items'])->pluck('name')->all())->toBe(['Empty', 'Flour', 'Salt'])
        ->and($low['items'][0]['out_of_stock'])->toBeTrue();
});

test('unusual expense increases are flagged per category against the previous period', function () {
    $rent = Dropdown::create(['businessid' => $this->biz->businessid, 'userid' => $this->owner->id, 'keyword' => 'Rent', 'rate' => 100, 'cat' => 'Reason']);
    $fuel = Dropdown::create(['businessid' => $this->biz->businessid, 'userid' => $this->owner->id, 'keyword' => 'Fuel', 'rate' => 100, 'cat' => 'Reason']);
    $add = fn ($cat, $amount, $date) => Expense::create(['businessid' => $this->biz->businessid, 'category' => $cat->id, 'orderno' => (string) random_int(1, 1e7),
        'userid' => $this->owner->id, 'itemid' => $cat->id, 'expensename' => $cat->keyword, 'qnty' => 1, 'unit' => '', 'amount' => $amount, 'approval' => 'Accepted', 'expdate' => $date]);
    $add($rent, 1000, '2026-05-20');
    $add($rent, 1000, '2026-06-02');   // flat
    $add($fuel, 100, '2026-05-22');
    $add($fuel, 400, '2026-06-05');     // +300%

    $spikes = app(BusinessInsights::class)->expenseSpikes(filterFor($this));
    expect($spikes)->toHaveCount(1)->and($spikes[0])->toMatchArray(['category' => 'Fuel', 'current' => 400.0, 'previous' => 100.0, 'change' => 300.0]);
});

test('declining sales are detected from the period change and weekly streaks', function () {
    saleOn($this, '2026-05-20', 1000);
    saleOn($this, '2026-06-03', 400);
    $f = filterFor($this);
    $k = app(\App\Services\Analytics\BusinessAnalytics::class)->kpis($f);
    $d = app(BusinessInsights::class)->salesDecline($f, $k);
    expect($d['declining'])->toBeTrue()->and($d['change'])->toEqual(-60.0);

    saleOn($this, '2026-06-10', 2000);
    $k = app(\App\Services\Analytics\BusinessAnalytics::class)->kpis($f);
    expect(app(BusinessInsights::class)->salesDecline($f, $k)['declining'])->toBeFalse();
});

test('slow-moving inventory lists stocked products with no recent sale', function () {
    $old = productFor($this->biz, ['name' => 'Old stock', 'qnty' => 5, 'totalprice' => 500]);
    $moving = productFor($this->biz, ['name' => 'Fast seller', 'qnty' => 5, 'totalprice' => 500]);
    \App\Models\Product::whereKey([$old->id, $moving->id])->update(['created_at' => '2026-01-01']);
    saleOn($this, '2026-06-01', 100, $moving->id);
    saleOn($this, '2026-02-01', 100, $old->id); // too long ago

    $slow = app(BusinessInsights::class)->slowMoving(filterFor($this));
    expect(collect($slow['items'])->pluck('name')->all())->toBe(['Old stock'])->and($slow['value'])->toEqual(500.0);
});

test('upcoming obligations include supplier bills and subscription invoices', function () {
    seedPlans();
    $supplier = customerFor($this->biz, 'Supplier');
    Transaction::create(['businessid' => $this->biz->businessid, 'transid' => '24880001', 'transname' => 'Purchases', 'unit' => '', 'itemid' => 0, 'productid' => 0,
        'userid' => $this->owner->id, 'customerid' => $supplier->id, 'category' => 'Bill', 'type' => 'Purchase', 'amounttotal' => 900, 'amountpaid' => 300,
        'transdate' => '2026-06-01', 'duedate' => '2026-06-20', 'status' => 'Closed']);
    Transaction::create(['businessid' => $this->biz->businessid, 'transid' => '24880002', 'transname' => 'Purchases', 'unit' => '', 'itemid' => 0, 'productid' => 0,
        'userid' => $this->owner->id, 'customerid' => $supplier->id, 'category' => 'Bill', 'type' => 'Purchase', 'amounttotal' => 500, 'amountpaid' => 0,
        'transdate' => '2026-06-01', 'duedate' => '2026-08-30', 'status' => 'Closed']); // beyond the window
    subscriptions()->requestPlan($this->biz->businessid, planPrice('standard'), $this->owner);

    $o = app(BusinessInsights::class)->upcomingObligations(filterFor($this), true, true);
    expect(collect($o['items'])->pluck('kind')->sort()->values()->all())->toBe(['subscription', 'supplier_bill'])
        ->and(collect($o['items'])->firstWhere('kind', 'supplier_bill')['amount'])->toEqual(600.0);
    expect(app(BusinessInsights::class)->upcomingObligations(filterFor($this), true, false)['count'])->toBe(1);
});

test('recent activity shows who did what, without security events', function () {
    \App\Models\AuditLog::create(['businessid' => $this->biz->businessid, 'user_id' => $this->owner->id, 'event' => 'sale.created']);
    \App\Models\AuditLog::create(['businessid' => $this->biz->businessid, 'user_id' => $this->owner->id, 'event' => 'authz.permission_denied']);
    $a = app(BusinessInsights::class)->recentActivity(filterFor($this));
    expect($a)->toHaveCount(1)->and($a[0]['text'])->toBe('recorded a sale')->and($a[0]['user'])->toBe($this->owner->name);
});
