<?php

namespace App\Reports\Other;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;

class CustomerHistory extends BusinessReport
{
    public string $key = 'customer-history';

    public string $title = 'Customer transaction history';

    public string $group = 'other';

    public string $description = 'Every sale and credit note per customer with amounts, payment and status.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'customer', 'status', 'search'];

    public ?string $defaultSort = 'date';

    public string $defaultPeriod = 'this_year';

    public string $orientation = 'landscape';

    public array $searchColumns = ['h.transid', "COALESCE(c.name, '')", "COALESCE(doc.number, '')"];

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('date', 'Date', 'h.transdate'), Column::text('customer', 'Customer'), Column::text('kind', 'Type', false), Column::text('reference', 'Reference', true, 'h.transid'),
            Column::text('document', 'Document', false), Column::money('total', 'Total'), Column::money('paid', 'Paid'), Column::money('balance', 'Balance'),
            Column::text('payment_status', 'Payment', false), Column::text('employee', 'Recorded by', false)];
    }

    public function query(ReportContext $c)
    {
        $q = $this->analytics()->saleHeaders($c->analytics(['category' => null]))->where('h.customerid', '>', 0)
            ->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 'h.customerid')->where('c.businessid', '=', $c->businessid))
            ->leftJoin('users as u', 'u.id', '=', 'h.userid')
            ->leftJoin('documents as doc', fn ($j) => $j->on('doc.transid', '=', 'h.transid')->where('doc.businessid', '=', $c->businessid)
                ->whereIn('doc.doc_type', ['invoice', 'credit_note'])->whereNotIn('doc.status', ['void', 'cancelled']))
            ->selectRaw("h.transdate AS date, COALESCE(c.name, '—') AS customer, h.category AS kind, h.transid AS reference, doc.number AS document,
                h.amounttotal AS total, h.amountpaid AS paid, h.amounttotal - h.amountpaid AS balance, u.name AS employee");
        if ($cust = $c->intFilter('customer')) {
            $q->where('h.customerid', $cust);
        }
        match ($c->filter('status')) {
            'open' => $q->where(fn ($w) => $w->whereNull('h.category')->orWhere('h.category', '!=', 'Return'))->whereRaw('h.amounttotal - h.amountpaid > 0.009'),
            'paid' => $q->where(fn ($w) => $w->whereNull('h.category')->orWhere('h.category', '!=', 'Return'))->whereRaw('h.amounttotal - h.amountpaid <= 0.009'),
            'returns' => $q->where('h.category', 'Return'),
            default => null,
        };

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $isReturn = $r['kind'] === 'Return';
        $r['kind'] = $isReturn ? 'Credit note' : 'Sale';
        $r['payment_status'] = $isReturn ? '' : ((float) $r['balance'] <= 0.009 ? 'Paid' : ((float) $r['paid'] > 0 ? 'Partly paid' : 'Unpaid'));

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $t = $runner->totals($this, $c);

        return [['label' => 'Transactions', 'value' => $runner->count($this, $c), 'type' => 'int'], ['label' => 'Total', 'value' => $t['total'] ?? 0, 'type' => 'money'],
            ['label' => 'Paid', 'value' => $t['paid'] ?? 0, 'type' => 'money'], ['label' => 'Balance', 'value' => $t['balance'] ?? 0, 'type' => 'money']];
    }

    public function options(ReportContext $c): array
    {
        return ['customer' => $this->partyOptions($c, 'Customer'), 'status' => ['open' => 'Not fully paid', 'paid' => 'Paid', 'returns' => 'Credit notes']];
    }
}
