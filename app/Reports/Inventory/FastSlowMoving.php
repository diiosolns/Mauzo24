<?php

namespace App\Reports\Inventory;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Services\Analytics\BusinessAnalytics;
use Illuminate\Support\Facades\DB;

/** Products ranked by units sold in the period: top 20% fast, bottom 30% (of those that sold) slow, none sold = not moving. */
class FastSlowMoving extends BusinessReport
{
    public string $key = 'fast-slow-moving';

    public string $title = 'Fast and slow moving items';

    public string $group = 'inventory';

    public string $description = 'Units sold, days of stock cover and movement class (fast, normal, slow, not moving).';

    public array $permissions = ['reports.view', 'inventory.view', 'sales.view'];

    public array $filters = ['period', 'category', 'status', 'search'];

    public ?string $defaultSort = 'units';

    public string $defaultPeriod = 'last_90_days';

    public ?string $note = 'Class by units sold in the period: top 20% = fast, bottom 30% of items that sold = slow, no sales = not moving. Days of cover = stock on hand ÷ average daily sales.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('product', 'Product'), Column::text('category', 'Category'), Column::qty('units', 'Units sold', true), Column::money('revenue', 'Revenue'),
            Column::qty('on_hand', 'On hand'), Column::qty('daily', 'Avg. per day'), Column::int('cover_days', 'Days of cover', false), Column::money('stock_value', 'Stock value'),
            Column::text('class', 'Movement')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        $s = $c->filter('status');

        return $s ? collect($this->all($c))->where('class', ucfirst($s))->values()->all() : $this->all($c);
    }

    /** Every item, classified (the class depends on all items, so filtering happens afterwards). */
    private function all(ReportContext $c): array
    {
        return $this->memo[spl_object_id($c)] ??= (function () use ($c) {
            $sold = $this->analytics()->saleLines($c->analytics(['type' => 'sales']))->whereRaw(BusinessAnalytics::productLineSql())
                ->groupBy('d.itemid')->selectRaw('d.itemid, SUM(d.qnty) AS units, SUM(d.total_amount) AS revenue')->get()->keyBy('itemid');
            $products = DB::table('product')->where('businessid', $c->businessid)->where(fn ($w) => $w->whereNull('cat')->orWhere('cat', '<>', 'Service'))
                ->where(fn ($w) => $w->whereNull('status')->orWhereNotIn('status', $this->voidStatuses()))
                ->when($c->filter('category'), fn ($q, $cat) => $q->where('type', $cat))->get(['id', 'name', 'type', 'qnty', 'totalprice']);
            $days = max(1, $c->from->diffInDays($c->to) + 1);
            $ranked = $products->map(fn ($p) => ['id' => $p->id, 'units' => max(0.0, (float) ($sold[$p->id]->units ?? 0))])->filter(fn ($r) => $r['units'] > 0)
                ->sortByDesc('units')->values();
            $n = $ranked->count();
            $class = [];
            foreach ($ranked as $i => $r) {
                $class[$r['id']] = $i < max(1, (int) ceil($n * 0.2)) ? 'Fast' : ($i >= $n - (int) floor($n * 0.3) ? 'Slow' : 'Normal');
            }

            return $products->map(function ($p) use ($sold, $days, $class) {
                $units = max(0.0, (float) ($sold[$p->id]->units ?? 0));
                $daily = $units / $days;
                $onHand = (float) $p->qnty;

                return ['product' => $p->name, 'category' => $p->type, 'units' => round($units, 3), 'revenue' => round((float) ($sold[$p->id]->revenue ?? 0), 2),
                    'on_hand' => $onHand, 'daily' => round($daily, 3), 'cover_days' => $daily > 0 ? (int) round(max(0, $onHand) / $daily) : null,
                    'stock_value' => $onHand > 0 ? round((float) $p->totalprice, 2) : 0.0, 'class' => $class[$p->id] ?? 'Not moving'];
            })->values()->all();
        })();
    }

    public function map(object|array $row, ReportContext $c): array
    {
        return (array) $row;
    }

    public function summary(ReportContext $c): array
    {
        $rows = collect($this->all($c));

        return [['label' => 'Fast', 'value' => $rows->where('class', 'Fast')->count(), 'type' => 'int'], ['label' => 'Slow', 'value' => $rows->where('class', 'Slow')->count(), 'type' => 'int'],
            ['label' => 'Not moving', 'value' => $rows->where('class', 'Not moving')->count(), 'type' => 'int'],
            ['label' => 'Value of non-moving stock', 'value' => $rows->where('class', 'Not moving')->sum('stock_value'), 'type' => 'money']];
    }

    public function chart(ReportContext $c): ?array
    {
        $rows = collect($this->all($c));

        return ['type' => 'doughnut', 'labels' => [__('Fast'), __('Normal'), __('Slow'), __('Not moving')], 'datasets' => [['label' => 'Items',
            'data' => array_map(fn ($k) => $rows->where('class', $k)->count(), ['Fast', 'Normal', 'Slow', 'Not moving'])]]];
    }

    public function options(ReportContext $c): array
    {
        return ['category' => $this->categoryOptions($c), 'status' => ['fast' => 'Fast', 'normal' => 'Normal', 'slow' => 'Slow', 'not moving' => 'Not moving']];
    }
}
