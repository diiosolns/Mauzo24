<?php

namespace App\Reports\Inventory;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Services\Analytics\BusinessAnalytics;

class PurchaseTrends extends BusinessReport
{
    public string $key = 'purchase-trends';

    public string $title = 'Purchase trends';

    public string $group = 'inventory';

    public string $description = 'Purchases per day, week, month or year: bills, value and amount paid.';

    public array $permissions = ['reports.view', 'purchases.view'];

    public array $filters = ['period', 'granularity', 'category'];

    public string $defaultDir = 'asc';

    public ?string $note = 'Purchases add to stock; they are not the cost of goods sold (see the Profit and loss report).';

    public function columns(ReportContext $c): array
    {
        return [Column::text('period', 'Period', false), Column::int('bills', 'Bills'), Column::money('total', 'Purchased'), Column::money('paid', 'Paid'),
            Column::money('unpaid', 'Unpaid')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        return $this->memo[spl_object_id($c)] ??= (function () use ($c) {
            $b = $this->bucket('h.transdate', $c);
            $data = $this->analytics()->purchaseHeaders($c->analytics())
                ->selectRaw("$b AS b, COUNT(CASE WHEN h.category IS NULL OR h.category <> 'Return' THEN 1 END) AS n, COALESCE(SUM(h.amounttotal), 0) AS total,
                    COALESCE(SUM(".BusinessAnalytics::paidSql().'), 0) AS paid')->groupByRaw($b)->get()->keyBy('b');

            return array_map(fn ($k) => ['period' => $this->bucketLabel($k, $c), 'bills' => (int) ($data[$k]->n ?? 0), 'total' => round((float) ($data[$k]->total ?? 0), 2),
                'paid' => round((float) ($data[$k]->paid ?? 0), 2), 'unpaid' => round((float) ($data[$k]->total ?? 0) - (float) ($data[$k]->paid ?? 0), 2)], $this->bucketKeys($c));
        })();
    }

    public function summary(ReportContext $c): array
    {
        $rows = collect($this->rows($c));
        $periods = max(1, $rows->count());

        return [['label' => 'Purchased', 'value' => $rows->sum('total'), 'type' => 'money'], ['label' => 'Bills', 'value' => $rows->sum('bills'), 'type' => 'int'],
            ['label' => 'Average per '.strtolower(rtrim(\App\Reports\ReportContext::GRANULARITIES[$c->granularity], 'ly')), 'value' => $rows->sum('total') / $periods, 'type' => 'money']];
    }

    public function chart(ReportContext $c): ?array
    {
        $rows = collect($this->rows($c));

        return ['type' => 'line', 'labels' => $rows->pluck('period')->all(), 'datasets' => [['label' => 'Purchased', 'data' => $rows->pluck('total')->all()],
            ['label' => 'Paid', 'data' => $rows->pluck('paid')->all()]]];
    }

    public function options(ReportContext $c): array
    {
        return ['category' => $this->categoryOptions($c)];
    }
}
