<?php

namespace App\Reports\Inventory;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Services\Inventory\InventoryOperations;
use Illuminate\Support\Facades\DB;

class InventoryValuation extends BusinessReport
{
    public string $key = 'inventory-valuation';

    public string $title = 'Inventory valuation';

    public string $group = 'inventory';

    public string $description = 'Stock value at weighted-average cost by category, with potential sales value and margin.';

    public array $permissions = ['reports.view', 'inventory.view'];

    public array $filters = ['category', 'type', 'search'];

    public ?string $defaultSort = 'category';

    public string $defaultDir = 'asc';

    public ?string $note = 'Current stock (as of now). Potential sales value uses the current selling price and is not realised revenue.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('category', 'Category'), Column::text('product', 'Product'), Column::text('unit', 'Unit', false), Column::qty('qty', 'Quantity'),
            Column::money('avg_cost', 'Avg. cost', false), Column::money('value', 'Cost value'), Column::money('selling_price', 'Selling price', false),
            Column::money('sales_value', 'Potential sales value'), Column::money('potential_margin', 'Potential margin')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        return $this->memo[spl_object_id($c)] ??= app(InventoryOperations::class)->valuation((string) $c->businessid, $c->intFilter('type'), $c->filter('category'))['rows']
            ->map(function ($r) {
                $sales = $r['selling_price'] !== null ? round(max(0, $r['qty']) * $r['selling_price'], 2) : 0.0;

                return ['category' => $r['category'] ?: 'Uncategorised', 'product' => $r['name'], 'unit' => $r['unit'], 'qty' => $r['qty'], 'avg_cost' => $r['avg_cost'],
                    'value' => $r['value'], 'selling_price' => $r['selling_price'], 'sales_value' => $sales, 'potential_margin' => $r['selling_price'] !== null ? round($sales - $r['value'], 2) : 0.0];
            })->sortBy([['category', 'asc'], ['product', 'asc']])->values()->all();
    }

    public function subtotalBy(ReportContext $c): ?string
    {
        return ! $c->sort || $c->sort === 'category' ? 'category' : null;
    }

    public function summary(ReportContext $c): array
    {
        $rows = collect($this->rows($c));

        return [['label' => 'Stock at cost', 'value' => $rows->sum('value'), 'type' => 'money'], ['label' => 'Potential sales value', 'value' => $rows->sum('sales_value'), 'type' => 'money'],
            ['label' => 'Items with stock', 'value' => $rows->where('qty', '>', 0)->count(), 'type' => 'int']];
    }

    public function chart(ReportContext $c): ?array
    {
        $by = collect($this->rows($c))->groupBy('category')->map->sum('value')->filter(fn ($v) => $v > 0)->sortDesc();

        return $by->isEmpty() ? null : ['type' => 'doughnut', 'labels' => $by->keys()->all(), 'datasets' => [['label' => 'Cost value', 'data' => $by->values()->map(fn ($v) => round($v, 2))->all()]]];
    }

    public function options(ReportContext $c): array
    {
        return ['category' => $this->categoryOptions($c),
            'type' => DB::table('stock_locations')->where('businessid', $c->businessid)->orderBy('name')->pluck('name', 'id')->all()];
    }

    public function describe(ReportContext $c): array
    {
        $d = parent::describe($c);
        if (isset($d['Type'])) {
            $d['Location'] = $d['Type'];
            unset($d['Type']);
        }

        return $d;
    }
}
