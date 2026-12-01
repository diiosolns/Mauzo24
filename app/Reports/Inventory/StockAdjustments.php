<?php

namespace App\Reports\Inventory;

use App\Reports\ReportContext;

class StockAdjustments extends StockMovements
{
    public string $key = 'stock-adjustments';

    public string $title = 'Stock adjustments';

    public string $description = 'Manual changes to stock: adjustments, damaged and expired write-offs, count corrections, internal issues.';

    public function query(ReportContext $c)
    {
        $q = $this->base($c);
        $types = self::ADJUSTMENT_TYPES;
        $t = $c->filter('type');
        $q->whereIn('m.movement_type', $t && in_array($t, $types, true) ? [$t] : $types);

        return $this->fixConcat($q);
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $t = $runner->totals($this, $c);
        $writeOff = (float) \Illuminate\Support\Facades\DB::query()->fromSub($this->query($c), 'a')->whereIn('a.movement', ['damaged', 'expired'])->sum('a.value');

        return [['label' => 'Adjustments', 'value' => $runner->count($this, $c), 'type' => 'int'], ['label' => 'Net value change', 'value' => $t['value'] ?? 0, 'type' => 'money'],
            ['label' => 'Damaged & expired', 'value' => -$writeOff, 'type' => 'money']];
    }

    public function options(ReportContext $c): array
    {
        return ['type' => array_intersect_key(config('operations.stock_movement_types'), array_flip(self::ADJUSTMENT_TYPES)), 'category' => $this->categoryOptions($c)];
    }
}
