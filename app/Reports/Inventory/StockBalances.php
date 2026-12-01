<?php

namespace App\Reports\Inventory;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class StockBalances extends BusinessReport
{
    public string $key = 'stock-balances';

    public string $title = 'Stock balances';

    public string $group = 'inventory';

    public string $description = 'Quantity on hand, average cost, value and status of every stock item.';

    public array $permissions = ['reports.view', 'inventory.view'];

    public array $filters = ['category', 'status', 'search'];

    public ?string $defaultSort = 'product';

    public string $defaultDir = 'asc';

    public array $searchColumns = ['p.name', "COALESCE(p.barcode, '')"];

    public ?string $note = 'Current stock (as of now); the period does not apply. Value = quantity × weighted-average cost.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('product', 'Product', true, 'p.name'), Column::text('barcode', 'Barcode', false), Column::text('category', 'Category', true, 'p.type'),
            Column::text('unit', 'Unit', false), Column::qty('qty', 'On hand', false, 'p.qnty'), Column::qty('reorder_level', 'Reorder at', false),
            Column::money('avg_cost', 'Avg. cost', false), Column::money('value', 'Value'), Column::money('selling_price', 'Selling price', false), Column::text('stock_status', 'Status', false)];
    }

    public function query(ReportContext $c)
    {
        $t = (float) config('analytics.low_stock_threshold');
        $q = DB::table('product as p')->where('p.businessid', $c->businessid)
            ->where(fn ($w) => $w->whereNull('p.cat')->orWhere('p.cat', '<>', 'Service'))
            ->where(fn ($w) => $w->whereNull('p.status')->orWhereNotIn('p.status', $this->voidStatuses()))
            ->selectRaw('p.id, p.name AS product, p.barcode, p.type AS category, p.unit, p.qnty AS qty, p.reorder_level,
                CASE WHEN p.qnty > 0 THEN p.totalprice / p.qnty ELSE 0 END AS avg_cost, CASE WHEN p.qnty > 0 THEN p.totalprice ELSE 0 END AS value,
                COALESCE(p.selling_price, p.unitprice) AS selling_price, COALESCE(p.reorder_level, ?) AS threshold', [$t]);
        if ($cat = $c->filter('category')) {
            $q->where('p.type', $cat);
        }
        match ($c->filter('status')) {
            'out' => $q->where('p.qnty', '<=', 0),
            'low' => $q->where('p.qnty', '>', 0)->whereRaw('p.qnty <= COALESCE(p.reorder_level, ?)', [$t]),
            'ok' => $q->whereRaw('p.qnty > COALESCE(p.reorder_level, ?)', [$t]),
            default => null,
        };

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['stock_status'] = (float) $r['qty'] <= 0 ? 'Out of stock' : ((float) $r['qty'] <= (float) $r['threshold'] ? 'Low' : 'In stock');
        unset($r['threshold'], $r['id']);

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $t = (float) config('analytics.low_stock_threshold');
        $base = DB::table('product')->where('businessid', $c->businessid)->where(fn ($w) => $w->whereNull('cat')->orWhere('cat', '<>', 'Service'))
            ->where(fn ($w) => $w->whereNull('status')->orWhereNotIn('status', $this->voidStatuses()));

        return [
            ['label' => 'Stock value', 'value' => $runner->totals($this, $c)['value'] ?? 0, 'type' => 'money'],
            ['label' => 'Items', 'value' => $runner->count($this, $c), 'type' => 'int'],
            ['label' => 'Low stock', 'value' => (clone $base)->where('qnty', '>', 0)->whereRaw('qnty <= COALESCE(reorder_level, ?)', [$t])->count(), 'type' => 'int'],
            ['label' => 'Out of stock', 'value' => (clone $base)->where('qnty', '<=', 0)->count(), 'type' => 'int'],
        ];
    }

    public function options(ReportContext $c): array
    {
        return ['category' => $this->categoryOptions($c), 'status' => ['ok' => 'In stock', 'low' => 'Low', 'out' => 'Out of stock']];
    }
}
