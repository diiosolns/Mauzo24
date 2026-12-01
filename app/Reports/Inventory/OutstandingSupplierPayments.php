<?php

namespace App\Reports\Inventory;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

class OutstandingSupplierPayments extends BusinessReport
{
    public string $key = 'outstanding-supplier-payments';

    public string $title = 'Outstanding supplier payments';

    public string $group = 'inventory';

    public string $description = 'Supplier bills not fully paid as at the end of the period, with days overdue.';

    public array $permissions = ['reports.view', 'purchases.view'];

    public array $filters = ['period', 'status', 'supplier', 'search'];

    public ?string $defaultSort = 'days_overdue';

    public array $searchColumns = ['h.transid', "COALESCE(s.name, '')", "COALESCE(h.external_ref, '')"];

    public ?string $note = 'Balances as at the last day of the selected period.';

    public function columns(ReportContext $c): array
    {
        return [Column::text('bill', 'Bill'), Column::text('supplier_invoice', 'Supplier invoice'), Column::date('date', 'Date', 'h.transdate'),
            Column::date('due', 'Due', 'COALESCE(h.duedate, h.transdate)'), Column::text('supplier', 'Supplier'), Column::money('total', 'Total'),
            Column::money('paid', 'Paid'), Column::money('balance', 'Owed'), Column::int('days_overdue', 'Days overdue', false)];
    }

    public function query(ReportContext $c)
    {
        $days = $this->daysSince('COALESCE(h.duedate, h.transdate)', $c->to->toDateString());
        $q = $this->analytics()->purchaseHeaders($c->analytics(), false)
            ->where(fn ($w) => $w->whereNull('h.category')->orWhere('h.category', '!=', 'Return'))->whereRaw('h.amounttotal - h.amountpaid > 0.009')
            ->leftJoin('customer as s', fn ($j) => $j->on('s.id', '=', 'h.customerid')->where('s.businessid', '=', $c->businessid))
            ->selectRaw("h.transid AS bill, h.external_ref AS supplier_invoice, h.transdate AS date, COALESCE(h.duedate, h.transdate) AS due,
                COALESCE(s.name, 'No supplier recorded') AS supplier, h.amounttotal AS total, h.amountpaid AS paid, h.amounttotal - h.amountpaid AS balance, $days AS days_overdue");
        match ($c->filter('status')) {
            'overdue' => $q->whereRaw("$days > 0"),
            'current' => $q->whereRaw("$days <= 0"),
            default => null,
        };
        if ($s = $c->intFilter('supplier')) {
            $q->where('h.customerid', $s);
        }

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['days_overdue'] = max(0, (int) $r['days_overdue']);

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);

        return [['label' => 'Owed to suppliers', 'value' => $runner->totals($this, $c)['balance'] ?? 0, 'type' => 'money'],
            ['label' => 'Open bills', 'value' => $runner->count($this, $c), 'type' => 'int']];
    }

    public function options(ReportContext $c): array
    {
        return ['status' => ['overdue' => 'Overdue', 'current' => 'Not yet due'], 'supplier' => $this->partyOptions($c, 'Supplier')];
    }
}
