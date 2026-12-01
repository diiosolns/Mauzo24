<?php

namespace App\Reports\Sales;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Services\Analytics\BusinessAnalytics;

class SalesByCustomer extends BusinessReport
{
    public string $key = 'sales-by-customer';

    public string $title = 'Sales by customer';

    public string $group = 'sales';

    public string $description = 'Number of sales, amount invoiced, paid and still owed per customer.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'search'];

    public ?string $defaultSort = 'total';

    public bool $inMemory = true;

    public array $searchColumns = ["COALESCE(c.name, '')", "COALESCE(c.phone, '')"];

    public function columns(ReportContext $c): array
    {
        return [Column::text('customer', 'Customer'), Column::text('phone', 'Phone'), Column::int('sales', 'Sales'), Column::money('total', 'Total (incl. tax)'),
            Column::money('paid', 'Paid'), Column::money('balance', 'Balance'), Column::date('last_sale', 'Last sale')];
    }

    public function query(ReportContext $c)
    {
        $paid = BusinessAnalytics::paidSql();
        $bal = BusinessAnalytics::balanceSql();

        return $this->analytics()->saleHeaders($c->analytics())
            ->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 'h.customerid')->where('c.businessid', '=', $c->businessid))
            ->selectRaw("h.customerid AS customer_id, COALESCE(MAX(c.name), 'Walk-in customers') AS customer, MAX(c.phone) AS phone,
                COUNT(CASE WHEN h.category IS NULL OR h.category <> 'Return' THEN 1 END) AS sales, COALESCE(SUM(h.amounttotal), 0) AS total,
                COALESCE(SUM($paid), 0) AS paid, COALESCE(SUM($bal), 0) AS balance, MAX(h.transdate) AS last_sale")
            ->groupBy('h.customerid');
    }

    public function summary(ReportContext $c): array
    {
        $t = app(\App\Reports\ReportRunner::class)->totals($this, $c);

        return [
            ['label' => 'Customers', 'value' => app(\App\Reports\ReportRunner::class)->count($this, $c), 'type' => 'int'],
            ['label' => 'Total sales', 'value' => $t['total'] ?? 0, 'type' => 'money'],
            ['label' => 'Collected', 'value' => $t['paid'] ?? 0, 'type' => 'money'],
            ['label' => 'Outstanding', 'value' => $t['balance'] ?? 0, 'type' => 'money'],
        ];
    }

    public function chart(ReportContext $c): ?array
    {
        $top = $this->top($c, 'total');

        return $top->isEmpty() ? null : ['type' => 'bar', 'horizontal' => true, 'labels' => $top->pluck('customer')->all(),
            'datasets' => [['label' => 'Total', 'data' => $top->pluck('total')->map(fn ($v) => round((float) $v, 2))->all()]]];
    }
}
