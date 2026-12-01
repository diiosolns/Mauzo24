<?php

namespace App\Reports\Sales;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

class OutstandingInvoices extends BusinessReport
{
    public string $key = 'outstanding-invoices';

    public string $title = 'Outstanding invoices';

    public string $group = 'sales';

    public string $description = 'Unpaid and partly paid sales as at the end of the period, with days overdue.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'status', 'customer', 'search'];

    public ?string $defaultSort = 'days_overdue';

    public array $searchColumns = ['h.transid', "COALESCE(c.name, '')", "COALESCE(doc.number, '')"];

    public ?string $note = 'Balances as at the last day of the selected period (invoices dated on or before it).';

    public function columns(ReportContext $c): array
    {
        return [Column::text('invoice', 'Invoice', true, 'COALESCE(doc.number, h.transid)'), Column::text('sale', 'Sale'), Column::date('date', 'Date', 'h.transdate'),
            Column::date('due', 'Due', 'COALESCE(h.duedate, h.transdate)'), Column::text('customer', 'Customer'), Column::text('phone', 'Phone', false),
            Column::money('total', 'Total'), Column::money('paid', 'Paid'), Column::money('balance', 'Balance'), Column::int('days_overdue', 'Days overdue', false),
            Column::text('aging', 'Aging', false)];
    }

    public function query(ReportContext $c)
    {
        $days = $this->daysSince('COALESCE(h.duedate, h.transdate)', $c->to->toDateString());
        $q = $this->analytics()->saleHeaders($c->analytics(), false)
            ->where(fn ($w) => $w->whereNull('h.category')->orWhere('h.category', '!=', 'Return'))
            ->whereColumn('h.amounttotal', '>', 'h.amountpaid')->whereRaw('h.amounttotal - h.amountpaid > 0.009')
            ->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 'h.customerid')->where('c.businessid', '=', $c->businessid))
            ->leftJoin('documents as doc', fn ($j) => $j->on('doc.transid', '=', 'h.transid')->where('doc.businessid', '=', $c->businessid)
                ->where('doc.doc_type', '=', 'invoice')->whereNotIn('doc.status', ['void', 'cancelled']))
            ->selectRaw("COALESCE(doc.number, h.transid) AS invoice, h.transid AS sale, h.transdate AS date, COALESCE(h.duedate, h.transdate) AS due,
                COALESCE(c.name, ".\Illuminate\Support\Facades\DB::connection()->getPdo()->quote(__('Walk-in customer')).") AS customer, c.phone AS phone, h.amounttotal AS total, h.amountpaid AS paid,
                h.amounttotal - h.amountpaid AS balance, $days AS days_overdue");
        match ($c->filter('status')) {
            'overdue' => $q->whereRaw("$days > 0"),
            'current' => $q->whereRaw("$days <= 0"),
            default => null,
        };
        if ($cust = $c->intFilter('customer')) {
            $q->where('h.customerid', $cust);
        }

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $d = (int) $r['days_overdue'];
        $r['days_overdue'] = max(0, $d);
        $r['aging'] = $d <= 0 ? 'Not yet due' : ($d <= 30 ? '1–30 days' : ($d <= 60 ? '31–60 days' : ($d <= 90 ? '61–90 days' : 'Over 90 days')));

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $t = $runner->totals($this, $c);
        $overdue = $this->summaryOverdue($c);

        return [
            ['label' => 'Outstanding', 'value' => $t['balance'] ?? 0, 'type' => 'money'],
            ['label' => 'Overdue', 'value' => $overdue, 'type' => 'money'],
            ['label' => 'Open invoices', 'value' => $runner->count($this, $c), 'type' => 'int'],
        ];
    }

    private function summaryOverdue(ReportContext $c): float
    {
        $days = $this->daysSince('COALESCE(h.duedate, h.transdate)', $c->to->toDateString());

        return round((float) \Illuminate\Support\Facades\DB::query()->fromSub((clone $this->query($c))->whereRaw("$days > 0"), 'o')->sum('o.balance'), 2);
    }

    public function options(ReportContext $c): array
    {
        return ['status' => ['overdue' => 'Overdue', 'current' => 'Not yet due'], 'customer' => $this->partyOptions($c, 'Customer')];
    }
}
