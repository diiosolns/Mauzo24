<?php

namespace App\Reports\Inventory;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class StockReconciliation extends BusinessReport
{
    public string $key = 'stock-reconciliation';

    public string $title = 'Stock reconciliation';

    public string $group = 'inventory';

    public string $description = 'Results of posted stock counts (system vs counted quantity and the value of differences), plus a ledger check.';

    public array $permissions = ['reports.view', 'inventory.view'];

    public array $filters = ['period', 'status', 'search'];

    public ?string $defaultSort = 'date';

    public string $orientation = 'landscape';

    public array $searchColumns = ['p.name', 'sc.reference'];

    public ?string $note = 'Ledger check: products whose quantity on hand differs from the sum of their stock movements (should be zero).';

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('date', 'Posted', 'sc.posted_at'), Column::text('count_ref', 'Count', true, 'sc.reference'), Column::text('location', 'Location', false),
            Column::text('product', 'Product', true, 'p.name'), Column::qty('system_qty', 'System qty'), Column::qty('counted_qty', 'Counted'),
            Column::qty('difference', 'Difference', true), Column::money('unit_cost', 'Unit cost', false), Column::money('value', 'Value of difference')];
    }

    public function query(ReportContext $c)
    {
        $q = DB::table('stock_count_lines as l')->join('stock_counts as sc', 'sc.id', '=', 'l.stock_count_id')->join('product as p', 'p.id', '=', 'l.product_id')
            ->leftJoin('stock_locations as loc', 'loc.id', '=', 'sc.location_id')
            ->where('sc.businessid', $c->businessid)->where('sc.status', 'posted')->whereBetween('sc.posted_at', [$c->from, $c->to])
            ->whereNotNull('l.counted_qty')
            ->selectRaw('sc.posted_at AS date, sc.reference AS count_ref, loc.name AS location, p.name AS product, l.system_qty, l.counted_qty,
                l.counted_qty - l.system_qty AS difference, l.unit_cost, (l.counted_qty - l.system_qty) * l.unit_cost AS value');
        match ($c->filter('status')) {
            'variance' => $q->whereRaw('ABS(l.counted_qty - l.system_qty) > 0.0001'),
            'shortage' => $q->whereRaw('l.counted_qty < l.system_qty'),
            'surplus' => $q->whereRaw('l.counted_qty > l.system_qty'),
            default => null,
        };

        return $q;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $ledger = DB::table('stock_movements')->where('businessid', $c->businessid)->groupBy('product_id')->selectRaw('product_id, SUM(quantity) AS q');
        $mismatch = DB::table('product as p')->where('p.businessid', $c->businessid)->where(fn ($w) => $w->whereNull('p.cat')->orWhere('p.cat', '<>', 'Service'))
            ->leftJoinSub($ledger, 'g', 'g.product_id', '=', 'p.id')->whereRaw('ABS(COALESCE(g.q, 0) - p.qnty) > 0.0001')->whereNotNull('g.q')->count();
        $counts = DB::table('stock_counts')->where('businessid', $c->businessid)->where('status', 'posted')->whereBetween('posted_at', [$c->from, $c->to])->count();

        return [['label' => 'Counts posted', 'value' => $counts, 'type' => 'int'], ['label' => 'Net value of differences', 'value' => $runner->totals($this, $c)['value'] ?? 0, 'type' => 'money'],
            ['label' => 'Ledger mismatches', 'value' => $mismatch, 'type' => 'int', 'hint' => $mismatch ? 'Review these products' : 'Ledger agrees with stock']];
    }

    public function options(ReportContext $c): array
    {
        return ['status' => ['variance' => 'With a difference', 'shortage' => 'Shortages', 'surplus' => 'Surpluses']];
    }
}
