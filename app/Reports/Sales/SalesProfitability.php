<?php

namespace App\Reports\Sales;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

class SalesProfitability extends BusinessReport
{
    public string $key = 'sales-profitability';

    public string $title = 'Sales profitability';

    public string $group = 'sales';

    public string $description = 'Revenue, cost and gross profit of every sale — find low-margin sales.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'status', 'employee', 'search'];

    public ?string $defaultSort = 'date';

    public array $searchColumns = ['h.transid', "COALESCE(c.name, '')"];

    public ?string $note = 'Cost of sales is the weighted-average cost of the goods at the time of sale. Revenue excludes tax.';

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('date', 'Date', 'MAX(h.transdate)'), Column::text('sale', 'Sale', true, 'h.transid'), Column::text('customer', 'Customer'),
            Column::text('employee', 'Recorded by'), Column::money('revenue', 'Revenue'), Column::money('cogs', 'Cost of sales'), Column::money('profit', 'Gross profit'),
            Column::percent('margin', 'Margin', 'CASE WHEN SUM(d.total_amount) = 0 THEN 0 ELSE SUM(d.total_amount - d.material_cost) / SUM(d.total_amount) END')];
    }

    public function query(ReportContext $c)
    {
        $q = $this->analytics()->saleLines($c->analytics())
            ->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 'h.customerid')->where('c.businessid', '=', $c->businessid))
            ->leftJoin('users as u', 'u.id', '=', 'h.userid')
            ->selectRaw("MAX(h.transdate) AS date, h.transid AS sale, COALESCE(MAX(c.name), ".\Illuminate\Support\Facades\DB::connection()->getPdo()->quote(__('Walk-in customer')).") AS customer, MAX(u.name) AS employee,
                COALESCE(SUM(d.total_amount), 0) AS revenue, COALESCE(SUM(d.material_cost), 0) AS cogs, COALESCE(SUM(d.total_amount - d.material_cost), 0) AS profit")
            ->groupBy('h.transid');
        match ($c->filter('status')) {
            'loss' => $q->havingRaw('SUM(d.total_amount - d.material_cost) < 0'),
            'low' => $q->havingRaw('SUM(d.total_amount) > 0 AND SUM(d.total_amount - d.material_cost) / SUM(d.total_amount) < 0.1'),
            default => null,
        };
        if ($e = $c->intFilter('employee')) {
            $q->where('h.userid', $e);
        }

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['margin'] = $this->pct((float) $r['profit'], (float) $r['revenue']);

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $t = app(\App\Reports\ReportRunner::class)->totals($this, $c);

        return [
            ['label' => 'Revenue', 'value' => $t['revenue'] ?? 0, 'type' => 'money'],
            ['label' => 'Cost of sales', 'value' => $t['cogs'] ?? 0, 'type' => 'money'],
            ['label' => 'Gross profit', 'value' => $t['profit'] ?? 0, 'type' => 'money'],
            ['label' => 'Gross margin', 'value' => ($t['revenue'] ?? 0) ? round(($t['profit'] ?? 0) / $t['revenue'] * 100, 1) : 0, 'type' => 'percent'],
        ];
    }

    public function options(ReportContext $c): array
    {
        return ['status' => ['loss' => 'Sold at a loss', 'low' => 'Margin under 10%'], 'employee' => $this->employeeOptions($c)];
    }
}
