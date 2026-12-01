<?php

use App\Reports\ReportContext;
use App\Reports\ReportRegistry;
use App\Reports\ReportRunner;
use App\Services\Analytics\AnalyticsFilter;
use App\Services\Analytics\BusinessAnalytics;
use Illuminate\Http\Request;

require_once __DIR__.'/Seed.php';

function runReport(array $s, string $key, array $params = []): array
{
    $r = app(ReportRegistry::class)->find($key);
    $c = ReportContext::fromRequest(Request::create('/r', 'GET', $params + ['period' => 'this_month']), $r, $s['owner'], $s['bid']);
    $runner = app(ReportRunner::class);

    return ['rows' => collect(iterator_to_array($runner->each($r, $c), false)), 'totals' => $runner->totals($r, $c), 'summary' => collect($r->summary($c))->keyBy('label'), 'report' => $r, 'ctx' => $c];
}

test('sales reports agree with the dashboard figures and the known transactions', function () {
    $s = seedReporting();
    $k = app(BusinessAnalytics::class)->kpis(AnalyticsFilter::fromRequest(Request::create('/d'), $s['owner'], $s['bid']));

    $sum = runReport($s, 'sales-summary');
    // Sale A 1,000 − return 250 + sale B (500 − 50 discount) 450 = 1,200 (no tax).
    expect($sum['totals']['revenue'])->toEqual(1200.0)->and($sum['totals']['returns'])->toEqual(250.0)->and($sum['totals']['discounts'])->toEqual(50.0)
        ->and($sum['totals']['revenue'])->toEqual($k['sales_revenue'])->and($sum['totals']['cogs'])->toEqual(round($k['cogs'], 2))
        ->and($sum['totals']['sales'])->toEqual(2);

    $prod = runReport($s, 'sales-by-product')['rows']->keyBy('product');
    expect((float) $prod['Soda']['qty'])->toEqual(5.0)->and((float) $prod['Soda']['revenue'])->toEqual(1200.0);

    $cvc = runReport($s, 'cash-vs-credit');
    expect($cvc['totals']['total'])->toEqual(1450.0)->and($cvc['totals']['cash'])->toEqual(1000.0)->and($cvc['totals']['credit'])->toEqual(450.0);

    $ret = runReport($s, 'sales-returns');
    expect($ret['rows'])->toHaveCount(1)->and($ret['totals']['amount'])->toEqual(250.0)->and($ret['totals']['settled'])->toEqual(250.0);

    $open = runReport($s, 'outstanding-invoices');
    expect($open['rows'])->toHaveCount(1)->and($open['totals']['balance'])->toEqual(450.0)->and($open['rows'][0]['aging'])->toBe('Not yet due');

    expect(runReport($s, 'customer-receivables')['totals']['total'])->toEqual(450.0)
        ->and(runReport($s, 'sales-by-customer')['totals']['balance'])->toEqual(450.0)
        ->and(runReport($s, 'payment-collections')['totals']['amount'])->toEqual(1000.0);
});

test('profit and loss uses recorded cost of sales, never purchases, and matches the dashboard', function () {
    $s = seedReporting();
    $k = app(BusinessAnalytics::class)->kpis(AnalyticsFilter::fromRequest(Request::create('/d'), $s['owner'], $s['bid']));
    $pl = runReport($s, 'profit-loss')['rows']->keyBy('line');

    expect($pl['Total revenue']['amount'])->toEqual(round($k['total_revenue'], 2))->and($pl['Total revenue']['amount'])->toEqual(1350.0)   // 1,200 sales + 150 other income
        ->and($pl['Other income']['amount'])->toEqual(150.0)
        ->and($pl['Cost of goods sold']['amount'])->toEqual(round($k['cogs'], 2))
        ->and($pl['Cost of goods sold']['amount'])->toBeLessThan(1000.0)                    // purchases of 2,800 are stock, not cost
        ->and($pl['Gross profit']['amount'])->toEqual(round($k['gross_profit'], 2))
        ->and($pl['Rent']['amount'])->toEqual(300.0)->and($pl['Fuel']['amount'])->toEqual(200.0)
        ->and($pl['Total operating expenses']['amount'])->toEqual(round($k['operating_expenses'], 2))
        ->and($pl['Operating profit']['amount'])->toEqual(round($k['operating_profit'], 2));
    expect(runReport($s, 'profit-loss')['report']->note)->toContain('not a statutory financial statement')->toContain('purchases are treated as stock');
});

test('inventory, finance and other module reports return the recorded figures', function () {
    $s = seedReporting();
    $stock = runReport($s, 'stock-balances')['rows']->keyBy('product');
    expect((float) $stock['Soda']['qty'])->toEqual(55.0)                          // 50 + 10 − 4 − 2 + 1
        ->and($stock['Sugar']['stock_status'])->toBe('Low');
    expect(runReport($s, 'low-stock')['rows']->pluck('product'))->toContain('Sugar');
    $rec = runReport($s, 'stock-reconciliation');
    expect($rec['rows'])->toHaveCount(1)->and((float) $rec['rows'][0]['difference'])->toEqual(-1.0)->and($rec['summary']['Ledger mismatches']['value'])->toBe(0);
    expect(runReport($s, 'stock-adjustments')['rows']->pluck('movement'))->toContain(config('operations.stock_movement_types.count'));
    expect(runReport($s, 'supplier-payables')['totals']['total'])->toEqual(2800.0)
        ->and(runReport($s, 'outstanding-supplier-payments')['totals']['balance'])->toEqual(2800.0)
        ->and(runReport($s, 'purchases-by-supplier')['totals']['total'])->toEqual(2800.0);
    $exp = runReport($s, 'expenses-by-category')['rows']->keyBy('category');
    expect($exp['Rent']['total'])->toEqual(300.0)->and($exp['Fuel']['total'])->toEqual(200.0);
    expect((float) runReport($s, 'material-consumption')['rows']->firstWhere('material', 'Flour')['qty'])->toEqual(4.0)
        ->and(runReport($s, 'production-performance')['totals']['qty'])->toEqual(5.0);
    $w = runReport($s, 'wakala-transactions')['totals'];
    expect($w['deposit'])->toEqual(800.0)->and($w['commission'])->toEqual(12.0);
    $e = runReport($s, 'electricity-expenses');
    expect($e['totals']['amount'])->toEqual(5000.0)->and($e['totals']['units'])->toEqual(14.0)->and((float) $e['rows'][0]['per_unit'])->toEqual(round(5000 / 14, 2));
    $cash = runReport($s, 'cash-bank-balances')['rows']->first();
    expect($cash['opening'])->toEqual(0.0)->and($cash['closing'])->toEqual(round(1000 + 1000 - 250 + 150, 2));   // opening 1,000 posted this month + sale − refund + income
    $st = runReport($s, 'customer-statement', ['customer' => $s['customer']->id]);
    expect(collect($st['rows'])->last()['balance'])->toEqual(450.0);
    expect(runReport($s, 'assets-register')['totals']['book_value'])->toEqual(700000.0)
        ->and(runReport($s, 'audit-log')['rows']->pluck('event'))->toContain('sale.created');
    expect(runReport($s, 'employee-activity')['rows']->firstWhere('role', 'Owner')['sales'])->toBe(2);
});

test('filters, search and sorting narrow the same calculation', function () {
    $s = seedReporting();
    $drinks = runReport($s, 'stock-balances', ['category' => 'Drinks'])['rows'];
    expect($drinks->pluck('product')->all())->toBe(['Soda']);
    expect(runReport($s, 'stock-balances', ['q' => 'sug'])['rows']->pluck('product')->all())->toBe(['Sugar']);
    $sorted = runReport($s, 'stock-balances', ['sort' => 'qty', 'dir' => 'asc'])['rows']->pluck('qty')->map(fn ($v) => (float) $v)->all();
    expect($sorted)->toBe(collect($sorted)->sort()->values()->all());
    expect(runReport($s, 'outstanding-invoices', ['status' => 'overdue'])['rows'])->toHaveCount(0);
    expect(runReport($s, 'sales-summary', ['granularity' => 'year', 'period' => 'this_year'])['rows'])->toHaveCount(1);
});
