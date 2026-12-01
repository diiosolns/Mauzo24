<?php

namespace App\Reports\Sales;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

class SalesReturns extends BusinessReport
{
    public string $key = 'sales-returns';

    public string $title = 'Sales returns & credit notes';

    public string $group = 'sales';

    public string $description = 'Goods returned and price adjustments credited to customers, with refunds.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'type', 'search'];

    public ?string $defaultSort = 'date';

    public array $searchColumns = ['h.transid', "COALESCE(h.reference_transid, '')", "COALESCE(c.name, '')", "COALESCE(h.remarks, '')"];

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('date', 'Date', 'h.transdate'), Column::text('credit_note', 'Credit note'), Column::text('original', 'Original sale'),
            Column::text('customer', 'Customer'), Column::text('kind', 'Type'), Column::text('reason', 'Reason', false), Column::money('amount', 'Amount'),
            Column::money('tax', 'Tax'), Column::money('settled', 'Refunded / applied')];
    }

    public function query(ReportContext $c)
    {
        $q = $this->analytics()->saleHeaders($c->analytics())->where('h.category', 'Return')
            ->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 'h.customerid')->where('c.businessid', '=', $c->businessid))
            ->selectRaw("h.transdate AS date, h.transid AS credit_note, h.reference_transid AS original, COALESCE(c.name, ".\Illuminate\Support\Facades\DB::connection()->getPdo()->quote(__('Walk-in customer')).") AS customer,
                COALESCE(h.source, 'return') AS kind, h.remarks AS reason, -h.amounttotal AS amount, -COALESCE(h.tax, 0) AS tax, -h.amountpaid AS settled");
        match ($c->filter('type')) {
            'adjustment' => $q->where('h.source', 'adjustment'),
            'return' => $q->where(fn ($w) => $w->whereNull('h.source')->orWhere('h.source', '!=', 'adjustment')),
            default => null,
        };

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['kind'] = $r['kind'] === 'adjustment' ? 'Price adjustment' : ($r['kind'] === 'exchange' ? 'Exchange' : 'Goods returned');

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $t = $runner->totals($this, $c);
        $sales = (float) $this->analytics()->saleHeaders($c->analytics())->where(fn ($w) => $w->whereNull('h.category')->orWhere('h.category', '!=', 'Return'))->sum('h.amounttotal');

        return [
            ['label' => 'Credit notes', 'value' => $runner->count($this, $c), 'type' => 'int'],
            ['label' => 'Value credited', 'value' => $t['amount'] ?? 0, 'type' => 'money', 'hint' => $sales ? round(($t['amount'] ?? 0) / $sales * 100, 1).'% of sales' : null],
            ['label' => 'Refunded / applied', 'value' => $t['settled'] ?? 0, 'type' => 'money'],
        ];
    }

    public function options(ReportContext $c): array
    {
        return ['type' => ['return' => 'Goods returned', 'adjustment' => 'Price adjustment']];
    }
}
