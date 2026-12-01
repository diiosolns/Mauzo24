<?php

namespace App\Reports\Finance;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

class ProfitTrends extends BusinessReport
{
    public string $key = 'profit-trends';

    public string $title = 'Gross and net profit trends';

    public string $group = 'finance';

    public string $description = 'Revenue, gross profit, expenses and operating profit with margins, period by period.';

    public array $permissions = ['reports.view', 'sales.view', 'expenses.view'];

    public array $filters = ['period', 'granularity'];

    public string $defaultPeriod = 'this_year';

    public string $defaultDir = 'asc';

    public ?string $note = 'Management figures: operating (net) profit = gross profit − operating expenses, before tax and financing.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('period', 'Period', false), Column::money('revenue', 'Revenue'), Column::money('cost', 'Cost of sales'), Column::money('gross_profit', 'Gross profit'),
            Column::percent('gross_margin', 'Gross margin'), Column::money('expenses', 'Expenses'), Column::money('net_profit', 'Operating profit'), Column::percent('net_margin', 'Net margin')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        return $this->memo[spl_object_id($c)] ??= (function () use ($c) {
            $t = $this->analytics()->trend($c->analytics(['category' => null]), $c->granularity);
            $rows = [];
            foreach ($t['keys'] as $i => $k) {
                $rev = $t['revenue'][$i];
                $gp = $t['gross_profit'][$i];
                $rows[] = ['period' => $t['labels'][$i], 'revenue' => $rev, 'cost' => round($rev - $gp, 2), 'gross_profit' => $gp, 'gross_margin' => $this->pct($gp, $rev),
                    'expenses' => $t['expenses'][$i], 'net_profit' => $t['operating_profit'][$i], 'net_margin' => $this->pct($t['operating_profit'][$i], $rev)];
            }

            return $rows;
        })();
    }

    public function summary(ReportContext $c): array
    {
        $r = collect($this->rows($c));
        $rev = $r->sum('revenue');

        return [['label' => 'Revenue', 'value' => $rev, 'type' => 'money'], ['label' => 'Gross profit', 'value' => $r->sum('gross_profit'), 'type' => 'money', 'hint' => $rev ? round($r->sum('gross_profit') / $rev * 100, 1).'% margin' : null],
            ['label' => 'Operating profit', 'value' => $r->sum('net_profit'), 'type' => 'money', 'hint' => $rev ? round($r->sum('net_profit') / $rev * 100, 1).'% margin' : null],
            ['label' => 'Best period', 'value' => $r->sortByDesc('net_profit')->first()['period'] ?? '—', 'type' => 'text']];
    }

    public function chart(ReportContext $c): ?array
    {
        $r = collect($this->rows($c));

        return ['type' => 'line', 'labels' => $r->pluck('period')->all(), 'datasets' => [['label' => 'Revenue', 'data' => $r->pluck('revenue')->all()],
            ['label' => 'Gross profit', 'data' => $r->pluck('gross_profit')->all()], ['label' => 'Operating profit', 'data' => $r->pluck('net_profit')->all()]]];
    }
}
