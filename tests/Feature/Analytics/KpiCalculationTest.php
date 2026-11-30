<?php

use App\Models\Dropdown;
use App\Models\Expense;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Analytics\AnalyticsFilter;
use App\Services\Analytics\BusinessAnalytics;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/*
 * One business, June 2026 ("this month" = 1–15 June, now = 15 June 12:00).
 * Every expected number below is worked out by hand from the rows created.
 */
beforeEach(function () {
    CarbonImmutable::setTestNow('2026-06-15 12:00:00');
    \Carbon\Carbon::setTestNow('2026-06-15 12:00:00');
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->drinks = productFor($this->biz, ['name' => 'Soda', 'type' => 'Drinks', 'qnty' => 10, 'unitprice' => 100, 'totalprice' => 1000]); // avg cost 100
    $this->food = productFor($this->biz, ['name' => 'Bread', 'type' => 'Food', 'qnty' => 5, 'unitprice' => 200, 'totalprice' => 1000]);    // avg cost 200
    $this->service = Dropdown::create(['businessid' => $this->biz->businessid, 'userid' => $this->owner->id, 'keyword' => 'Delivery', 'rate' => 40, 'cat' => 'Source']);
    $this->customer = customerFor($this->biz);
    $this->supplier = customerFor($this->biz, 'Supplier');
});

afterEach(function () {
    CarbonImmutable::setTestNow();
    \Carbon\Carbon::setTestNow();
});

function seedJune(): void
{
    $t = test();
    // Sale 1 (real flow): Soda 2 @150 = 300 (COGS 200), Bread 1 = 350 (COGS 200), Delivery service 100 (direct cost 60). Paid 500 of 750 by mobile money, due 12 June.
    $t->actingAs($t->owner)->post(route('sales.store'), [
        'transdate' => '2026-06-10', 'duedate' => '2026-06-12', 'customerid' => $t->customer->id, 'delivery' => 'Done',
        'amounttotal' => 750, 'amountpaid' => 500, 'payment_method' => 'mobile_money',
        'items' => [['itemid' => $t->drinks->id, 'qnty' => 2, 'total_amount' => 300], ['itemid' => $t->food->id, 'qnty' => 1, 'total_amount' => 350]],
        'services' => [['serviceid' => $t->service->id, 'qnty' => 1, 'total_amount' => 100]],
    ])->assertRedirect(route('sales.index'));

    // Purchase (real flow): Soda 5 for 600, paid 200 in cash, due 20 June. Purchases are inventory, not a cost of the period.
    $t->actingAs($t->owner)->post(route('purchases.store'), [
        'transdate' => '2026-06-11', 'duedate' => '2026-06-20', 'customerid' => $t->supplier->id, 'delivery' => 'Done',
        'amounttotal' => 600, 'amountpaid' => 200, 'payment_method' => 'cash',
        'items' => [['itemid' => $t->drinks->id, 'qnty' => 5, 'total_amount' => 600]],
    ])->assertRedirect();

    $bid = $t->biz->businessid;
    // Legacy sale header without lines ("unitemised"), fully paid 200.
    Transaction::create(['businessid' => $bid, 'transid' => '24900001', 'transname' => 'Sales', 'unit' => '', 'itemid' => 0, 'productid' => 0, 'userid' => $t->owner->id,
        'customerid' => $t->customer->id, 'category' => 'Invoice', 'type' => 'Income', 'amounttotal' => 200, 'amountpaid' => 200, 'transdate' => '2026-06-01 09:00:00', 'duedate' => '2026-06-01', 'status' => 'Closed']);
    // Scan-to-sell sale: header category = type, product line typed 'Income'. 150 revenue, COGS 100, paid in cash.
    Transaction::create(['businessid' => $bid, 'transid' => '24900002', 'transname' => 'Income', 'unit' => '', 'itemid' => 0, 'productid' => 0, 'userid' => $t->owner->id,
        'customerid' => $t->customer->id, 'category' => 'Income', 'type' => 'Income', 'amounttotal' => 150, 'amountpaid' => 150, 'payment_method' => 'cash', 'transdate' => '2026-06-14 10:00:00', 'duedate' => '2026-06-14', 'status' => 'Closed']);
    TransactionDetail::create(['businessid' => $bid, 'userid' => $t->owner->id, 'transid' => '24900002', 'itemid' => $t->drinks->id, 'name' => 'Soda', 'qnty' => 1,
        'unit_cost' => 150, 'total_amount' => 150, 'material_cost' => 100, 'profit_bex' => 50, 'type' => 'Income', 'status' => 'Active', 'transdate' => '2026-06-14 10:00:00']);
    // Cancelled sale: must be ignored completely.
    Transaction::create(['businessid' => $bid, 'transid' => '24900003', 'transname' => 'Sales', 'unit' => '', 'itemid' => 0, 'productid' => 0, 'userid' => $t->owner->id,
        'customerid' => $t->customer->id, 'category' => 'Invoice', 'type' => 'Income', 'amounttotal' => 1000, 'amountpaid' => 0, 'transdate' => '2026-06-05', 'duedate' => '2026-06-05', 'status' => 'Cancelled']);
    TransactionDetail::create(['businessid' => $bid, 'userid' => $t->owner->id, 'transid' => '24900003', 'itemid' => $t->drinks->id, 'name' => 'Soda', 'qnty' => 5,
        'unit_cost' => 200, 'total_amount' => 1000, 'material_cost' => 500, 'profit_bex' => 500, 'type' => 'Sale', 'status' => 'Active', 'transdate' => '2026-06-05']);
    // Previous period sale (20 May), fully paid: revenue 500, COGS 300.
    Transaction::create(['businessid' => $bid, 'transid' => '24900004', 'transname' => 'Sales', 'unit' => '', 'itemid' => 0, 'productid' => 0, 'userid' => $t->owner->id,
        'customerid' => $t->customer->id, 'category' => 'Invoice', 'type' => 'Income', 'amounttotal' => 500, 'amountpaid' => 500, 'transdate' => '2026-05-20', 'duedate' => '2026-05-20', 'status' => 'Closed']);
    TransactionDetail::create(['businessid' => $bid, 'userid' => $t->owner->id, 'transid' => '24900004', 'itemid' => $t->food->id, 'name' => 'Bread', 'qnty' => 2,
        'unit_cost' => 250, 'total_amount' => 500, 'material_cost' => 300, 'profit_bex' => 200, 'type' => 'Sale', 'status' => 'Active', 'transdate' => '2026-05-20']);

    // Expenses: 100 accepted (June), 50 rejected (ignored), 40 in May (previous period).
    foreach ([[100, 'Accepted', '2026-06-05'], [50, 'Rejected', '2026-06-06'], [40, 'Accepted', '2026-05-25']] as $i => [$amt, $appr, $date]) {
        Expense::create(['businessid' => $bid, 'category' => 1, 'orderno' => '2480000'.$i, 'userid' => $t->owner->id, 'itemid' => 1, 'expensename' => 'Rent',
            'qnty' => 1, 'unit' => '', 'amount' => $amt, 'approval' => $appr, 'expdate' => $date]);
    }

    // Another business's sale must never leak in.
    [, $other] = ownerWithBusiness();
    Transaction::create(['businessid' => $other->businessid, 'transid' => '24900099', 'transname' => 'Sales', 'unit' => '', 'itemid' => 0, 'productid' => 0, 'userid' => 1,
        'customerid' => 0, 'category' => 'Invoice', 'type' => 'Income', 'amounttotal' => 9999, 'amountpaid' => 0, 'transdate' => '2026-06-10', 'status' => 'Closed']);
}

function juneFilter(array $query = []): AnalyticsFilter
{
    return AnalyticsFilter::fromRequest(Request::create('/dashboard', 'GET', $query), test()->owner, test()->biz->businessid);
}

test('KPIs separate revenue, income, costs, cash and profit correctly', function () {
    seedJune();
    $k = app(BusinessAnalytics::class)->kpis(juneFilter());

    expect($k['sales_revenue'])->toEqual(1000.0)           // 650 itemised + 200 unitemised + 150 scan
        ->and($k['unitemised_sales'])->toEqual(200.0)
        ->and($k['other_income'])->toEqual(100.0)           // service line
        ->and($k['total_revenue'])->toEqual(1100.0)         // cancelled 1000 and other business excluded
        ->and($k['cogs'])->toEqual(500.0)                   // 200 + 200 + 100 at average cost
        ->and($k['service_costs'])->toEqual(60.0)
        ->and($k['gross_profit'])->toEqual(540.0)           // 1100 − 500 − 60
        ->and($k['gross_margin'])->toEqual(49.1)
        ->and($k['operating_expenses'])->toEqual(100.0)     // rejected expense ignored
        ->and($k['operating_profit'])->toEqual(440.0)       // purchases (600) are NOT subtracted
        ->and($k['purchases'])->toEqual(600.0)
        ->and($k['cash_received'])->toEqual(850.0)          // 500 + 200 + 150
        ->and($k['receivables'])->toEqual(250.0)
        ->and($k['payables'])->toEqual(400.0)
        ->and($k['sales_count'])->toBe(3)
        ->and($k['average_transaction_value'])->toEqual(366.67)
        ->and($k['previous_revenue'])->toEqual(500.0)
        ->and($k['sales_growth'])->toEqual(120.0)
        ->and($k['total_customers'])->toBe(1)
        ->and($k['units_sold'])->toEqual(4.0);
});

test('inventory value and low stock come from current stock at cost', function () {
    seedJune();
    $k = app(BusinessAnalytics::class)->kpis(juneFilter());

    // Soda: 10 − 2 + 5 = 13 units, value 1000 − 200 + 600 = 1400. Bread: 4 units, 800.
    expect($k['inventory_value'])->toEqual(2200.0)->and($k['low_stock_count'])->toBe(1); // Bread 4 ≤ default 5

    $this->food->update(['reorder_level' => 2]);
    expect(app(BusinessAnalytics::class)->kpis(juneFilter())['low_stock_count'])->toBe(0);
});

test('filters change every measure consistently', function () {
    seedJune();
    $a = app(BusinessAnalytics::class);

    $drinks = $a->kpis(juneFilter(['category' => 'Drinks']));
    expect($drinks['total_revenue'])->toEqual(450.0)        // 300 + scan 150; no services, no unitemised
        ->and($drinks['cogs'])->toEqual(300.0)
        ->and($drinks['gross_profit'])->toEqual(150.0)
        ->and($drinks['operating_expenses'])->toEqual(0.0)  // expenses have no category
        ->and($drinks['purchases'])->toEqual(600.0)
        ->and($drinks['inventory_value'])->toEqual(1400.0);

    $services = $a->kpis(juneFilter(['type' => 'services']));
    expect($services['total_revenue'])->toEqual(100.0)->and($services['purchases'])->toEqual(0.0)->and($services['operating_expenses'])->toEqual(0.0);

    $partial = $a->kpis(juneFilter(['payment_status' => 'partial']));
    expect($partial['total_revenue'])->toEqual(750.0)->and($partial['sales_count'])->toBe(1)->and($partial['purchases'])->toEqual(600.0);

    $paid = $a->kpis(juneFilter(['payment_status' => 'paid']));
    expect($paid['total_revenue'])->toEqual(350.0)->and($paid['operating_expenses'])->toEqual(100.0)->and($paid['purchases'])->toEqual(0.0);

    $byCustomer = $a->kpis(juneFilter(['customer' => $this->supplier->id]));
    expect($byCustomer['total_revenue'])->toEqual(0.0)->and($byCustomer['purchases'])->toEqual(600.0);

    $expensesOnly = $a->kpis(juneFilter(['type' => 'expenses']));
    expect($expensesOnly['total_revenue'])->toEqual(0.0)->and($expensesOnly['operating_expenses'])->toEqual(100.0);

    $lastMonth = $a->kpis(juneFilter(['period' => 'last_month']));
    expect($lastMonth['total_revenue'])->toEqual(500.0)->and($lastMonth['gross_profit'])->toEqual(200.0)->and($lastMonth['operating_expenses'])->toEqual(40.0);

    $custom = $a->kpis(juneFilter(['period' => 'custom', 'from' => '2026-06-10', 'to' => '2026-06-10']));
    expect($custom['total_revenue'])->toEqual(750.0);
});

test('chart series reconcile with the KPI totals', function () {
    seedJune();
    $a = app(BusinessAnalytics::class);
    $f = juneFilter();
    $k = $a->kpis($f);

    foreach (['day', 'week', 'month'] as $g) {
        $trend = $a->trend($f, $g);
        expect(round(array_sum($trend['revenue']), 2))->toEqual($k['total_revenue'])
            ->and(round(array_sum($trend['gross_profit']), 2))->toEqual($k['gross_profit'])
            ->and(round(array_sum($trend['expenses']), 2))->toEqual($k['operating_expenses'])
            ->and(round(array_sum($trend['cash_received']), 2))->toEqual($k['cash_received'])
            ->and(round(array_sum($trend['purchases']), 2))->toEqual($k['purchases']);
    }
    $daily = $a->trend($f, 'day');
    expect(count($daily['labels']))->toBe(15)->and($daily['revenue'][9])->toEqual(750.0); // 10 June sale; 1 June unitemised 200 at index 0
    expect($daily['revenue'][0])->toEqual(200.0);

    expect(array_sum(array_column($a->salesByCategory($f), 'revenue')))->toEqual($k['total_revenue'] - $k['unitemised_sales']);
    expect(collect($a->salesByCategory($f))->pluck('revenue', 'category')->all())
        ->toEqual(['Drinks' => 450.0, 'Food' => 350.0, 'Services' => 100.0]);

    $top = $a->topProducts($f);
    expect($top[0])->toMatchArray(['name' => 'Soda', 'qty' => 3.0, 'revenue' => 450.0, 'gross_profit' => 150.0]);

    $customers = $a->topCustomers($f);
    expect($customers[0])->toMatchArray(['id' => $this->customer->id, 'invoices' => 3, 'invoiced' => 1100.0, 'outstanding' => 250.0]);

    $methods = collect($a->paymentMethods($f))->pluck('amount', 'method')->all();
    expect($methods)->toEqual(['mobile_money' => 500.0, 'outstanding' => 250.0, 'unrecorded' => 200.0, 'cash' => 150.0]);

    $movement = $a->inventoryMovement($f);
    expect(array_sum($movement['in_qty']))->toEqual(5.0)->and(array_sum($movement['out_qty']))->toEqual(4.0)
        ->and(array_sum($movement['out_value']))->toEqual($k['cogs']);
});

test('receivables are aged by due date and overdue invoices are flagged', function () {
    seedJune();
    $aging = app(BusinessAnalytics::class)->receivablesAging(juneFilter());
    expect($aging['1–30 days'])->toEqual(250.0)->and(array_sum($aging))->toEqual(250.0);

    $overdue = app(\App\Services\Analytics\BusinessInsights::class)->overdueInvoices(juneFilter());
    expect($overdue['count'])->toBe(1)->and($overdue['total'])->toEqual(250.0)->and($overdue['items'][0]['days_overdue'])->toBe(3);
});

test('growth is null when there is no previous period, and empty businesses are all zeros', function () {
    $k = app(BusinessAnalytics::class)->kpis(juneFilter());
    expect($k['total_revenue'])->toEqual(0.0)->and($k['sales_growth'])->toBeNull()->and($k['gross_margin'])->toBeNull()
        ->and($k['average_transaction_value'])->toEqual(0.0);
    $trend = app(BusinessAnalytics::class)->trend(juneFilter());
    expect(array_sum($trend['revenue']))->toEqual(0.0)->and(count($trend['labels']))->toBe(15);
});

test('deleting an invoice line or a whole sale is reflected without double counting', function () {
    seedJune();
    $sale = Transaction::where('businessid', $this->biz->businessid)->where('payment_method', 'mobile_money')->firstOrFail();
    $breadLine = TransactionDetail::where('transid', $sale->transid)->where('name', 'Bread')->firstOrFail();

    $this->actingAs($this->owner)->delete(route('transactionitem.destroy', $breadLine->id))->assertRedirect();
    $k = app(BusinessAnalytics::class)->kpis(juneFilter());
    expect($k['total_revenue'])->toEqual(750.0)->and($k['cogs'])->toEqual(300.0);

    $this->actingAs($this->owner)->delete(route('transaction.destroy', $sale->transid))->assertRedirect();
    $k = app(BusinessAnalytics::class)->kpis(juneFilter());
    expect($k['total_revenue'])->toEqual(350.0)->and($k['receivables'])->toEqual(0.0)->and($k['sales_count'])->toBe(2);
});

test('a category filter allocates invoice-level amounts by the category share of each invoice', function () {
    seedJune();
    $a = app(BusinessAnalytics::class);
    $f = juneFilter(['category' => 'Drinks']);
    $k = $a->kpis($f);

    // Sale 1: Drinks 300 of 750 (40%) → cash 200, invoiced 300, still owed 100. Scan sale: 100% Drinks, 150 cash.
    expect($k['cash_received'])->toEqual(350.0)
        ->and($k['invoiced'])->toEqual(450.0)
        ->and($k['receivables'])->toEqual(100.0)
        ->and($k['sales_count'])->toBe(2)
        ->and($k['average_transaction_value'])->toEqual(225.0)
        ->and($k['payables'])->toEqual(400.0);   // the purchase bill is 100% Drinks

    expect(collect($a->paymentMethods($f))->pluck('amount', 'method')->all())->toEqual(['mobile_money' => 200.0, 'cash' => 150.0, 'outstanding' => 100.0]);
    expect($a->topCustomers($f)[0])->toMatchArray(['invoiced' => 450.0, 'outstanding' => 100.0]);
    expect(array_sum($a->receivablesAging($f)))->toEqual(100.0);
    expect(round(array_sum($a->trend($f)['cash_received']), 2))->toEqual(350.0);

    $food = $a->kpis(juneFilter(['category' => 'Food']));
    expect($food['cash_received'])->toEqual(round(500 * 350 / 750, 2))->and($food['purchases'])->toEqual(0.0)->and($food['payables'])->toEqual(0.0);
});
