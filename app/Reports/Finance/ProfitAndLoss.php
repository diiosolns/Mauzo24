<?php

namespace App\Reports\Finance;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Services\Analytics\AnalyticsFilter;

/**
 * Simplified management profit and loss built from the same totals as the
 * dashboard. Cost of sales is the cost recorded on each sale line (weighted
 * average); purchases are stock, not cost. No balance sheet is produced.
 */
class ProfitAndLoss extends BusinessReport
{
    public string $key = 'profit-loss';

    public string $title = 'Profit and loss (management)';

    public string $group = 'finance';

    public string $description = 'Revenue, cost of sales, gross profit, operating expenses by category and operating profit, compared with the previous period.';

    public array $permissions = ['reports.view', 'sales.view', 'expenses.view'];

    public array $filters = ['period'];

    public ?string $note = 'Simplified management report, not a statutory financial statement. Revenue excludes tax collected. Cost of sales is the weighted-average cost recorded on each sale — purchases are treated as stock, not as cost. Depreciation is included only where it was recorded as an expense; income tax and financing costs are not included.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('line', 'Line', false), Column::money('amount', 'This period', false), Column::percent('share', '% of revenue'),
            Column::money('previous', 'Previous period', false), Column::percent('change', 'Change')];
    }

    private array $memo = [];

    private function figures(AnalyticsFilter $f): array
    {
        $s = $this->analytics()->salesTotals($f);
        $exp = $this->analytics()->expenses($f)->leftJoin('dropdown as dd', 'dd.id', '=', 'e.category')
            ->selectRaw("COALESCE(MAX(dd.keyword), 'Uncategorised') AS category, COALESCE(SUM(e.amount), 0) AS total")
            ->groupBy('e.category')->get()->mapWithKeys(fn ($r) => [$r->category => round((float) $r->total, 2)])->all();

        return $s + ['expense_lines' => $exp, 'expenses' => round(array_sum($exp), 2)];
    }

    public function rows(ReportContext $c): iterable
    {
        return $this->memo[spl_object_id($c)] ??= (function () use ($c) {
            $f = $c->analytics(['category' => null]);
            $cur = $this->figures($f);
            $prev = $this->figures($f->previous());
            $rev = $cur['total_revenue'];
            $line = fn (string $label, float $a, ?float $p, string $style = 'item') => ['_key' => $label, 'line' => __($label), 'amount' => round($a, 2), 'share' => $this->pct($a, $rev),
                'previous' => $p === null ? null : round($p, 2), 'change' => $p !== null && abs($p) > 0.009 ? round(($a - $p) / abs($p) * 100, 1) : null, '_style' => $style];
            $rows = [
                ['line' => __('Revenue'), 'amount' => null, 'share' => null, 'previous' => null, 'change' => null, '_style' => 'heading'],
                $line('Sales of goods (net of returns)', $cur['sales_revenue'], $prev['sales_revenue']),
                $line('Service income', $cur['other_income'] - $cur['income_entries'], $prev['other_income'] - $prev['income_entries']),
                $line('Other income', $cur['income_entries'], $prev['income_entries']),
                $line('Total revenue', $rev, $prev['total_revenue'], 'total'),
                ['line' => __('Cost of sales'), 'amount' => null, 'share' => null, 'previous' => null, 'change' => null, '_style' => 'heading'],
                $line('Cost of goods sold', $cur['cogs'], $prev['cogs']),
                $line('Cost of services', $cur['service_costs'], $prev['service_costs']),
                $line('Gross profit', $cur['gross_profit'], $prev['gross_profit'], 'total'),
                ['line' => __('Operating expenses'), 'amount' => null, 'share' => null, 'previous' => null, 'change' => null, '_style' => 'heading'],
            ];
            $cats = array_unique(array_merge(array_keys($cur['expense_lines']), array_keys($prev['expense_lines'])));
            sort($cats);
            foreach ($cats as $cat) {
                $rows[] = $line($cat, $cur['expense_lines'][$cat] ?? 0, $prev['expense_lines'][$cat] ?? 0);
            }
            $rows[] = $line('Total operating expenses', $cur['expenses'], $prev['expenses'], 'total');
            $rows[] = $line('Operating profit', $cur['gross_profit'] - $cur['expenses'], $prev['gross_profit'] - $prev['expenses'], 'grand');

            return $rows;
        })();
    }

    public function summary(ReportContext $c): array
    {
        $rows = collect($this->rows($c))->keyBy('_key');
        $rev = (float) $rows['Total revenue']['amount'];

        return [
            ['label' => 'Revenue', 'value' => $rev, 'type' => 'money'],
            ['label' => 'Gross profit', 'value' => $rows['Gross profit']['amount'], 'type' => 'money', 'hint' => $rev ? round($rows['Gross profit']['amount'] / $rev * 100, 1).'% margin' : null],
            ['label' => 'Operating expenses', 'value' => $rows['Total operating expenses']['amount'], 'type' => 'money'],
            ['label' => 'Operating profit', 'value' => $rows['Operating profit']['amount'], 'type' => 'money', 'hint' => $rev ? round($rows['Operating profit']['amount'] / $rev * 100, 1).'% net margin' : null],
        ];
    }

    public function chart(ReportContext $c): ?array
    {
        $r = collect($this->rows($c))->keyBy('_key');

        return ['type' => 'bar', 'labels' => [__('Revenue'), __('Cost of sales'), __('Gross profit'), __('Expenses'), __('Operating profit')], 'datasets' => [
            ['label' => 'This period', 'data' => [$r['Total revenue']['amount'], $r['Cost of goods sold']['amount'] + $r['Cost of services']['amount'], $r['Gross profit']['amount'],
                $r['Total operating expenses']['amount'], $r['Operating profit']['amount']]],
            ['label' => 'Previous period', 'data' => [$r['Total revenue']['previous'], $r['Cost of goods sold']['previous'] + $r['Cost of services']['previous'], $r['Gross profit']['previous'],
                $r['Total operating expenses']['previous'], $r['Operating profit']['previous']]],
        ]];
    }

    public function describe(ReportContext $c): array
    {
        $prev = $c->analytics()->previous();

        return parent::describe($c) + ['Compared with' => $prev->from->format('d M Y').' – '.$prev->to->format('d M Y')];
    }
}
