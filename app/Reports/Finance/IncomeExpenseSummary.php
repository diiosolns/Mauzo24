<?php

namespace App\Reports\Finance;

use App\Reports\Column;
use App\Reports\ReportContext;

class IncomeExpenseSummary extends ProfitTrends
{
    public string $key = 'income-expense-summary';

    public string $title = 'Income and expense summary';

    public string $description = 'Income, cost of sales, expenses and the result for each period, with stock purchases shown separately.';

    public string $defaultPeriod = 'this_month';

    public ?string $note = 'Income = sales (excl. tax, net of returns) + service and other income. Stock purchases are shown for information only; they become cost when the goods are sold.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('period', 'Period', false), Column::money('income', 'Income'), Column::money('cost', 'Cost of sales'), Column::money('expenses', 'Expenses'),
            Column::money('result', 'Result'), Column::money('purchases', 'Stock purchases (info)'), Column::money('cash_received', 'Cash received from sales')];
    }

    private array $own = [];

    public function rows(ReportContext $c): iterable
    {
        return $this->own[spl_object_id($c)] ??= (function () use ($c) {
            $t = $this->analytics()->trend($c->analytics(['category' => null]), $c->granularity);
            $rows = [];
            foreach ($t['keys'] as $i => $k) {
                $rows[] = ['period' => $t['labels'][$i], 'income' => $t['revenue'][$i], 'cost' => round($t['revenue'][$i] - $t['gross_profit'][$i], 2), 'expenses' => $t['expenses'][$i],
                    'result' => $t['operating_profit'][$i], 'purchases' => $t['purchases'][$i], 'cash_received' => $t['cash_received'][$i]];
            }

            return $rows;
        })();
    }

    public function summary(ReportContext $c): array
    {
        $r = collect($this->rows($c));

        return [['label' => 'Income', 'value' => $r->sum('income'), 'type' => 'money'], ['label' => 'Expenses', 'value' => $r->sum('expenses'), 'type' => 'money'],
            ['label' => 'Result', 'value' => $r->sum('result'), 'type' => 'money'], ['label' => 'Stock purchases', 'value' => $r->sum('purchases'), 'type' => 'money']];
    }

    public function chart(ReportContext $c): ?array
    {
        $r = collect($this->rows($c));

        return ['type' => 'bar', 'labels' => $r->pluck('period')->all(), 'datasets' => [['label' => 'Income', 'data' => $r->pluck('income')->all()],
            ['label' => 'Expenses', 'data' => $r->pluck('expenses')->all()], ['label' => 'Result', 'data' => $r->pluck('result')->all(), 'type' => 'line']]];
    }
}
