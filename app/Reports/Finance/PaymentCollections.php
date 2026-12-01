<?php

namespace App\Reports\Finance;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class PaymentCollections extends BusinessReport
{
    public string $key = 'payment-collections';

    public string $title = 'Payment collections';

    public string $group = 'finance';

    public string $description = 'Customer payments received: receipt, customer, invoice, method, account and who received it.';

    public array $permissions = ['reports.view', 'sales.view'];

    public array $filters = ['period', 'method', 'account', 'employee', 'search'];

    public ?string $defaultSort = 'date';

    public string $orientation = 'landscape';

    public array $searchColumns = ['tp.receipt_no', 'tp.transid', "COALESCE(tp.reference, '')", "COALESCE(c.name, '')"];

    public ?string $note = 'Payments recorded since payment tracking started (Phase 5). Credit notes applied to invoices are not cash and are excluded. Older sales show their amount paid in the sales reports only.';

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('date', 'Date', 'tp.paid_at'), Column::text('receipt', 'Receipt', true, 'tp.receipt_no'), Column::text('customer', 'Customer'),
            Column::text('sale', 'Sale / invoice', true, 'tp.transid'), Column::text('method', 'Method', true, 'tp.method'), Column::text('account', 'Account', false),
            Column::text('reference', 'Reference', false), Column::money('amount', 'Amount', true, 'tp.amount'), Column::text('received_by', 'Received by', false)];
    }

    public function query(ReportContext $c)
    {
        $q = DB::table('transaction_payments as tp')
            ->join('transactions as h', fn ($j) => $j->on('h.transid', '=', 'tp.transid')->on('h.businessid', '=', 'tp.businessid'))
            ->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 'h.customerid')->where('c.businessid', '=', $c->businessid))
            ->leftJoin('bank_info as a', 'a.id', '=', 'tp.account_id')->leftJoin('users as u', 'u.id', '=', 'tp.user_id')
            ->leftJoin('documents as doc', fn ($j) => $j->on('doc.transid', '=', 'h.transid')->where('doc.businessid', '=', $c->businessid)
                ->where('doc.doc_type', '=', 'invoice')->whereNotIn('doc.status', ['void', 'cancelled']))
            ->where('tp.businessid', $c->businessid)->where('tp.direction', 'in')->where('tp.status', 'active')->where('tp.method', '!=', 'credit_note')
            ->whereIn('h.type', \App\Support\Legacy\TransactionTypes::SALE_ALIASES)
            ->whereBetween('tp.paid_at', [$c->from, $c->to])
            ->selectRaw("tp.paid_at AS date, tp.receipt_no AS receipt, COALESCE(c.name, ".\Illuminate\Support\Facades\DB::connection()->getPdo()->quote(__('Walk-in customer')).") AS customer, COALESCE(doc.number, tp.transid) AS sale,
                tp.method, a.accname AS account, tp.reference, tp.amount, u.name AS received_by");
        if ($m = $c->filter('method')) {
            $q->where('tp.method', $m);
        }
        if ($a = $c->intFilter('account')) {
            $q->where('tp.account_id', $a);
        }
        if ($e = $c->intFilter('employee')) {
            $q->where('tp.user_id', $e);
        }

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['method'] = config('operations.payment_methods.'.$r['method'], ucfirst(str_replace('_', ' ', (string) $r['method'])));

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $by = DB::query()->fromSub($this->query($c), 'p')->groupBy('p.method')->selectRaw('p.method, SUM(p.amount) AS t')->pluck('t', 'method')->sortDesc();
        $out = [['label' => 'Collected', 'value' => $runner->totals($this, $c)['amount'] ?? 0, 'type' => 'money'], ['label' => 'Payments', 'value' => $runner->count($this, $c), 'type' => 'int']];
        foreach ($by->take(2) as $m => $t) {
            $out[] = ['label' => config('operations.payment_methods.'.$m, ucfirst((string) $m)), 'value' => (float) $t, 'type' => 'money'];
        }

        return $out;
    }

    public function chart(ReportContext $c): ?array
    {
        $by = DB::query()->fromSub($this->query($c), 'p')->groupBy('p.method')->selectRaw('p.method, SUM(p.amount) AS t')->pluck('t', 'method');

        return $by->isEmpty() ? null : ['type' => 'doughnut', 'labels' => $by->keys()->map(fn ($m) => config('operations.payment_methods.'.$m, ucfirst((string) $m)))->all(),
            'datasets' => [['label' => 'Collected', 'data' => $by->values()->map(fn ($v) => round((float) $v, 2))->all()]]];
    }

    public function options(ReportContext $c): array
    {
        return ['method' => config('operations.payment_methods'), 'account' => $this->accountOptions($c), 'employee' => $this->employeeOptions($c)];
    }
}
