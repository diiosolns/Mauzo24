<?php

namespace App\Reports\Sales;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Services\Analytics\BusinessAnalytics;

class SalesByEmployee extends BusinessReport
{
    public string $key = 'sales-by-employee';

    public string $title = 'Sales by employee';

    public string $group = 'sales';

    public string $description = 'Sales recorded by each employee: count, value, average and cash collected.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'search'];

    public ?string $defaultSort = 'total';

    public bool $inMemory = true;

    public array $searchColumns = ["COALESCE(u.name, '')"];

    public function columns(ReportContext $c): array
    {
        return [Column::text('employee', 'Employee'), Column::int('sales', 'Sales'), Column::int('returns', 'Returns'), Column::money('total', 'Total (incl. tax)'),
            Column::money('average', 'Average sale', false, 'CASE WHEN COUNT(*) = 0 THEN 0 ELSE SUM(h.amounttotal) / COUNT(*) END'), Column::money('paid', 'Collected at sale')];
    }

    public function query(ReportContext $c)
    {
        return $this->analytics()->saleHeaders($c->analytics())
            ->leftJoin('users as u', 'u.id', '=', 'h.userid')
            ->selectRaw("h.userid AS user_id, COALESCE(MAX(u.name), 'Unknown') AS employee,
                COUNT(CASE WHEN h.category IS NULL OR h.category <> 'Return' THEN 1 END) AS sales,
                COUNT(CASE WHEN h.category = 'Return' THEN 1 END) AS returns, COALESCE(SUM(h.amounttotal), 0) AS total,
                COALESCE(SUM(".BusinessAnalytics::paidSql().'), 0) AS paid')
            ->groupBy('h.userid');
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['average'] = $r['sales'] ? round((float) $r['total'] / (int) $r['sales'], 2) : 0.0;

        return $r;
    }

    public function chart(ReportContext $c): ?array
    {
        $rows = $this->top($c, 'total', 12);

        return $rows->isEmpty() ? null : ['type' => 'bar', 'labels' => $rows->pluck('employee')->all(),
            'datasets' => [['label' => 'Total', 'data' => $rows->pluck('total')->map(fn ($v) => round((float) $v, 2))->all()]]];
    }
}
