<?php

namespace App\Reports\Inventory;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Services\Analytics\BusinessAnalytics;
use Illuminate\Support\Facades\DB;

class LowStock extends BusinessReport
{
    public string $key = 'low-stock';

    public string $title = 'Low and out of stock';

    public string $group = 'inventory';

    public string $description = 'Items at or below their reorder level, with recent sales to help decide how much to reorder.';

    public array $permissions = ['reports.view', 'inventory.view'];

    public array $filters = ['category', 'status', 'search'];

    public ?string $defaultSort = 'qty';

    public string $defaultDir = 'asc';

    public array $searchColumns = ['p.name', "COALESCE(p.barcode, '')"];

    public ?string $note = 'Current stock. "Sold (30 days)" counts units sold in the last 30 days. Items without a reorder level use the default threshold.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('product', 'Product', true, 'p.name'), Column::text('category', 'Category', true, 'p.type'), Column::qty('qty', 'On hand', false, 'p.qnty'),
            Column::qty('reorder_level', 'Reorder at', false), Column::qty('shortfall', 'Shortfall', false), Column::qty('sold_30', 'Sold (30 days)', false),
            Column::money('avg_cost', 'Avg. cost', false), Column::money('reorder_value', 'Cost to refill'), Column::text('stock_status', 'Status', false)];
    }

    public function query(ReportContext $c)
    {
        $t = (float) config('analytics.low_stock_threshold');
        $sold = DB::table('trans_detail as d')->join('transactions as h', fn ($j) => $j->on('h.transid', '=', 'd.transid')->on('h.businessid', '=', 'd.businessid'))
            ->where('d.businessid', $c->businessid)->whereIn('h.type', \App\Support\Legacy\TransactionTypes::SALE_ALIASES)
            ->where('h.transdate', '>=', now()->subDays(30)->startOfDay())->whereRaw(BusinessAnalytics::productLineSql())
            ->where(fn ($w) => $w->whereNull('h.status')->orWhereNotIn('h.status', $this->voidStatuses()))
            ->groupBy('d.itemid')->selectRaw('d.itemid, SUM(d.qnty) AS q');
        $q = DB::table('product as p')->where('p.businessid', $c->businessid)
            ->where(fn ($w) => $w->whereNull('p.cat')->orWhere('p.cat', '<>', 'Service'))
            ->where(fn ($w) => $w->whereNull('p.status')->orWhereNotIn('p.status', $this->voidStatuses()))
            ->whereRaw('p.qnty <= COALESCE(p.reorder_level, ?)', [$t])
            ->leftJoinSub($sold, 's', 's.itemid', '=', 'p.id')
            ->selectRaw('p.name AS product, p.type AS category, p.qnty AS qty, COALESCE(p.reorder_level, ?) AS reorder_level,
                COALESCE(p.reorder_level, ?) - p.qnty AS shortfall, COALESCE(s.q, 0) AS sold_30,
                CASE WHEN p.qnty > 0 THEN p.totalprice / p.qnty ELSE p.unitprice END AS avg_cost,
                (COALESCE(p.reorder_level, ?) - p.qnty) * (CASE WHEN p.qnty > 0 THEN p.totalprice / p.qnty ELSE p.unitprice END) AS reorder_value', [$t, $t, $t]);
        if ($cat = $c->filter('category')) {
            $q->where('p.type', $cat);
        }
        match ($c->filter('status')) {
            'out' => $q->where('p.qnty', '<=', 0),
            'low' => $q->where('p.qnty', '>', 0),
            default => null,
        };

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['stock_status'] = (float) $r['qty'] <= 0 ? 'Out of stock' : 'Low';

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $out = (int) DB::query()->fromSub($this->query($c), 'l')->where('l.qty', '<=', 0)->count();

        return [['label' => 'Need reordering', 'value' => $runner->count($this, $c), 'type' => 'int'], ['label' => 'Out of stock', 'value' => $out, 'type' => 'int'],
            ['label' => 'Cost to refill', 'value' => $runner->totals($this, $c)['reorder_value'] ?? 0, 'type' => 'money']];
    }

    public function options(ReportContext $c): array
    {
        return ['category' => $this->categoryOptions($c), 'status' => ['low' => 'Low', 'out' => 'Out of stock']];
    }
}
