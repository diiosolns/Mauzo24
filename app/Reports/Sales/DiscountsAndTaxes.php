<?php

namespace App\Reports\Sales;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

class DiscountsAndTaxes extends BusinessReport
{
    public string $key = 'discounts-taxes';

    public string $title = 'Discounts and taxes';

    public string $group = 'sales';

    public string $description = 'Discounts given and tax charged on each sale.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'status', 'employee', 'search'];

    public ?string $defaultSort = 'date';

    public array $searchColumns = ['h.transid', "COALESCE(c.name, '')"];

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('date', 'Date', 'h.transdate'), Column::text('sale', 'Sale'), Column::text('customer', 'Customer'), Column::text('employee', 'Recorded by'),
            Column::money('gross', 'Before discount'), Column::money('discount', 'Discount'), Column::percent('discount_rate', 'Discount %', 'CASE WHEN h.amounttotal + COALESCE(h.discount, 0) = 0 THEN 0 ELSE COALESCE(h.discount, 0) / (h.amounttotal + COALESCE(h.discount, 0)) END'),
            Column::money('tax', 'Tax'), Column::money('total', 'Total charged')];
    }

    public function query(ReportContext $c)
    {
        $q = $this->analytics()->saleHeaders($c->analytics())->where(fn ($w) => $w->whereNull('h.category')->orWhere('h.category', '!=', 'Return'))
            ->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 'h.customerid')->where('c.businessid', '=', $c->businessid))
            ->leftJoin('users as u', 'u.id', '=', 'h.userid')
            ->selectRaw("h.transdate AS date, h.transid AS sale, COALESCE(c.name, ".\Illuminate\Support\Facades\DB::connection()->getPdo()->quote(__('Walk-in customer')).") AS customer, u.name AS employee,
                h.amounttotal + COALESCE(h.discount, 0) AS gross, COALESCE(h.discount, 0) AS discount, COALESCE(h.tax, 0) AS tax, h.amounttotal AS total");
        match ($c->filter('status')) {
            'discounted' => $q->where('h.discount', '>', 0),
            'taxed' => $q->where('h.tax', '<>', 0),
            default => $q->where(fn ($w) => $w->where('h.discount', '>', 0)->orWhere('h.tax', '<>', 0)),
        };
        if ($e = $c->intFilter('employee')) {
            $q->where('h.userid', $e);
        }

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['discount_rate'] = $this->pct((float) $r['discount'], (float) $r['gross']);

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $t = app(\App\Reports\ReportRunner::class)->totals($this, $c);

        return [
            ['label' => 'Discounts given', 'value' => $t['discount'] ?? 0, 'type' => 'money', 'hint' => ($t['gross'] ?? 0) ? round(($t['discount'] ?? 0) / $t['gross'] * 100, 1).'% of gross' : null],
            ['label' => 'Tax charged', 'value' => $t['tax'] ?? 0, 'type' => 'money'],
            ['label' => 'Sales affected', 'value' => app(\App\Reports\ReportRunner::class)->count($this, $c), 'type' => 'int'],
        ];
    }

    public function options(ReportContext $c): array
    {
        return ['status' => ['discounted' => 'With a discount', 'taxed' => 'With tax'], 'employee' => $this->employeeOptions($c)];
    }
}
