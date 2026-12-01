<?php

namespace App\Reports\Inventory;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Services\Analytics\BusinessAnalytics;

class PurchasesBySupplier extends BusinessReport
{
    public string $key = 'purchases-by-supplier';

    public string $title = 'Purchases by supplier';

    public string $group = 'inventory';

    public string $description = 'Bills, amount purchased, paid and still owed per supplier.';

    public array $permissions = ['reports.view', 'purchases.view'];

    public array $filters = ['period', 'category', 'search'];

    public ?string $defaultSort = 'total';

    public bool $inMemory = true;

    public array $searchColumns = ["COALESCE(s.name, '')", "COALESCE(s.phone, '')"];

    public function columns(ReportContext $c): array
    {
        return [Column::text('supplier', 'Supplier'), Column::text('phone', 'Phone', false), Column::int('bills', 'Bills'), Column::money('total', 'Purchased'),
            Column::money('paid', 'Paid'), Column::money('balance', 'Owed'), Column::date('last_purchase', 'Last purchase')];
    }

    public function query(ReportContext $c)
    {
        return $this->analytics()->purchaseHeaders($c->analytics())
            ->leftJoin('customer as s', fn ($j) => $j->on('s.id', '=', 'h.customerid')->where('s.businessid', '=', $c->businessid))
            ->selectRaw("h.customerid AS supplier_id, COALESCE(MAX(s.name), 'No supplier recorded') AS supplier, MAX(s.phone) AS phone,
                COUNT(CASE WHEN h.category IS NULL OR h.category <> 'Return' THEN 1 END) AS bills, COALESCE(SUM(h.amounttotal), 0) AS total,
                COALESCE(SUM(".BusinessAnalytics::paidSql().'), 0) AS paid, COALESCE(SUM('.BusinessAnalytics::balanceSql().'), 0) AS balance, MAX(h.transdate) AS last_purchase')
            ->groupBy('h.customerid');
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $t = $runner->totals($this, $c);

        return [['label' => 'Purchased', 'value' => $t['total'] ?? 0, 'type' => 'money'], ['label' => 'Paid', 'value' => $t['paid'] ?? 0, 'type' => 'money'],
            ['label' => 'Owed to suppliers', 'value' => $t['balance'] ?? 0, 'type' => 'money'], ['label' => 'Suppliers', 'value' => $runner->count($this, $c), 'type' => 'int']];
    }

    public function chart(ReportContext $c): ?array
    {
        $top = $this->top($c, 'total');

        return $top->isEmpty() ? null : ['type' => 'bar', 'horizontal' => true, 'labels' => $top->pluck('supplier')->all(),
            'datasets' => [['label' => 'Purchased', 'data' => $top->pluck('total')->map(fn ($v) => round((float) $v, 2))->all()]]];
    }

    public function options(ReportContext $c): array
    {
        return ['category' => $this->categoryOptions($c)];
    }
}
