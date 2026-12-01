<?php

namespace App\Reports\Sales;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

class SalesByProduct extends BusinessReport
{
    public string $key = 'sales-by-product';

    public string $title = 'Sales by product';

    public string $group = 'sales';

    public string $description = 'Quantity, revenue, cost and profit per product or service.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'category', 'search'];

    public ?string $defaultSort = 'revenue';

    public bool $inMemory = true;

    public array $searchColumns = ['d.name', "COALESCE(p.barcode, '')"];

    public ?string $note = 'Revenue excludes tax and is net of returns. Legacy sales recorded without item lines are not included.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('product', 'Product'), Column::text('category', 'Category'), Column::qty('qty', 'Qty sold', true), Column::money('revenue', 'Revenue'),
            Column::money('cogs', 'Cost of sales'), Column::money('profit', 'Gross profit'), Column::percent('margin', 'Margin', 'CASE WHEN SUM(d.total_amount) = 0 THEN 0 ELSE SUM(d.total_amount - d.material_cost) / SUM(d.total_amount) END')];
    }

    public function query(ReportContext $c)
    {
        return $this->analytics()->saleLines($c->analytics())
            ->leftJoin('product as p', fn ($j) => $j->on('p.id', '=', 'd.itemid')->where('p.businessid', '=', $c->businessid))
            ->selectRaw("d.itemid AS product_id, COALESCE(MAX(p.name), MAX(d.name)) AS product, COALESCE(MAX(p.type), '—') AS category,
                COALESCE(SUM(d.qnty), 0) AS qty, COALESCE(SUM(d.total_amount), 0) AS revenue, COALESCE(SUM(d.material_cost), 0) AS cogs,
                COALESCE(SUM(d.total_amount - d.material_cost), 0) AS profit")
            ->groupBy('d.itemid');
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
        $top = $this->top($c, 'revenue', 1)->first();

        return [
            ['label' => 'Revenue', 'value' => $t['revenue'] ?? 0, 'type' => 'money'],
            ['label' => 'Gross profit', 'value' => $t['profit'] ?? 0, 'type' => 'money', 'hint' => ($t['revenue'] ?? 0) ? round(($t['profit'] ?? 0) / $t['revenue'] * 100, 1).'% margin' : null],
            ['label' => 'Units sold', 'value' => $t['qty'] ?? 0, 'type' => 'qty'],
            ['label' => 'Best seller', 'value' => $top->product ?? '—', 'type' => 'text'],
        ];
    }

    public function chart(ReportContext $c): ?array
    {
        $top = $this->top($c, 'revenue');

        return $top->isEmpty() ? null : ['type' => 'bar', 'horizontal' => true, 'labels' => $top->pluck('product')->all(),
            'datasets' => [['label' => 'Revenue', 'data' => $top->pluck('revenue')->map(fn ($v) => round((float) $v, 2))->all()]]];
    }

    public function options(ReportContext $c): array
    {
        return ['category' => $this->categoryOptions($c)];
    }
}
