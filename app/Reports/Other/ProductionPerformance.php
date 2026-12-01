<?php

namespace App\Reports\Other;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class ProductionPerformance extends BusinessReport
{
    public string $key = 'production-performance';

    public string $title = 'Production performance';

    public string $group = 'other';

    public string $description = 'Production runs: quantity produced, material cost, unit cost, by product.';

    public array $permissions = ['reports.view', 'production.view'];

    public array $filters = ['period', 'status', 'search'];

    public ?string $defaultSort = 'date';

    public array $searchColumns = ['pr.productionid', "COALESCE(p.name, '')"];

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('date', 'Date', 'pr.created_at'), Column::text('run', 'Run', true, 'pr.productionid'), Column::text('product', 'Product', true, 'p.name'),
            Column::qty('qty', 'Produced', true), Column::money('material_cost', 'Material cost'), new Column('unit_cost', 'Unit cost', 'money', false, false),
            Column::text('status', 'Status', true, 'pr.status'), Column::text('user', 'By', false)];
    }

    public function query(ReportContext $c)
    {
        $mat = DB::table('prod_detail')->where('businessid', $c->businessid)->groupBy('productionid')->selectRaw('productionid, SUM(total_cost) AS cost');
        $q = DB::table('production as pr')->leftJoin('product as p', 'p.id', '=', 'pr.productid')->leftJoin('users as u', 'u.id', '=', 'pr.userid')
            ->leftJoinSub($mat, 'm', 'm.productionid', '=', 'pr.productionid')
            ->where('pr.businessid', $c->businessid)->whereBetween('pr.created_at', [$c->from, $c->to])
            ->selectRaw("pr.created_at AS date, pr.productionid AS run, COALESCE(p.name, '—') AS product, pr.qnty AS qty,
                COALESCE(m.cost, NULLIF(pr.totalprice, 0), pr.unit_cost * pr.qnty, 0) AS material_cost, pr.status, u.name AS user");
        match ($c->filter('status')) {
            'cancelled' => $q->where('pr.status', 'Cancelled'),
            'completed' => $q->where(fn ($w) => $w->whereNull('pr.status')->orWhere('pr.status', '!=', 'Cancelled')),
            default => $q->where(fn ($w) => $w->whereNull('pr.status')->orWhere('pr.status', '!=', 'Cancelled')),
        };

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['unit_cost'] = (float) $r['qty'] > 0 ? round((float) $r['material_cost'] / (float) $r['qty'], 2) : 0.0;
        $r['status'] = $r['status'] === 'Cancelled' ? 'Cancelled' : 'Completed';

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $t = $runner->totals($this, $c);

        return [['label' => 'Runs', 'value' => $runner->count($this, $c), 'type' => 'int'], ['label' => 'Units produced', 'value' => $t['qty'] ?? 0, 'type' => 'qty'],
            ['label' => 'Material cost', 'value' => $t['material_cost'] ?? 0, 'type' => 'money'],
            ['label' => 'Average unit cost', 'value' => ($t['qty'] ?? 0) > 0 ? $t['material_cost'] / $t['qty'] : 0, 'type' => 'money']];
    }

    public function chart(ReportContext $c): ?array
    {
        $by = DB::query()->fromSub($this->query($c), 'x')->groupBy('x.product')->selectRaw('x.product, SUM(x.qty) AS q')->orderByDesc('q')->limit(10)->pluck('q', 'product');

        return $by->isEmpty() ? null : ['type' => 'bar', 'labels' => $by->keys()->all(), 'datasets' => [['label' => 'Units produced', 'data' => $by->values()->map(fn ($v) => (float) $v)->all()]]];
    }

    public function options(ReportContext $c): array
    {
        return ['status' => ['completed' => 'Completed', 'cancelled' => 'Cancelled']];
    }
}
