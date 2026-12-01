<?php

namespace App\Reports\Sales;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

class SalesByCategory extends BusinessReport
{
    public string $key = 'sales-by-category';

    public string $title = 'Sales by category';

    public string $group = 'sales';

    public string $description = 'Revenue, cost, profit and share of sales per product category.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period'];

    public ?string $defaultSort = 'revenue';

    public function columns(ReportContext $c): array
    {
        return [Column::text('category', 'Category'), Column::int('products', 'Products', false), Column::qty('qty', 'Qty sold', true), Column::money('revenue', 'Revenue'),
            Column::money('cogs', 'Cost of sales'), Column::money('profit', 'Gross profit'), Column::percent('margin', 'Margin'), Column::percent('share', 'Share of revenue')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        return $this->memo[spl_object_id($c)] ??= (function () use ($c) {
            $raw = $this->analytics()->saleLines($c->analytics())
                ->leftJoin('product as p', fn ($j) => $j->on('p.id', '=', 'd.itemid')->where('p.businessid', '=', $c->businessid))
                ->selectRaw('p.type AS category, COUNT(DISTINCT d.itemid) AS products, COALESCE(SUM(d.qnty), 0) AS qty,
                    COALESCE(SUM(d.total_amount), 0) AS revenue, COALESCE(SUM(d.material_cost), 0) AS cogs')
                ->groupBy('p.type')->get();
            // NULL and '' are both "Uncategorised" (merged here: strict GROUP BY rejects grouping by an expression).
            $rows = $raw->groupBy(fn ($r) => trim((string) $r->category) === '' ? 'Uncategorised' : $r->category)
                ->map(fn ($g, $cat) => (object) ['category' => $cat, 'products' => $g->sum('products'), 'qty' => $g->sum('qty'), 'revenue' => $g->sum('revenue'), 'cogs' => $g->sum('cogs')])->values();
            $total = (float) $rows->sum('revenue');

            return $rows->map(fn ($r) => ['category' => $r->category, 'products' => (int) $r->products, 'qty' => (float) $r->qty, 'revenue' => round((float) $r->revenue, 2),
                'cogs' => round((float) $r->cogs, 2), 'profit' => round((float) $r->revenue - (float) $r->cogs, 2),
                'margin' => $this->pct((float) $r->revenue - (float) $r->cogs, (float) $r->revenue), 'share' => $this->pct((float) $r->revenue, $total)])
                ->sortByDesc('revenue')->values()->all();
        })();
    }

    public function chart(ReportContext $c): ?array
    {
        $rows = collect($this->rows($c));

        return $rows->isEmpty() ? null : ['type' => 'doughnut', 'labels' => $rows->pluck('category')->all(), 'datasets' => [['label' => 'Revenue', 'data' => $rows->pluck('revenue')->all()]]];
    }
}
