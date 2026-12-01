<?php

namespace App\Reports\Other;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class MaterialConsumption extends BusinessReport
{
    public string $key = 'material-consumption';

    public string $title = 'Material consumption';

    public string $group = 'other';

    public string $description = 'Raw materials used in production: quantity, cost and number of runs per material.';

    public array $permissions = ['reports.view', 'production.view'];

    public array $filters = ['period', 'search'];

    public ?string $defaultSort = 'cost';

    public bool $inMemory = true;

    public array $searchColumns = ['d.name'];

    public ?string $note = 'Cancelled production runs are excluded.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('material', 'Material'), Column::qty('qty', 'Quantity used', true), new Column('avg_cost', 'Avg. unit cost', 'money', false, false),
            Column::money('cost', 'Cost'), Column::int('runs', 'Runs', false), Column::qty('on_hand', 'On hand now', false)];
    }

    public function query(ReportContext $c)
    {
        return DB::table('prod_detail as d')->join('production as pr', fn ($j) => $j->on('pr.productionid', '=', 'd.productionid')->on('pr.businessid', '=', 'd.businessid'))
            ->leftJoin('product as p', 'p.id', '=', 'd.materialid')
            ->where('d.businessid', $c->businessid)->whereBetween('pr.created_at', [$c->from, $c->to])
            ->where(fn ($w) => $w->whereNull('pr.status')->orWhere('pr.status', '!=', 'Cancelled'))
            ->selectRaw('d.materialid, COALESCE(MAX(p.name), MAX(d.name)) AS material, COALESCE(SUM(d.qnty), 0) AS qty, COALESCE(SUM(d.total_cost), 0) AS cost,
                COUNT(DISTINCT d.productionid) AS runs, MAX(p.qnty) AS on_hand')
            ->groupBy('d.materialid');
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['avg_cost'] = (float) $r['qty'] > 0 ? round((float) $r['cost'] / (float) $r['qty'], 2) : 0.0;
        unset($r['materialid']);

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);

        return [['label' => 'Materials used', 'value' => $runner->count($this, $c), 'type' => 'int'], ['label' => 'Material cost', 'value' => $runner->totals($this, $c)['cost'] ?? 0, 'type' => 'money']];
    }

    public function chart(ReportContext $c): ?array
    {
        $top = $this->top($c, 'cost');

        return $top->isEmpty() ? null : ['type' => 'bar', 'horizontal' => true, 'labels' => $top->pluck('material')->all(), 'datasets' => [['label' => 'Cost', 'data' => $top->pluck('cost')->map(fn ($v) => round((float) $v, 2))->all()]]];
    }
}
