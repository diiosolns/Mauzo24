<?php

namespace App\Reports\Sales;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

/** Daily / weekly / monthly / annual sales from the same line and header rules as the dashboard. */
class SalesSummary extends BusinessReport
{
    public string $key = 'sales-summary';

    public string $title = 'Sales by period';

    public string $group = 'sales';

    public string $description = 'Daily, weekly, monthly or annual sales: count, revenue, returns, discounts, tax, cost and gross profit.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'granularity', 'category'];

    public string $defaultDir = 'asc';

    public ?string $note = 'Revenue excludes tax and is net of returns. Cost of goods sold is the weighted-average cost recorded on each sale line.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('period', 'Period', false), Column::int('sales', 'Sales'), Column::money('revenue', 'Revenue'), Column::money('returns', 'Returns'),
            Column::money('discounts', 'Discounts'), Column::money('tax', 'Tax'), Column::money('cogs', 'Cost of sales'), Column::money('gross_profit', 'Gross profit'),
            Column::percent('margin', 'Margin')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        $key = spl_object_id($c);
        if (isset($this->memo[$key])) {
            return $this->memo[$key];
        }
        $f = $c->analytics();
        $g = $c->granularity;
        $lines = $this->analytics()->lineBuckets($f, $g);
        $unitemised = $this->analytics()->unitemisedBuckets($f, $g);
        $b = $this->bucket('h.transdate', $c);
        $headers = $this->analytics()->saleHeaders($f)->selectRaw("$b AS b,
            COUNT(CASE WHEN h.category IS NULL OR h.category <> 'Return' THEN 1 END) AS n,
            COALESCE(SUM(CASE WHEN h.category = 'Return' THEN -h.amounttotal ELSE 0 END), 0) AS returns,
            COALESCE(SUM(CASE WHEN h.category = 'Return' THEN 0 ELSE COALESCE(h.discount, 0) END), 0) AS discounts,
            COALESCE(SUM(COALESCE(h.tax, 0)), 0) AS tax")->groupByRaw($b)->get()->keyBy('b');
        $rows = [];
        foreach ($this->bucketKeys($c) as $k) {
            $m = $lines[$k] ?? ['product_revenue' => 0, 'service_income' => 0, 'cogs' => 0, 'service_cost' => 0];
            $revenue = round($m['product_revenue'] + $m['service_income'] + ($unitemised[$k] ?? 0), 2);
            $cogs = round($m['cogs'] + $m['service_cost'], 2);
            $h = $headers[$k] ?? null;
            $rows[] = ['period' => $this->bucketLabel($k, $c), 'bucket' => $k, 'sales' => (int) ($h->n ?? 0), 'revenue' => $revenue, 'returns' => round((float) ($h->returns ?? 0), 2),
                'discounts' => round((float) ($h->discounts ?? 0), 2), 'tax' => round((float) ($h->tax ?? 0), 2), 'cogs' => $cogs,
                'gross_profit' => round($revenue - $cogs, 2), 'margin' => $this->pct($revenue - $cogs, $revenue)];
        }

        return $this->memo[$key] = $rows;
    }

    public function summary(ReportContext $c): array
    {
        $rows = collect($this->rows($c));
        $revenue = $rows->sum('revenue');
        $gp = $rows->sum('gross_profit');
        $n = $rows->sum('sales');

        return [
            ['label' => 'Revenue', 'value' => $revenue, 'type' => 'money'],
            ['label' => 'Sales', 'value' => $n, 'type' => 'int'],
            ['label' => 'Average sale', 'value' => $n ? $revenue / $n : 0, 'type' => 'money'],
            ['label' => 'Gross profit', 'value' => $gp, 'type' => 'money', 'hint' => $revenue ? round($gp / $revenue * 100, 1).'% margin' : null],
        ];
    }

    public function chart(ReportContext $c): ?array
    {
        $rows = collect($this->rows($c));

        return ['type' => 'bar', 'labels' => $rows->pluck('period')->all(), 'datasets' => [
            ['label' => 'Revenue', 'data' => $rows->pluck('revenue')->all()],
            ['label' => 'Gross profit', 'data' => $rows->pluck('gross_profit')->all(), 'type' => 'line'],
        ]];
    }

    public function options(ReportContext $c): array
    {
        return ['category' => $this->categoryOptions($c)];
    }
}
