<?php

namespace App\Reports\Inventory;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class StockMovements extends BusinessReport
{
    public string $key = 'stock-movements';

    public string $title = 'Stock movement';

    public string $group = 'inventory';

    public string $description = 'Every quantity change from the stock ledger: purchases, sales, returns, adjustments, transfers, production.';

    public array $permissions = ['reports.view', 'inventory.view'];

    public array $filters = ['period', 'type', 'category', 'search'];

    public ?string $defaultSort = 'date';

    public string $orientation = 'landscape';

    public array $searchColumns = ['p.name', "COALESCE(m.reference_id, '')", "COALESCE(m.note, '')"];

    /** Movement types counted as adjustments (also used by StockAdjustments). */
    public const ADJUSTMENT_TYPES = ['adjustment_in', 'adjustment_out', 'damaged', 'expired', 'count', 'receive', 'issue'];

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('date', 'Date', 'm.created_at'), Column::text('product', 'Product', true, 'p.name'), Column::text('movement', 'Movement', true, 'm.movement_type'),
            Column::text('location', 'Location', false), Column::qty('qty_in', 'In', true), Column::qty('qty_out', 'Out', true), Column::money('unit_cost', 'Unit cost', false),
            Column::money('value', 'Value'), Column::qty('qty_after', 'Balance after', false), Column::text('reference', 'Reference', false), Column::text('user', 'By', false)];
    }

    protected function base(ReportContext $c)
    {
        $q = DB::table('stock_movements as m')->join('product as p', 'p.id', '=', 'm.product_id')
            ->leftJoin('stock_locations as l', 'l.id', '=', 'm.location_id')->leftJoin('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.businessid', $c->businessid)->where('p.businessid', $c->businessid)
            ->whereBetween('m.created_at', [$c->from, $c->to])
            ->selectRaw("m.created_at AS date, p.name AS product, m.movement_type AS movement, l.name AS location,
                CASE WHEN m.quantity > 0 THEN m.quantity ELSE 0 END AS qty_in, CASE WHEN m.quantity < 0 THEN -m.quantity ELSE 0 END AS qty_out,
                m.unit_cost, m.total_cost AS value, m.qty_after, TRIM(COALESCE(m.reference_type, '') || ' ' || COALESCE(m.reference_id, '')) AS reference,
                u.name AS user, m.note");
        if ($cat = $c->filter('category')) {
            $q->where('p.type', $cat);
        }

        return $q;
    }

    public function query(ReportContext $c)
    {
        $q = $this->base($c);
        if ($t = $c->filter('type')) {
            $q->where('m.movement_type', $t);
        }

        return $this->fixConcat($q);
    }

    /** `||` is string concatenation on SQLite but OR on MySQL. */
    protected function fixConcat($q)
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            foreach ($q->columns as $i => $col) {
                if ($col instanceof \Illuminate\Contracts\Database\Query\Expression) {
                    $sql = $col->getValue(DB::connection()->getQueryGrammar());
                    $q->columns[$i] = DB::raw(str_replace("TRIM(COALESCE(m.reference_type, '') || ' ' || COALESCE(m.reference_id, ''))",
                        "TRIM(CONCAT(COALESCE(m.reference_type, ''), ' ', COALESCE(m.reference_id, '')))", $sql));
                }
            }
        }

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['movement'] = config('operations.stock_movement_types.'.$r['movement'], ucfirst(str_replace('_', ' ', (string) $r['movement'])));
        if (! empty($r['note'])) {
            $r['reference'] = trim($r['reference'].' · '.$r['note'], ' ·');
        }
        unset($r['note']);

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $t = $runner->totals($this, $c);

        return [['label' => 'Movements', 'value' => $runner->count($this, $c), 'type' => 'int'], ['label' => 'Quantity in', 'value' => $t['qty_in'] ?? 0, 'type' => 'qty'],
            ['label' => 'Quantity out', 'value' => $t['qty_out'] ?? 0, 'type' => 'qty'], ['label' => 'Net value change', 'value' => $t['value'] ?? 0, 'type' => 'money']];
    }

    public function options(ReportContext $c): array
    {
        return ['type' => config('operations.stock_movement_types'), 'category' => $this->categoryOptions($c)];
    }
}
